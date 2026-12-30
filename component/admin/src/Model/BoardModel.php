<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\MVC\Model\AdminModel;

\defined('_JEXEC') or die;

class BoardModel extends AdminModel
{
    public $typeAlias = 'com_corkwall.board';

    protected $text_prefix = 'COM_CORKWALL';

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_corkwall.board', 'board', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form) {
            return false;
        }

        $id    = (int) ($data['id'] ?? $form->getValue('id'));
        $asset = $id ? 'com_corkwall.board.' . $id : 'com_corkwall';

        if (!$this->getCurrentUser()->authorise('core.edit.state', $asset)) {
            $form->setFieldAttribute('state', 'disabled', 'true');
            $form->setFieldAttribute('state', 'filter', 'unset');
        }

        if (!$this->getCurrentUser()->authorise('core.admin', 'com_corkwall')) {
            $form->removeField('rules');
        }

        return $form;
    }

    protected function loadFormData()
    {
        $data = \Joomla\CMS\Factory::getApplication()->getUserState('com_corkwall.edit.board.data', []);

        return $data ?: $this->getItem();
    }

    protected function canDelete($record)
    {
        return $record->state == -2 && $this->getCurrentUser()->authorise('core.delete', 'com_corkwall.board.' . (int) $record->id);
    }

    protected function canEditState($record)
    {
        return $this->getCurrentUser()->authorise('core.edit.state', empty($record->id) ? 'com_corkwall' : 'com_corkwall.board.' . (int) $record->id);
    }
}
