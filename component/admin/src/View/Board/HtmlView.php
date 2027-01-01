<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\View\Board;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected $form;

    protected $item;

    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->item = $model->getItem();
        $this->form = $model->getForm();

        $this->form->addControlField('task');

        $input = Factory::getApplication()->getInput();

        if ($return = $input->get('return', '', 'base64')) {
            $this->form->addControlField('return', $return);
        }

        $input->set('hidemainmenu', true);

        $toolbar = $this->getDocument()->getToolbar();
        ToolbarHelper::title(Text::_($this->item->id ? 'COM_CORKWALL_BOARD_EDIT' : 'COM_CORKWALL_BOARD_NEW'), 'thumbtack');
        $toolbar->apply('board.apply');
        $toolbar->save('board.save');
        $toolbar->cancel('board.cancel', $this->item->id ? 'JTOOLBAR_CLOSE' : 'JTOOLBAR_CANCEL');

        parent::display($tpl);
    }
}
