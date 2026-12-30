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

    /** Why the user cannot add another note now, or nothing. */
    protected string $fullMessage = '';

    protected string $action = '';

    protected Pagination $pagination;

    /** The note that the actions are for, see default_actions.php. */
    protected ?object $note = null;

    protected MessageButton $messageButton;

    /** The note that a link points to, or 0. */
    protected int $target = 0;

    /** What the visitor filters by: search, topic, region, when and place. An empty string is no filter. */
    protected array $filters = [];

    /** The places on the map, see BoardTable::getPlaces(). */
    protected array $places = [];

    /** How many activities are at each place. */
    protected array $numbers = [];

    /** Periods to filter activities by, in days. */
    protected const PERIODS = ['7', '30'];

    /**
     * A cork board shows search results in columns, because their places do not fit together.
     * That is also so for more than one page of activities: the pages change when a day is over.
     */
    protected bool $inColumns = false;

    public function display($tpl = null): void
    {
        $app = Factory::getApplication();

        /** @var BoardModel $model */
        $model = $this->getModel();
        $user  = $this->getCurrentUser();

        $this->board       = $model->getBoard(Request::int($app->getInput(), 'id'));
        $input        = $app->getInput();
        $when         = Request::string($input->get, 'when');
        $this->places = $this->board->getPlaces();
        $this->filters = [
            'search' => mb_substr(Request::string($input->get, 'search'), 0, 100),
            'topic'  => Request::string($input->get, 'topic'),
            'region' => $this->board->getRegions() ? Request::string($input->get, 'region') : '',
            'place'  => isset($this->places[Request::string($input->get, 'place')]) ? Request::string($input->get, 'place') : '',
            'when'   => $this->board->events && \in_array($when, self::PERIODS, true) ? $when : '',
        ];
        $active = array_filter($this->filters, 'strlen');

        $total = $model->countNotes($this->board, $this->filters);
        $limit = (int) $this->board->per_page;
        // Deleted notes can make the last page disappear.
        $start = max(0, Request::int($input->get, 'start', $this->findTarget($model, Request::int($input->get, 'noteid'))));
        $start = min($start, max(0, $total - 1));
        $start -= $start % $limit;

        $this->pagination = new Pagination($total, $start, $limit);

        foreach ($active as $name => $value) {
            $this->pagination->setAdditionalUrlParam($name, $value);
        }

        $this->numbers     = $this->places ? $model->countPlaces($this->board, $this->filters) : [];
        $this->notes       = $model->getNotes($this->board, $start, $this->filters);
        $this->messageButton = new MessageButton($user, $this->board);
        $this->inColumns   = (bool) $active || ($this->board->events && $total > $limit);
        $this->canModerate = Permissions::moderate($user, $this->board);
        $this->canCreate   = Permissions::create($user, $this->board);
        $this->fullMessage = $this->canCreate ? $model->getFullMessage($this->board) : '';
        $this->form        = $this->canCreate && !$this->fullMessage ? $model->getNoteForm($this->board) : null;
        $this->action      = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id);

        $app->setUserState('com_corkwall.note.data', null);

        $document = $this->getDocument();
        $menu     = $app->getMenu()->getActive();
        $isMenu   = $menu && $menu->component === 'com_corkwall' && (int) ($menu->query['id'] ?? 0) === (int) $this->board->id;
        $this->setDocumentTitle($isMenu ? $menu->getParams()->get('page_title', $menu->title) : $this->board->title);

        $isWall = $this->board->isWall();
        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle($isWall ? 'com_corkwall.shapes' : 'com_corkwall.messages')->useScript('com_corkwall.board');
        $document->addScriptOptions('com_corkwall', ['move' => Uri::base(true) . '/index.php?option=com_corkwall&task=note.move&format=json']);

        parent::display($tpl);
    }

    /** The board with only the activities at one place, and the other filters as they are. Nothing if the place is not on the map. */
    protected function getPlaceUrl(string $place): string
    {
        if (!isset($this->places[$place])) {
            return '';
        }

        // Choosing the same place again shows all places.
        $filters = array_filter(['place' => $place === $this->filters['place'] ? '' : $place] + $this->filters, 'strlen');
        $url     = 'index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id . ($filters ? '&' . http_build_query($filters) : '');

        return Route::_($url, false) . '#corkwall-map';
    }

    /** A link in a message can point to one note. Returns where its page starts. */
    private function findTarget(BoardModel $model, int $id): int
    {
        // Searching starts a new list.
        if (!$id || array_filter($this->filters, 'strlen')) {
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
