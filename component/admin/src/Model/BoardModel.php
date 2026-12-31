<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\MVC\Model\AdminModel;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Jem;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;

\defined('_JEXEC') or die;

class BoardModel extends AdminModel
{
    public $typeAlias = 'com_corkwall.board';

    protected $text_prefix = 'COM_CORKWALL';

    /** Settings that the form only has with JEM. */
    private const JEM = ['jem', 'jem_categories'];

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

        if (!Jem::isInstalled()) {
            foreach (self::JEM as $name) {
                $form->removeField($name, 'params');
            }
        }

        return $form;
    }

    public function save($data)
    {
        // The board keeps its choices if JEM is off for a while.
        if (!Jem::isInstalled() && !empty($data['id'])) {
            $data['params'] = ($data['params'] ?? []) + array_intersect_key((array) $this->getItem((int) $data['id'])->params, array_flip(self::JEM));
        }

        return parent::save($data);
    }

    protected function loadFormData()
    {
        $data = \Joomla\CMS\Factory::getApplication()->getUserState('com_corkwall.edit.board.data', []);

        if ($data) {
            return $data;
        }

        $item   = $this->getItem();
        $relays = Contact::relays($item);

        $item->params['relays'] = array_map(static fn ($id, array $relay): array => ['id' => (string) $id] + $relay, array_keys($relays), $relays);

        // A new board gets the default of the form.
        if ($item->id) {
            $item->params['purpose'] = Purpose::of($item);
        }

        return $item;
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
