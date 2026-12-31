<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;

\defined('_JEXEC') or die;

/** Access to uddeIM. A fault in uddeIM must never break the board. */
final class Uddeim
{
    /** The API of uddeIM 6, or null. */
    public static function getApi(): ?object
    {
        if (!ComponentHelper::isEnabled('com_uddeim')) {
            return null;
        }

        return self::guard(static function (): ?object {
            $component = Factory::getApplication()->bootComponent('com_uddeim');
            $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

            return $api && method_exists($api, 'sendNotices') ? $api : null;
        });
    }

    /** The result of the action, or null after a fault. */
    public static function guard(callable $action): mixed
    {
        try {
            return $action();
        } catch (\Throwable $e) {
            Log::add('CorkWall, uddeIM: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return null;
        }
    }

    /** The title of a note, or the start of its text. */
    public static function noteTitle(object $note): string
    {
        return self::title((string) ($note->title ?? '') !== '' ? $note->title : $note->text);
    }

    /** The start of a text. */
    public static function title(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > 60 ? rtrim(mb_substr($text, 0, 59)) . '…' : $text;
    }

    /** For a notice: other signs for brackets, so that a text of a user cannot contain BB code or HTML. uddeIM would remove a tag. */
    public static function plain(string $text): string
    {
        return strtr($text, ['[' => '(', ']' => ')', '<' => '‹', '>' => '›']);
    }

    public static function getNoteLink(object $note): string
    {
        $id = (int) $note->id;

        return 'index.php?option=com_corkwall&view=board&id=' . (int) $note->board_id . '&noteid=' . $id . '#note-' . $id;
    }
}
