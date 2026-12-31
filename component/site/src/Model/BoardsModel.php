<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\DatabaseQuery;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Favourites;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Jem;

\defined('_JEXEC') or die;

/** All boards that the current user may see, for the list of boards and the module. */
class BoardsModel extends BaseDatabaseModel
{
    /** The boards as visitors have them, see BoardTable::open(). The keys are their IDs. */
    public function getBoards(): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_boards'))
            ->where($db->quoteName('state') . ' = 1')
            ->whereIn($db->quoteName('access'), $this->getCurrentUser()->getAuthorisedViewLevels())
            ->order([$db->quoteName('title'), $db->quoteName('id')]);
        $boards = [];

        foreach ($db->setQuery($query)->loadColumn() as $id) {
            $board = $this->getMVCFactory()->createTable('Board', 'Administrator');

            if ($board->open((int) $id)) {
                $boards[(int) $id] = $board;
            }
        }

        return $boards;
    }

    /** How many notes are on these boards, as board ID => number. */
    public function countNotes(array $boards): array
    {
        $db    = $this->getDatabase();
        $board = $db->quoteName('board_id');
        $query = $this->currentNotes(array_keys($boards))
            ->select([$board, 'COUNT(*) AS ' . $db->quoteName('number')])
            ->group($board);

        return array_map('intval', $db->setQuery($query)->loadAssocList('board_id', 'number'));
    }

    /** How many favourites the current user has on these boards, as board ID => number. */
    public function countFavourites(array $boards): array
    {
        $userId = (int) $this->getCurrentUser()->id;

        if (!$userId) {
            return [];
        }

        $db    = $this->getDatabase();
        $board = $db->quoteName('board_id');
        $query = $this->currentNotes(array_keys($boards))
            ->select([$board, 'COUNT(*) AS ' . $db->quoteName('number')])
            ->where($db->quoteName('id') . ' IN (' . Favourites::ofUser($db, $userId) . ')')
            ->group($board);

        return array_map('intval', $db->setQuery($query)->loadAssocList('board_id', 'number'));
    }

    /** The next activities on these boards, the first one first. */
    public function getActivities(array $boards, int $limit): array
    {
        $db     = $this->getDatabase();
        $boards = array_filter($boards, static fn (object $board): bool => (int) $board->events === 1);
        $query  = $this->currentNotes(array_keys($boards))
            ->select($db->quoteName(['id', 'board_id', 'title', 'text', 'event_date', 'event_time', 'place']))
            ->where($db->quoteName('event_date') . ' IS NOT NULL')
            ->order($db->quoteName(['event_date', 'event_time', 'id']));

        return $db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /** The newest notes on these boards, by the time they came on the board. Requests that are filled are not news. */
    public function getNewest(array $boards, int $limit): array
    {
        $db      = $this->getDatabase();
        $canFill = array_keys(array_filter($boards, Extras::canFulfil(...)));
        $query   = $this->currentNotes(array_keys($boards))
            ->select($db->quoteName(['id', 'board_id', 'title', 'text', 'topic', 'region', 'event_date', 'event_time', 'moment', 'place', 'posted']))
            ->order([$db->quoteName('posted') . ' DESC', $db->quoteName('id') . ' DESC']);

        if ($canFill) {
            $query->where('(' . $db->quoteName('fulfilled') . ' = 0 OR ' . $db->quoteName('board_id') . ' NOT IN (' . implode(',', $canFill) . '))');
        }

        return $db->setQuery($query, 0, $limit)->loadObjectList();
    }

    /** The next activities and events of JEM on these boards. An event of JEM has a url, and is there once. */
    public function getUpcoming(array $boards, int $limit): array
    {
        $events = [];

        foreach ($boards as $board) {
            foreach (Jem::getEvents($board, $limit) as $event) {
                $events[$event->id] = $event;
            }
        }

        $all = [...$this->getActivities($boards, $limit), ...array_values($events)];
        usort($all, static fn (object $a, object $b): int => [$a->event_date, $a->event_time] <=> [$b->event_date, $b->event_time]);

        return \array_slice($all, 0, $limit);
    }

    /** What everybody who may see the board sees, so not the notes that wait for approval. */
    private function currentNotes(array $boardIds): DatabaseQuery
    {
        $db  = $this->getDatabase();
        $now = Factory::getDate()->toSql();

        return $db->getQuery(true)
            ->from($db->quoteName('#__corkwall_notes'))
            ->whereIn($db->quoteName('board_id'), $boardIds ?: [0])
            ->where($db->quoteName('state') . ' = 1')
            ->where('(' . $db->quoteName('publish_down') . ' IS NULL OR ' . $db->quoteName('publish_down') . ' > :now)')
            ->bind(':now', $now);
    }
}
