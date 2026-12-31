<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The house style of the organisation, from the options of CorkWall. It is for all boards, and brand.css draws it. */
final class Brand
{
    public const MAIN = '#1f5f8b';

    public const ACCENT = '#a32a1d';

    private const FONTS = [
        'sans'  => 'system-ui, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'serif' => 'Georgia, "Times New Roman", serif',
    ];

    /** The corners of cards and pictures, and of buttons and fields. */
    private const CORNERS = ['square' => ['0', '0'], 'round' => ['1rem', '1.5rem']];

    /** The largest size of the logo in a mail, in pixels. */
    private const LOGO_WIDTH = 240;

    private const LOGO_HEIGHT = 80;

    private const MAX_LOGO_PIXELS = 25_000_000;

    public static function isOn(): bool
    {
        return (bool) self::params()->get('brand', 0);
    }

    public static function mainColor(): string
    {
        return Style::cleanColor(self::params()->get('brand_color'), self::MAIN);
    }

    /** Main color, mixed with a lot of white. Black text is always readable on it. */
    public static function softColor(): string
    {
        $parts = array_map(static fn (string $hex): int => (int) round(255 - (255 - hexdec($hex)) * .14), str_split(substr(self::mainColor(), 1), 2));

        return vsprintf('#%02x%02x%02x', $parts);
    }

    /** Every page of CorkWall calls this, and the module too. Without a house style, it does nothing. */
    public static function useStyle(): void
    {
        if (!self::isOn()) {
            return;
        }

        $main   = self::mainColor();
        $accent = Style::cleanColor(self::params()->get('brand_accent'), self::ACCENT);
        $css    = ':root{--corkwall-main:' . $main . ';--corkwall-on-main:' . self::textOn($main)
            . ';--corkwall-accent:' . $accent . ';--corkwall-on-accent:' . self::textOn($accent) . ';--corkwall-soft:' . self::softColor() . '}';

        if ($font = self::FONTS[self::choice('brand_font')] ?? '') {
            $css .= ':is(.com-corkwall,.corkwall-upcoming),.com-corkwall :is(h1,h2,.btn,input,select,textarea){font-family:' . $font . '}';
        }

        if ([$card, $button] = self::CORNERS[self::choice('brand_corners')] ?? null) {
            $css .= '.com-corkwall :is(.corkwall-message,.corkwall-map img,.corkwall-osm,.corkwall-ask,.corkwall-organisation,.corkwall-jem li,.alert){border-radius:' . $card . '}'
                . '.com-corkwall :is(.btn,.form-control,.form-select){border-radius:' . $button . '}';
        }

        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.brand');

        // The module can be on the same page as a board.
        if (!$assets->assetExists('style', 'com_corkwall.brand.colors')) {
            $assets->addInlineStyle($css, ['name' => 'com_corkwall.brand.colors']);
        }
    }

    /** The logo and the name, for above a board. A site that already has them in its template can leave them out. */
    public static function header(): string
    {
        $show = self::choice('brand_show', 'both');
        $data = [
            'name' => \in_array($show, ['both', 'name'], true) ? self::text('brand_name') : '',
            'logo' => \in_array($show, ['both', 'logo'], true) ? self::logo() : '',
            'alt'  => $show === 'logo' ? self::text('brand_name') : '',
        ];

        return self::isOn() && $data['name'] . $data['logo'] !== '' ? self::render('header', $data) : '';
    }

    /** How to reach the organisation, for below a board. */
    public static function contact(): string
    {
        $data = self::contactData();

        return self::isOn() && implode('', $data) !== '' ? self::render('contact', $data + ['name' => self::text('brand_name')]) : '';
    }

    /** @return array{text: string, phone: string, email: string, url: string} */
    private static function contactData(): array
    {
        $url = self::text('brand_url');

        return [
            'text'  => self::text('brand_text'),
            'phone' => self::text('brand_phone'),
            'email' => filter_var(self::text('brand_email'), FILTER_VALIDATE_EMAIL) ?: '',
            'url'   => preg_match('#\Ahttps?://#i', $url) ? $url : '',
        ];
    }

