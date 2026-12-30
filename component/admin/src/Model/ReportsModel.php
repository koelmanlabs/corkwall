<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Factory;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;

\defined('_JEXEC') or die;

/** Notes on the boards with reports that wait, for the boards where the current user is a moderator. */
class ReportsModel extends NotesModel
{
    protected $filterFormName = 'filter_reports';

    public function getItems()
    {
        $items = parent::getItems();

        if (!$items) {
            return $items;
        }

        $open = (new Reports($this->getDatabase()))->getOpen(array_column($items, 'id'));

        foreach ($items as $item) {
            $item->reports = $open[(int) $item->id] ?? [];
        }

        return $items;
    }

    protected function getListQuery()
    {
        $db     = $this->getDatabase();
        $user   = $this->getCurrentUser();
        $boards = $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__corkwall_boards')))->loadColumn();
        $boards = array_filter($boards, static fn ($id): bool => $user->authorise('core.edit.state', 'com_corkwall.board.' . (int) $id));
        $now    = Factory::getDate()->toSql();

        return parent::getListQuery()
            ->where($db->quoteName('a.state') . ' = 1')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > :now)')
            ->where($db->quoteName('a.id') . ' IN (' . Reports::openNotes($db) . ')')
            ->whereIn($db->quoteName('a.board_id'), array_map('intval', $boards) ?: [0])
            ->bind(':now', $now);
    }
}
