<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseQuery;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;

\defined('_JEXEC') or die;

/**
 * Figures about the boards where the current user is a moderator. Read-only.
 * Days and hours are in the time zone of the user. Notes that are deleted do not count.
 */
class StatisticsModel extends BaseDatabaseModel
{
    /** Choice => the first day of the period, counted from today. */
    public const PERIODS = [
        '7'   => '-6 days',
        '30'  => '-29 days',
        '90'  => '-89 days',
        '12m' => 'first day of -11 months',
    ];

    private string $period = '30';

    /** 0 = all boards. */
    private int $boardId = 0;

    private ?array $boards = null;

    private ?array $moments = null;

    /** Unknown periods and boards of other moderators are ignored. */
    public function choose(string $period, int $boardId): void
    {
        $this->period  = isset(self::PERIODS[$period]) ? $period : '30';
        $this->boardId = isset($this->getBoards()[$boardId]) ? $boardId : 0;
        $this->moments = null;
    }

    public function getPeriod(): string
    {
        return $this->period;
    }

    public function getBoardId(): int
    {
        return $this->boardId;
    }

    /**
     * The boards that the user moderates, by ID. On each board: visible, pending, reported (numbers of notes),
     * stored (what counts for the maximum of the board), oldest_pending and last_created.
     *
     * @return array<int, object>
     */
    public function getBoards(): array
    {
        if ($this->boards !== null) {
            return $this->boards;
        }

        $db      = $this->getDatabase();
        $user    = $this->getCurrentUser();
        $current = '(' . $db->quoteName('n.publish_down') . ' IS NULL OR ' . $db->quoteName('n.publish_down') . ' > ' . $db->quote(Factory::getDate()->toSql()) . ')';
        $visible = $db->quoteName('n.state') . ' = 1 AND ' . $current;
        $pending = $db->quoteName('n.state') . ' = 0';
        $count   = static fn (string $condition, string $name): string => 'SUM(CASE WHEN ' . $condition . ' THEN 1 ELSE 0 END) AS ' . $db->quoteName($name);
        $boards  = $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName(['b.id', 'b.title', 'b.state', 'b.max_notes', 'b.access']))
                ->select($db->quoteName('v.title', 'access_title'))
                ->from($db->quoteName('#__corkwall_boards', 'b'))
                ->join('LEFT', $db->quoteName('#__viewlevels', 'v'), $db->quoteName('v.id') . ' = ' . $db->quoteName('b.access'))
                ->whereIn($db->quoteName('b.state'), [0, 1])
                ->order($db->quoteName('b.title'))
        )->loadObjectList('id');
        $figures = $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName('n.board_id'))
                ->select($count($visible, 'visible'))
                ->select($count($pending, 'pending'))
                ->select($count($current, 'stored'))
                ->select($count($visible . ' AND ' . $db->quoteName('n.id') . ' IN (' . Reports::openNotes($db) . ')', 'reported'))
                ->select('MIN(CASE WHEN ' . $pending . ' THEN ' . $db->quoteName('n.created') . ' END) AS ' . $db->quoteName('oldest_pending'))
                ->select('MAX(' . $db->quoteName('n.created') . ') AS ' . $db->quoteName('last_created'))
                ->from($db->quoteName('#__corkwall_notes', 'n'))
                ->group($db->quoteName('n.board_id'))
        )->loadObjectList('board_id');

        $this->boards = [];

        foreach ($boards as $id => $board) {
            if (!$user->authorise('core.edit.state', 'com_corkwall.board.' . (int) $id)) {
                continue;
            }

            foreach (['visible', 'pending', 'stored', 'reported'] as $name) {
                $board->$name = (int) ($figures[$id]->$name ?? 0);
            }

            $board->oldest_pending    = $figures[$id]->oldest_pending ?? null;
            $board->last_created      = $figures[$id]->last_created ?? null;
            $this->boards[(int) $id] = $board;
        }

        return $this->boards;
    }

    /** The boards of the choice. */
    public function getChosenBoards(): array
    {
        return $this->boardId ? [$this->boardId => $this->getBoards()[$this->boardId]] : $this->getBoards();
    }

    /**
     * Notes for each day, or for each month in the longest period.
     *
     * @return array<string, int>  First day (Y-m-d) => number, the oldest first
     */
    public function getPlaced(): array
    {
        [$format, $step] = $this->period === '12m' ? ['Y-m-01', '+1 month'] : ['Y-m-d', '+1 day'];
        $numbers         = [];
        $today           = $this->today();

        for ($day = $this->first(); $day <= $today; $day = $day->modify($step)) {
            $numbers[$day->format($format)] = 0;
        }

        foreach ($this->getMoments() as [, $time, $number]) {
            $date = $time->format($format);

            if (isset($numbers[$date])) {
                $numbers[$date] += $number;
            }
        }

        return $numbers;
    }

    /** @return array{days: array<int, int>, hours: array<int, int>}  Notes by day of the week (1 = Monday) and by hour (0 to 23) */
    public function getBusy(): array
    {
        $days  = array_fill(1, 7, 0);
        $hours = array_fill(0, 24, 0);

        foreach ($this->getMoments() as [, $time, $number]) {
            $days[(int) $time->format('N')]  += $number;
            $hours[(int) $time->format('G')] += $number;
        }

        return ['days' => $days, 'hours' => $hours];
    }

    /** @return array<int, int>  Board ID => notes in the period, most first */
    public function getPerBoard(): array
    {
        $numbers = array_fill_keys(array_keys($this->getChosenBoards()), 0);

        foreach ($this->getMoments() as [$board, , $number]) {
            $numbers[$board] += $number;
        }

        arsort($numbers);

        return $numbers;
    }

    /** @return array{members: int, guest_notes: int}  Different members who placed a note, and the notes of guests */
    public function getWriters(): array
    {
        $db     = $this->getDatabase();
        $author = $db->quoteName('n.created_by');
        $query  = $this->notes()
            ->select('COUNT(DISTINCT CASE WHEN ' . $author . ' > 0 THEN ' . $author . ' END) AS ' . $db->quoteName('members'))
            ->select('COALESCE(SUM(CASE WHEN ' . $author . ' = 0 THEN 1 ELSE 0 END), 0) AS ' . $db->quoteName('guest_notes'));

        return array_map('intval', $db->setQuery($query)->loadAssoc());
    }

    /** @return object[]  Members with the most notes: name and number */
    public function getTopWriters(int $limit = 5): array
    {
        $db    = $this->getDatabase();
        $name  = $db->quoteName(Reports::nameField());
        $query = $this->notes()
            ->select($name . ' AS ' . $db->quoteName('name'))
            ->select('COUNT(*) AS ' . $db->quoteName('number'))
            ->join('INNER', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('n.created_by'))
            ->group([$db->quoteName('u.id'), $name])
            ->order([$db->quoteName('number') . ' DESC', $name . ' ASC']);

        return $db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /** @return object[]  Topics with the most notes: name and number */
    public function getTopTopics(int $limit = 5): array
    {
        $db    = $this->getDatabase();
        $topic = $db->quoteName('n.topic');
        $query = $this->notes()
            ->select($topic . ' AS ' . $db->quoteName('name'))
            ->select('COUNT(*) AS ' . $db->quoteName('number'))
            ->where($topic . " <> ''")
            ->group($topic)
            ->order([$db->quoteName('number') . ' DESC', $topic . ' ASC']);

        return $db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /** Reports that members made in the period, about notes that are still there. */
    public function getReportCount(): int
    {
        $db    = $this->getDatabase();
        $since = $this->since();
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__corkwall_reports', 'r'))
            ->join('INNER', $db->quoteName('#__corkwall_notes', 'n'), $db->quoteName('n.id') . ' = ' . $db->quoteName('r.note_id'))
            ->where($db->quoteName('r.created') . ' >= :since')
            ->whereIn($db->quoteName('n.board_id'), array_keys($this->getChosenBoards()) ?: [0])
            ->bind(':since', $since);

        return (int) $db->setQuery($query)->loadResult();
    }

    /** @return array<int, array{int, \DateTimeImmutable, int}>  Board ID, moment in the time zone of the user, number of notes */
    private function getMoments(): array
    {
        if ($this->moments !== null) {
            return $this->moments;
        }

        // The database counts by hour. Where the clock is not a whole number of hours from UTC, it counts by minute.
        $zone  = $this->today()->getTimezone();
        $whole = $this->first()->getOffset() % 3600 === 0 && (new \DateTimeImmutable('now', $zone))->getOffset() % 3600 === 0;
        $db    = $this->getDatabase();
        $slot  = 'LEFT(CAST(' . $db->quoteName('n.created') . ' AS CHAR(19)), ' . ($whole ? 13 : 16) . ')';
        $query = $this->notes()
            ->select($db->quoteName('n.board_id'))
            ->select($slot . ' AS ' . $db->quoteName('slot'))
            ->select('COUNT(*) AS ' . $db->quoteName('number'))
            ->group([$db->quoteName('n.board_id'), $slot]);
        $utc   = new \DateTimeZone('UTC');

        $this->moments = [];

        foreach ($db->setQuery($query)->loadObjectList() as $row) {
            $time            = new \DateTimeImmutable($row->slot . ($whole ? ':00' : ''), $utc);
            $this->moments[] = [(int) $row->board_id, $time->setTimezone($zone), (int) $row->number];
        }

        return $this->moments;
    }

    /** Selects from the notes of the period, on the chosen boards. */
    private function notes(): DatabaseQuery
    {
        $db    = $this->getDatabase();
        $since = $this->since();

        return $db->getQuery(true)
            ->from($db->quoteName('#__corkwall_notes', 'n'))
            ->where($db->quoteName('n.created') . ' >= :since')
            ->whereIn($db->quoteName('n.state'), [0, 1])
            ->whereIn($db->quoteName('n.board_id'), array_keys($this->getChosenBoards()) ?: [0])
            ->bind(':since', $since);
    }

    private function since(): string
    {
        return $this->first()->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    private function first(): \DateTimeImmutable
    {
        return $this->today()->modify(self::PERIODS[$this->period]);
    }

    private function today(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('today', $this->getCurrentUser()->getTimezone());
    }
}