    /** The house style for a mail, where a style sheet does not work. Without a house style: the name of the site and quiet colors. */
    public static function forMail(): array
    {
        $isOn   = self::isOn();
        $main   = $isOn ? self::mainColor() : self::MAIN;
        $square = $isOn && self::choice('brand_corners') === 'square';

        return [
            'name'     => ($isOn ? self::text('brand_name') : '') ?: (string) Factory::getApplication()->get('sitename'),
            // Without a logo, the name is always there: a mail has no other header.
            'showName' => !$isOn || self::choice('brand_show', 'both') !== 'logo',
            'main'     => $main,
            'onMain'   => self::textOn($main),
            'font'     => ($isOn ? self::FONTS[self::choice('brand_font')] ?? '' : '') ?: self::FONTS['sans'],
            'card'     => $square ? '0' : '10px',
            'button'   => $square ? '0' : '6px',
            'contact'  => $isOn ? self::contactData() : [],
        ];
    }

    /**
     * The logo to put in a mail itself, because many mail programs do not load pictures from a site. It is at most twice as large as
     * shown, so that it is sharp and the mail stays small.
     *
     * @return ?array{data: string, type: string, extension: string, width: int, height: int} Null without a logo that mail programs can show.
     */
    public static function logoForMail(): ?array
    {
        static $logos = [];

        $logo = self::isOn() ? self::logo() : '';

        return $logos[$logo] ??= $logo === '' ? null : self::readLogo($logo);
    }

    private static function readLogo(string $logo): ?array
    {
        $root = (string) realpath(JPATH_ROOT);
        $file = (string) realpath(JPATH_ROOT . '/' . urldecode($logo));
        $size = str_starts_with($file, $root . DIRECTORY_SEPARATOR) && is_file($file) ? @getimagesize($file) : false;

        // An SVG has no size here, and mail programs do not show it. A very large picture takes too much memory.
        if (!$size || $size[0] < 1 || $size[1] < 1 || $size[0] * $size[1] > self::MAX_LOGO_PIXELS) {
            return null;
        }

        [$width, $height, $type] = $size;
        $scale  = min(1, self::LOGO_WIDTH / $width, self::LOGO_HEIGHT / $height);
        $result = ['width' => max(1, (int) round($width * $scale)), 'height' => max(1, (int) round($height * $scale))];
        $ready  = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_GIF => 'gif'][$type] ?? null;

        if ($ready && $width <= 2 * self::LOGO_WIDTH && $height <= 2 * self::LOGO_HEIGHT) {
            return $result + ['data' => (string) file_get_contents($file), 'type' => $size['mime'], 'extension' => $ready];
        }

        $source = \function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($file)) : false;

        if (!$source) {
            return null;
        }

        $large  = min(1, 2 * $scale);
        $target = imagecreatetruecolor(max(1, (int) round($width * $large)), max(1, (int) round($height * $large)));
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);
        ob_start();
        imagepng($target);

        return $result + ['data' => (string) ob_get_clean(), 'type' => 'image/png', 'extension' => 'png'];
    }

    private static function render(string $layout, array $data): string
    {
        // Without a path: Joomla puts a given path before the overrides of the template.
        return LayoutHelper::render('corkwall.' . $layout, $data, '', ['component' => 'com_corkwall', 'client' => 0]);
    }

    private static function logo(): string
    {
        $logo = self::text('brand_logo');

        return $logo === '' ? '' : (string) HTMLHelper::_('cleanImageURL', $logo)->url;
    }

    private static function textOn(string $color): string
    {
        return Style::isDark($color) ? '#ffffff' : '#000000';
    }

    private static function text(string $name): string
    {
        return trim((string) self::params()->get($name, ''));
    }

    private static function choice(string $name, string $default = ''): string
    {
        return self::text($name) ?: $default;
    }

    private static function params(): Registry
    {
        return ComponentHelper::getParams('com_corkwall');
    }
}
