<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;

\defined('_JEXEC') or die;

class NoteModel extends AdminModel
{
    public $typeAlias = 'com_corkwall.note';

    protected $text_prefix = 'COM_CORKWALL';

    public function getForm($data = [], $loadData = true)
    {
        return $this->loadForm('com_corkwall.note', 'note', ['control' => 'jform', 'load_data' => $loadData]);
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_corkwall.edit.note.data', []);

        return $data ?: $this->getItem();
    }

    public function save($data)
    {
        $id     = (int) ($data['id'] ?? 0);
        $waited = $this->getWaiting([$id]);

        if (!parent::save($data)) {
            return false;
        }

        $this->tellAuthors($waited);

        return true;
    }

    public function publish(&$pks, $value = 1)
    {
        $waited = $value === 1 ? $this->getWaiting((array) $pks) : [];

        if (!parent::publish($pks, $value)) {
            return false;
        }

        $this->tellAuthors($waited);

        return true;
    }

    /** The IDs of the notes that wait for approval. */
    private function getWaiting(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('state') . ' = 0')
            ->whereIn($db->quoteName('id'), array_map('intval', $ids) ?: [0]);

        return $db->setQuery($query)->loadColumn();
    }

    /** The authors of notes that waited and are on the board now. */
    private function tellAuthors(array $ids): void
    {
        $notices = new Notices($this->getDatabase());

        foreach ($ids as $id) {
            $note  = $this->getTable();
            $board = $this->getTable('Board');

            if ($note->load($id) && (int) $note->state === 1 && $board->load($note->board_id)) {
                $notices->approved($board, $note);
            }
        }
    }

    protected function prepareTable($table)
    {
        if (!$table->id && !$table->created_by) {
            $table->created_by = (int) $this->getCurrentUser()->id;
        }
    }

    protected function canDelete($record)
    {
        return $this->getCurrentUser()->authorise('core.delete', 'com_corkwall.board.' . (int) $record->board_id);
    }

    protected function canEditState($record)
    {
        return $this->getCurrentUser()->authorise('core.edit.state', 'com_corkwall.board.' . (int) $record->board_id);
    }
}
