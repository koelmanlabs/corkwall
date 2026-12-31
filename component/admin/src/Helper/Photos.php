<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;

\defined('_JEXEC') or die;

/**
 * The photos of notes. An uploaded file is never stored itself: the photo is drawn again as a new JPEG file.
 * So hidden data, such as the place where it was taken, and anything else in the file is gone.
 *
 * The name is random. It is the only protection of a photo on a board that not everyone may see.
 */
final class Photos
{
    private const FOLDER = 'images/corkwall';

    private const SIZE = 1600;

    private const THUMB_SIZE = 640;

    /** About 60 megapixels. A larger one takes too much memory. */
    private const MAX_PIXELS = 60000000;

    /** If this server can work with photos. */
    public static function isAvailable(): bool
    {
        return \function_exists('imagecreatefromjpeg') && \function_exists('imagejpeg');
    }

    /** Stores an uploaded photo and returns its name. An empty name means that no photo was sent. */
    public static function add(?array $upload): string
    {
        $error = $upload['error'] ?? UPLOAD_ERR_NO_FILE;

        if ($error === UPLOAD_ERR_NO_FILE) {
            return '';
        }

        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_SIZE'));
        }

        if ($error !== UPLOAD_ERR_OK || !\is_string($upload['tmp_name'] ?? null) || !is_uploaded_file($upload['tmp_name'])) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_SAVE'));
        }

        return self::store($upload['tmp_name']);
    }

    /** Stores a copy of an image on this server, for example from a plugin, and returns its name. */
    public static function copy(string $file): string
    {
        return self::store($file);
    }

    private static function store(string $file): string
    {
        $image = self::read($file);
        $name  = bin2hex(random_bytes(16));

        try {
            self::write($image, $name . '.jpg', self::SIZE);
            self::write($image, $name . '_s.jpg', self::THUMB_SIZE);
        } catch (\Throwable) {
            self::delete($name);

            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_SAVE'));
        }

        return $name;
    }

    /** If two stored photos show the same picture. Two notes without a photo are the same too. */
    public static function isSame(string $first, string $second): bool
    {
        if ($first === '' || $second === '') {
            return $first === $second;
        }

        [$one, $two] = array_map(static fn (string $name): string => self::folder() . '/' . $name . '.jpg', [$first, $second]);

        return self::isName($first) && self::isName($second) && is_file($one) && is_file($two) && sha1_file($one) === sha1_file($two);
    }

    public static function delete(?string $name): void
    {
        if (!self::isName($name)) {
            return;
        }

        foreach (['.jpg', '_s.jpg'] as $end) {
            $file = self::folder() . '/' . $name . $end;

            if (is_file($file)) {
                try {
                    File::delete($file);
                } catch (\RuntimeException) {
                    // The note goes, also if the server does not let go of the file.
                }
            }
        }
    }

    /** Where the large photo of a note is on this site, or nothing. */
    public static function getPath(object $note): string
    {
        return self::isName($note->photo ?? null) ? self::FOLDER . '/' . $note->photo . '.jpg' : '';
    }

    /**
     * The photo with a link to the large one, or nothing.
     *
     * @param bool $isLarge If the page shows the large photo itself, instead of the small one.
     */
    public static function render(object $note, bool $isLarge = false): string
    {
        if (!self::isName($note->photo ?? null)) {
            return '';
        }

        $url = Uri::root(true) . '/' . self::FOLDER . '/' . $note->photo;
        $alt = htmlspecialchars(Text::sprintf('COM_CORKWALL_PHOTO_ALT', Uddeim::noteTitle($note)), ENT_QUOTES, 'UTF-8');

        return '<a class="corkwall-picture" href="' . $url . '.jpg" target="_blank"><img src="' . $url . ($isLarge ? '' : '_s') . '.jpg" alt="' . $alt . '"' . ($isLarge ? '' : ' loading="lazy"') . ' draggable="false"></a>';
    }

    private static function isName(?string $name): bool
    {
        return (bool) preg_match('/^[0-9a-f]{32}$/D', (string) $name);
    }

    private static function folder(): string
    {
        return JPATH_ROOT . '/' . self::FOLDER;
    }

    private static function read(string $file): \GdImage
    {
        $info = @getimagesize($file);
        $read = [IMAGETYPE_JPEG => 'imagecreatefromjpeg', IMAGETYPE_PNG => 'imagecreatefrompng', IMAGETYPE_WEBP => 'imagecreatefromwebp'][$info[2] ?? 0] ?? '';

        if (!$read || !\function_exists($read) || $info[0] < 1 || $info[1] < 1) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_TYPE'));
        }

        $pixels = $info[0] * $info[1];

        // Four bytes for each pixel, and room for the smaller copies.
        if ($pixels > self::MAX_PIXELS || $pixels * 5 + 32000000 > self::freeMemory()) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_SIZE'));
        }

        $image = @$read($file);

        if (!$image) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHOTO_TYPE'));
        }

        return $info[2] === IMAGETYPE_JPEG ? self::upright($image, $file) : $image;
    }

    /** A phone stores a photo lying down, with a note how to turn it. */
    private static function upright(\GdImage $image, string $file): \GdImage
    {
        $data  = \function_exists('exif_read_data') ? @exif_read_data($file) : false;
        $angle = [3 => 180, 6 => 270, 8 => 90][(int) ($data['Orientation'] ?? 0)] ?? 0;

        return $angle ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }

    private static function write(\GdImage $image, string $name, int $size): void
    {
        if (!is_dir(self::folder())) {
            Folder::create(self::folder());
            File::write(self::folder() . '/index.html', '<!DOCTYPE html><title></title>');
        }

        $width  = imagesx($image);
        $height = imagesy($image);
        $scale  = min(1, $size / max($width, $height));
        $to     = [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
        $copy   = imagecreatetruecolor(...$to);

        // JPEG has no transparency.
        imagefill($copy, 0, 0, imagecolorallocate($copy, 255, 255, 255));
        imagecopyresampled($copy, $image, 0, 0, 0, 0, $to[0], $to[1], $width, $height);

        if (!@imagejpeg($copy, self::folder() . '/' . $name, 82)) {
            throw new \RuntimeException('Cannot write the photo.');
        }
    }

    private static function freeMemory(): int
    {
        $value = (string) \ini_get('memory_limit');
        $limit = (int) $value * (['K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper(substr($value, -1))] ?? 1);

        return $limit > 0 ? $limit - memory_get_usage() : PHP_INT_MAX;
    }
}
