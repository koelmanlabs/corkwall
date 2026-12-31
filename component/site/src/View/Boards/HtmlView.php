<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Boards;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardsModel;

\defined('_JEXEC') or die;

/** A list of the boards that the visitor may see, so one menu item is enough for all of them. */
class HtmlView extends BaseHtmlView
{
    protected array $boards = [];

    /** How many notes are on each board. */
    protected array $numbers = [];

    /** How many favourites the user has on each board. */
    protected array $favourites = [];

    protected string $heading = '';

    public function display($tpl = null): void
    {
        /** @var BoardsModel $model */
        $model         = $this->getModel();
        $this->boards  = $model->getBoards();
        $this->numbers = $model->countNotes($this->boards);
        $this->favourites = $model->countFavourites($this->boards);

        $menu   = Factory::getApplication()->getMenu()->getActive();
        $isMenu = $menu && $menu->component === 'com_corkwall' && ($menu->query['view'] ?? '') === 'boards';
        $title  = $isMenu ? $menu->title : Text::_('COM_CORKWALL_BOARDS');

        $this->heading = $isMenu ? ($menu->getParams()->get('page_heading') ?: $title) : $title;
        $this->setDocumentTitle($isMenu ? ($menu->getParams()->get('page_title') ?: $title) : $title);

        $assets = $this->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.messages');

        Brand::useStyle();

        parent::display($tpl);
    }
}
