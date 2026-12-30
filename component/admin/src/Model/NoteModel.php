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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;

\defined('_JEXEC') or die;

class NoteModel extends AdminModel
{
    public $typeAlias = 'com_corkwall.note';

    protected $text_prefix = 'COM_CORKWALL';

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_corkwall.note', 'note', ['control' => 'jform', 'load_data' => $loadData]);

        if ($form && $loadData && !$this->getItem()->photo) {
            $form->removeField('remove_photo');
        }

        return $form;
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_corkwall.edit.note.data', []);

        return $data ?: $this->getItem();
    }

    public function save($data)
    {
        $id      = (int) ($data['id'] ?? 0);
        $waited  = $this->getWaiting([$id]);
        $current = $this->getTable();
        $current->load($id);

        if (!empty($data['remove_photo'])) {
            $data['photo'] = '';
        }

        if (!parent::save($data)) {
            return false;
        }

        if (!empty($data['remove_photo'])) {
            Photos::delete($current->photo);
        }

        // A date that the administrator chose in the form stays.
        $this->approve($waited, (string) $current->publish_down !== (string) ($data['publish_down'] ?? ''));

        return true;
    }

    public function publish(&$pks, $value = 1)
    {
        $waited = $value === 1 ? $this->getWaiting((array) $pks) : [];

        if (!parent::publish($pks, $value)) {
            return false;
        }

        $this->approve($waited);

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

    /** The lifetime of notes that waited and are published now starts, and their authors hear about it. */
    private function approve(array $ids, bool $keepDate = false): void
    {
        $notices = new Notices($this->getDatabase());

        foreach ($ids as $id) {
            $note  = $this->getTable();
            $board = $this->getTable('Board');

            if (!$note->load($id) || (int) $note->state !== 1 || !$board->load($note->board_id)) {
                continue;
            }

            if (!$keepDate) {
                $note->approve($board);
            }

            // With a date in the past, the note is not on the board.
            if (!$note->publish_down || $note->publish_down > Factory::getDate()->toSql()) {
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
