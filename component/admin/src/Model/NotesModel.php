<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;

\defined('_JEXEC') or die;

class NotesModel extends ListModel
{
    public function __construct($config = [], ?MVCFactoryInterface $factory = null)
    {
        $config['filter_fields'] ??= ['id', 'a.id', 'text', 'a.text', 'state', 'a.state', 'created', 'a.created', 'board_id', 'b.title', 'author'];

        parent::__construct($config, $factory);
    }

    protected function populateState($ordering = 'a.created', $direction = 'DESC')
    {
        parent::populateState($ordering, $direction);
    }

    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.search') . ':' . $this->getState('filter.state') . ':' . $this->getState('filter.board_id'));
    }

    protected function _getList($query, $limitstart = 0, $limit = 0)
    {
        $notes = parent::_getList($query, $limitstart, $limit);
        array_map(Purpose::apply(...), $notes);

        return $notes;
    }

    protected function getListQuery()
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select('a.*')
            ->select($db->quoteName('b.title', 'board_title'))
            ->select($db->quoteName(['b.regions', 'b.region_label', 'b.events', 'b.params']))
            ->select('COALESCE(' . $db->quoteName('u.name') . ', ' . $db->quoteName('a.author_name') . ') AS ' . $db->quoteName('author'))
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->join('LEFT', $db->quoteName('#__corkwall_boards', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.board_id'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.created_by'));

        $state = $this->getState('filter.state');

        if (is_numeric($state)) {
            $state = (int) $state;
            $query->where($db->quoteName('a.state') . ' = :state')->bind(':state', $state, ParameterType::INTEGER);
        } elseif ($state !== '*') {
            $query->whereIn($db->quoteName('a.state'), [0, 1]);
        }

        if ($board = (int) $this->getState('filter.board_id')) {
            $query->where($db->quoteName('a.board_id') . ' = :board')->bind(':board', $board, ParameterType::INTEGER);
        }

        if ($search = trim((string) $this->getState('filter.search'))) {
            $search = '%' . str_replace(' ', '%', mb_strtolower($search)) . '%';
            $names  = array_map(static fn (string $field): string => 'LOWER(' . $db->quoteName($field) . ') LIKE ', ['a.text', 'a.title', 'u.name', 'u.username', 'a.author_name']);
            $query->where('(' . $names[0] . ':text OR ' . $names[1] . ':title OR ' . $names[2] . ':name OR ' . $names[3] . ':username OR ' . $names[4] . ':guest)')
                ->bind([':text', ':title', ':name', ':username', ':guest'], $search);
        }

        return $query->order(
            $db->quoteName($db->escape($this->getState('list.ordering', 'a.created'))) . ' ' . $db->escape($this->getState('list.direction', 'DESC'))
        );
    }
}
