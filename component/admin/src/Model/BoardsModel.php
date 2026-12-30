<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

class BoardsModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        $config['filter_fields'] ??= ['id', 'a.id', 'title', 'a.title', 'state', 'a.state', 'access', 'a.access', 'notes'];

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.title', $direction = 'ASC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search') . ':' . $this->getState('filter.state'));
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $count = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__corkwall_notes', 'n'))
            ->where($db->quoteName('n.board_id') . ' = ' . $db->quoteName('a.id'));
        $pending = clone $count;
        $pending->where($db->quoteName('n.state') . ' = 0');

        $query = $db->getQuery(true)
            ->select('a.*')
            ->select($db->quoteName('l.title', 'access_title'))
            ->select('(' . $count . ') AS ' . $db->quoteName('notes'))
            ->select('(' . $pending . ') AS ' . $db->quoteName('pending'))
            ->from($db->quoteName('#__corkwall_boards', 'a'))
            ->join('LEFT', $db->quoteName('#__viewlevels', 'l'), $db->quoteName('l.id') . ' = ' . $db->quoteName('a.access'));

        $state = $this->getState('filter.state');

        if (is_numeric($state)) {
            $state = (int) $state;
            $query->where($db->quoteName('a.state') . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        } elseif ($state !== '*') {
            $query->whereIn($db->quoteName('a.state'), [0, 1]);
        }

        if ($search = trim((string) $this->getState('filter.search'))) {
            $search = '%' . str_replace(' ', '%', mb_strtolower($search)) . '%';
            $query->where('LOWER(' . $db->quoteName('a.title') . ') LIKE :search')->bind(':search', $search);
        }

        return $query->order(
            $db->quoteName($db->escape($this->getState('list.ordering', 'a.title'))) . ' ' . $db->escape($this->getState('list.direction', 'ASC'))
        );
    }
}
