<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Board;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Site\Helper\MessageButton;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardModel;

\defined('_JEXEC') or die;

class HtmlView extends BaseHtmlView
{
    protected object $board;

    protected array $notes = [];

    protected $form;

    protected bool $canCreate = false;

    protected bool $canModerate = false;

    /** Reported notes, for moderators. */
    protected array $reportedNotes = [];

    /** Why the user cannot add another note now, or nothing. */
    protected string $fullMessage = '';

    protected string $action = '';

    protected Pagination $pagination;

    /** The note that the actions are for, see default_actions.php. */
    protected ?object $note = null;

    protected MessageButton $messageButton;

    /** The note that a link points to, or 0. */
    protected int $target = 0;

    protected string $search = '';

    protected string $topic = '';

    /** A cork board shows search results in columns, because their places do not fit together. */
    protected bool $inColumns = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        /** @var BoardModel $model */
        $model = $this->getModel();
        $user  = $this->getCurrentUser();

        $this->board       = $model->getBoard(Request::int($app->getInput(), 'id'));
        $input        = $app->getInput();
        $this->search = mb_substr(Request::string($input->get, 'search'), 0, 100);
        $this->topic  = Request::string($input->get, 'topic');

        $total = $model->countNotes($this->board, $this->search, $this->topic);
        $limit = (int) $this->board->per_page;
        // Deleted notes can make the last page disappear.
        $start = max(0, Request::int($input->get, 'start', $this->findTarget($model, Request::int($input->get, 'noteid'))));
        $start = min($start, max(0, $total - 1));
        $start -= $start % $limit;

        $this->pagination = new Pagination($total, $start, $limit);

        foreach (array_filter(['search' => $this->search, 'topic' => $this->topic], 'strlen') as $name => $value) {
            $this->pagination->setAdditionalUrlParam($name, $value);
        }

        $this->notes       = $model->getNotes($this->board, $start, $this->search, $this->topic);
        $this->messageButton = new MessageButton($user, $this->board);
        $this->inColumns   = $this->search !== '' || $this->topic !== '';
        $this->canModerate = Permissions::moderate($user, $this->board);
        $this->reportedNotes = $model->getReportedNotes($this->board);
        $this->canCreate   = Permissions::create($user, $this->board);
        $this->fullMessage = $this->canCreate ? $model->getFullMessage($this->board) : '';
        $this->form        = $this->canCreate && !$this->fullMessage ? $model->getNoteForm($this->board) : null;
        $this->action      = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id);

        $app->setUserState('com_corkwall.note.data', null);

        $document = $this->getDocument();
        $menu     = $app->getMenu()->getActive();
        $isMenu   = $menu && $menu->component === 'com_corkwall' && (int) ($menu->query['id'] ?? 0) === (int) $this->board->id;
        $this->setDocumentTitle($isMenu ? $menu->getParams()->get('page_title', $menu->title) : $this->board->title);

        $isCork = $this->board->layout === 'cork';
        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle($isCork ? 'com_corkwall.cork' : 'com_corkwall.messages')->useScript('com_corkwall.board');
        $document->addScriptOptions('com_corkwall', ['move' => Uri::base(true) . '/index.php?option=com_corkwall&task=note.move&format=json']);

        parent::display($tpl);
    }

    /** A link in a message can point to one note. Returns where its page starts. */
    private function findTarget(BoardModel $model, int $id): int
    {
        // Searching starts a new list.
        if (!$id || $this->search !== '' || $this->topic !== '') {
            return 0;
        }

        try {
            $note = $model->getNote($id);
        } catch (\RuntimeException) {
            $note = null;
        }

        if (!$note || (int) $note->board_id !== (int) $this->board->id || !$model->isVisible($this->board, $note)) {
            Factory::getApplication()->enqueueMessage(Text::_('COM_CORKWALL_NOTE_GONE'), 'info');

            return 0;
        }

        $this->target = $id;

        return $model->findStart($this->board, $note);
    }
}
