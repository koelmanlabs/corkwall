<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

/**
 * Finds a free place on the wall. A new note only has to avoid the notes that share its page: the newest ones.
 * Every page is a row of consecutive notes, so older pages stay tidy too.
 *
 * Sizes are in rem and match cork.css, for a wall of the usual width.
 */
final class Placement
{
    private const COLUMNS = 4;

    private const ROW_HEIGHT = 16;

    private const WALL_WIDTH = 50;

    /** Space between the notes and the frame, on both sides together. */
    private const EDGES = 2;

    private const NOTE_WIDTH = 11;

    private const NOTE_HEIGHT = 13;

    /** Height of a wall with room for all notes of a page. */
    public static function wallHeight(int $perPage): int
    {
        return self::rows($perPage) * self::ROW_HEIGHT + self::EDGES;
    }

    /** Height that is needed to show these notes, so a board with a few notes is not mostly empty. */
    public static function visibleHeight(array $notes, int $perPage): int
    {
        $full   = self::wallHeight($perPage);
        $lowest = $notes ? max(array_map(static fn ($note) => (int) $note->pos_y, $notes)) : 0;

        return (int) min($full, max(2 * self::ROW_HEIGHT, ceil($lowest / NoteTable::MAX_POSITION * ($full - self::EDGES - self::NOTE_HEIGHT)) + self::ROW_HEIGHT + 2));
    }

    /** The first free place, or the one with the least overlap. Returns [x, y]. */
    public static function find(array $others, int $perPage): array
    {
        $rows  = self::rows($perPage);
        $best  = [0, 0];
        $least = INF;

        for ($slot = 0; $slot < $rows * self::COLUMNS; $slot++) {
            $x       = intdiv(NoteTable::MAX_POSITION * ($slot % self::COLUMNS), self::COLUMNS - 1);
            $y       = intdiv(NoteTable::MAX_POSITION * intdiv($slot, self::COLUMNS), max(1, $rows - 1));
            $overlap = 0;

            foreach ($others as $other) {
                $overlap += self::overlap($x - $other->pos_x, $y - $other->pos_y, $perPage);
            }

            if ($overlap < $least) {
                [$best, $least] = [[$x, $y], $overlap];
            }

            if ($overlap <= 0) {
                break;
            }
        }

        // A little disorder, as on a real board.
        return [
            max(0, min(NoteTable::MAX_POSITION, $best[0] + random_int(-15, 15))),
            max(0, min(NoteTable::MAX_POSITION, $best[1] + random_int(-4, 4))),
        ];
    }

    private static function overlap(int $dx, int $dy, int $perPage): float
    {
        $width  = self::NOTE_WIDTH - abs($dx) * (self::WALL_WIDTH - self::NOTE_WIDTH) / NoteTable::MAX_POSITION;
        $height = self::NOTE_HEIGHT - abs($dy) * (self::wallHeight($perPage) - self::EDGES - self::NOTE_HEIGHT) / NoteTable::MAX_POSITION;

        return max(0, $width) * max(0, $height);
    }

    private static function rows(int $perPage): int
    {
        return max(2, (int) ceil($perPage / self::COLUMNS));
    }
}
