<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\Registry\Registry;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

/** Settings of a board for longer notes, such as vacancies. What a note already has stays when a setting is turned off. */
final class Extras
{
    private const LENGTHS = [500, 1000, NoteTable::MAX_LENGTH];

    public static function hasTitles(object $board): bool
    {
        return (bool) self::params($board)->get('titles', 0);
    }

    /** How many characters the text of a note can have. A note that is longer already can keep its length. */
    public static function maxLength(object $board, ?object $note = null): int
    {
        $length = (int) self::params($board)->get('max_text', self::LENGTHS[0]);

        return max(\in_array($length, self::LENGTHS, true) ? $length : self::LENGTHS[0], mb_strlen((string) ($note->text ?? '')));
    }

    /** If authors can say when, where and how many people they look for. */
    public static function hasDetails(object $board): bool
    {
        return (bool) self::params($board)->get('details', 0);
    }

    /** If notes on this board can have a day, after which they disappear. See needsDay(). */
    public static function hasDays(object $board): bool
    {
        return (int) $board->events === 1 || self::hasDetails($board);
    }

    /** On the board of a neighbourhood or club, authors can also post a note that is not an activity. Other boards with activities only have those. */
    public static function needsDay(object $board): bool
    {
        return (int) $board->events === 1 && Purpose::of($board) !== Purpose::AREA;
    }

    /** If the board has both activities and other notes. */
    public static function isMixed(object $board): bool
    {
        return (int) $board->events === 1 && !self::needsDay($board);
    }

    public static function canFulfil(object $board): bool
    {
        return (bool) self::params($board)->get('fulfil', 0);
    }

    public static function isFulfilled(object $board, object $note): bool
    {
        return (int) $note->fulfilled === 1 && self::canFulfil($board);
    }

    public static function tellsRelay(object $board): bool
    {
        return (bool) self::params($board)->get('relay_notice', 1);
    }

    private static function params(object $board): Registry
    {
        return new Registry($board->params);
    }
}
