<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\View\Boards;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    public $filterForm;

    public $activeFilters = [];

    protected $items = [];

    protected $pagination;

    protected $state;

    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $model->setUseExceptions(true);

        $this->items         = $model->getItems();
        $this->pagination    = $model->getPagination();
        $this->state         = $model->getState();
        $this->filterForm    = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        $this->filterForm->addControlField('task')->addControlField('boxchecked', '0');

        $this->addToolbar();

        parent::display($tpl);
    }

    private function addToolbar(): void
    {
        $canDo   = ContentHelper::getActions('com_corkwall');
        $toolbar = $this->getDocument()->getToolbar();

        ToolbarHelper::title(Text::_('COM_CORKWALL_MENU_BOARDS'), 'thumbtack');

        if ($canDo->get('core.create')) {
            $toolbar->addNew('board.add');
        }

        if ($canDo->get('core.edit.state')) {
            $toolbar->publish('boards.publish')->listCheck(true);
            $toolbar->unpublish('boards.unpublish')->listCheck(true);
            $toolbar->trash('boards.trash')->listCheck(true);
        }

        if ($this->state->get('filter.state') == -2 && $canDo->get('core.delete')) {
            $toolbar->delete('boards.delete', 'JTOOLBAR_DELETE_FROM_TRASH')->message('COM_CORKWALL_BOARDS_CONFIRM_DELETE')->listCheck(true);
        }

        if ($canDo->get('core.admin') || $canDo->get('core.options')) {
            $toolbar->preferences('com_corkwall');
        }
    }
}
