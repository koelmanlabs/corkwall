<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Board;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardModel;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected object $board;

    protected array $notes = [];

    protected $form;

    protected bool $canCreate = false;

    protected bool $canModerate = false;

    protected bool $isFull = false;

    protected string $action = '';

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        /** @var BoardModel $model */
        $model = $this->getModel();
        $user  = $this->getCurrentUser();

        $this->board       = $model->getBoard($app->getInput()->getInt('id'));
        $this->notes       = $model->getNotes($this->board);
        $this->canModerate = Permissions::moderate($user, $this->board);
        $this->canCreate   = Permissions::create($user, $this->board);
        $this->isFull      = $this->canCreate && $model->isFull($this->board);
        $this->form        = $this->canCreate && !$this->isFull ? $model->getForm() : null;
        $this->action      = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id);

        $app->setUserState('com_corkwall.note.data', null);

        $document = $this->getDocument();
        $menu     = $app->getMenu()->getActive();
        $isMenu   = $menu && $menu->component === 'com_corkwall' && (int) ($menu->query['id'] ?? 0) === (int) $this->board->id;
        $this->setDocumentTitle($isMenu ? $menu->getParams()->get('page_title', $menu->title) : $this->board->title);

        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.board')->useScript('com_corkwall.board');
        $document->addScriptOptions('com_corkwall', ['move' => Uri::base(true) . '/index.php?option=com_corkwall&task=note.move&format=json']);

        parent::display($tpl);
    }
}
