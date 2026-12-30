<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;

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
