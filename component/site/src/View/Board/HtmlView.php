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
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Jem;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Tiles;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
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

    /** The note that the user is changing, or null. */
    protected ?NoteTable $edited = null;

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

    /** If this is the page of one note, see View/Note. */
    protected bool $isSingle = false;

    /** On the page of one note: its private details and who asked for them, see BoardModel::getPrivate(). */
    protected array $private = ['text' => '', 'people' => []];

    /** If the user can receive mail about new notes. */
    protected bool $canFollow = false;

    /** How the user follows this board, see Follows::get(), or null. */
    protected ?object $follow = null;

    /** What the visitor filters by: search, topic, region, when, place, mine and favourites. An empty string is no filter. */
    protected array $filters = [];

    /** If the user has favourites on this board. */
    protected bool $hasFavourites = false;

    /** The address of the feed, or nothing. */
    protected string $feedUrl = '';

    /** Activities of the user that are over, see BoardModel::getPast(). */
    protected array $past = [];

    /** The activity that a new note starts with, or null. */
    protected ?NoteTable $repeated = null;

    /** The places on the map, see BoardTable::getPlaces(). */
    protected array $places = [];

    /** Which map to show, see BoardTable::getMapType(). */
    protected string $mapType = '';

    /** How many notes are at each place. */
    protected array $numbers = [];

    /** What map.js puts on OpenStreetMap. */
    protected array $pins = [];

    /** The next events of JEM, see Jem::getEvents(). */
    protected array $jemEvents = [];

    protected const MAX_JEM = 6;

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
        $this->places  = $this->board->getPlaces();
        $this->mapType = $this->board->getMapType();
        $this->filters = [
            'search' => mb_substr(Request::string($input->get, 'search'), 0, 100),
            'topic'  => Request::string($input->get, 'topic'),
            'region' => $this->board->getRegions() ? Request::string($input->get, 'region') : '',
            'place'  => isset($this->places[Request::string($input->get, 'place')]) ? Request::string($input->get, 'place') : '',
            'when'   => $this->board->events && \in_array($when, self::PERIODS, true) ? $when : '',
            'mine'   => $user->id && Request::int($input->get, 'mine') === 1 ? '1' : '',
            'favourites' => $user->id && Request::int($input->get, 'favourites') === 1 ? '1' : '',
        ];
        $active = array_filter($this->filters, 'strlen');

        $total = $model->countNotes($this->board, $this->filters);
        $limit = (int) $this->board->per_page;
        // Deleted notes can make the last page disappear.
        // Joomla only says start in search engine friendly addresses, and limitstart in others.
        $name  = $input->get->exists('start') ? 'start' : 'limitstart';
        $start = max(0, Request::int($input->get, $name, $this->findTarget($model, Request::int($input->get, 'noteid'))));
        $start = min($start, max(0, $total - 1));
        $start -= $start % $limit;

        $this->pagination = new Pagination($total, $start, $limit);

        foreach ($active as $name => $value) {
            $this->pagination->setAdditionalUrlParam($name, $value);
        }

        $this->numbers     = $this->places ? $model->countPlaces($this->board, $this->filters) : [];
        $this->notes       = $model->getNotes($this->board, $start, $this->filters);
        // Events of JEM do not have the topics, regions and places of the board.
        $this->jemEvents   = $start || array_diff_key($active, ['search' => '', 'when' => '']) ? [] : Jem::getEvents($this->board, self::MAX_JEM, $this->filters['search'], $this->filters['when']);
        $this->messageButton = new MessageButton($user, $this->board);
        $this->inColumns   = (bool) $active || ($this->board->events && $total > $limit);
        $this->canModerate = Permissions::moderate($user, $this->board);
        $this->canCreate   = Permissions::create($user, $this->board);
        $this->canFollow   = Permissions::follow($user, $this->board);
        $this->follow      = $this->canFollow ? (new Follows(Factory::getContainer()->get(DatabaseInterface::class)))->get((int) $this->board->id, (int) $user->id) : null;
        $this->hasFavourites = $user->id && $model->countNotes($this->board, ['favourites' => '1']) > 0;
        $this->fullMessage = $this->canCreate ? $model->getFullMessage($this->board) : '';
        $this->edited      = $this->findOwn($model, Request::int($input->get, 'edit'), Permissions::edit(...));
        $this->repeated    = $this->edited || !$this->canCreate || $this->fullMessage ? null : $this->findOwn($model, Request::int($input->get, 'repeat'), Permissions::repeat(...));
        $this->form        = $this->edited || ($this->canCreate && !$this->fullMessage) ? $model->getNoteForm($this->board, true, $this->edited, $this->repeated) : null;
        $this->past        = $this->form && !$this->edited ? $model->getPast($this->board) : [];
        $this->action      = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id);

        $app->setUserState('com_corkwall.note.data', null);

        $document = $this->getDocument();
        $menu     = $app->getMenu()->getActive();
        $isMenu   = $menu && $menu->component === 'com_corkwall' && (int) ($menu->query['id'] ?? 0) === (int) $this->board->id;
        $this->setDocumentTitle($isMenu ? $menu->getParams()->get('page_title', $menu->title) : $this->board->title);

        if ($menu && $menu->component === 'com_corkwall' && ($menu->query['view'] ?? '') === 'boards') {
            $app->getPathway()->addItem($this->board->title);
        }

        if (Permissions::feed($this->board)) {
            $this->feedUrl = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id . '&format=feed&type=rss', false);
            $document->addHeadLink(htmlspecialchars($this->feedUrl, ENT_QUOTES, 'UTF-8'), 'alternate', 'rel', ['type' => 'application/rss+xml', 'title' => htmlspecialchars($this->board->title, ENT_QUOTES, 'UTF-8')]);
        }

        if ($this->mapType === 'osm') {
            Tiles::useAssets();
            $this->pins = $this->getPins($model);
        }

        $isWall = $this->board->isWall();
        $assets = $document->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle($isWall ? 'com_corkwall.shapes' : 'com_corkwall.messages')->useScript('com_corkwall.board');
        $document->addScriptOptions('com_corkwall', ['move' => Uri::base(true) . '/index.php?option=com_corkwall&task=note.move&format=json']);

        Brand::useStyle();

        parent::display($tpl);
    }

    /** The board with only the notes at one place, and the other filters as they are. Nothing if the place is not on the map. */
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

    /** Where the place of a note is on the map, or nothing. */
    protected function getMapUrl(object $note): string
    {
        $url = $this->getPlaceUrl($note->place);

        return $url === '' && $this->board->cleanMarker($note->marker) !== '' ? $this->getNoteUrl((int) $note->id) . '#corkwall-map' : $url;
    }

    protected function getRepeatUrl(int $id): string
    {
        return Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id . '&repeat=' . $id, false) . '#corkwall-form';
    }

    /** Logging in brings the visitor back to this page, with the form open, see board.js. */
    protected function getLoginUrl(): string
    {
        return Route::_('index.php?option=com_users&view=login&return=' . urlencode(base64_encode(Uri::getInstance()->toString() . '#corkwall-form')), false);
    }

    protected function getNoteUrl(int $id): string
    {
        return Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id . '&noteid=' . $id, false);
    }

    /** The places of the administrator, and the markers of authors. Markers at the same spot are one pin. */
    private function getPins(BoardModel $model): array
    {
        $pins = [];

        foreach ($this->places as $name => $spot) {
            $name   = (string) $name;
            $number = $this->numbers[$name] ?? 0;
            $pins[] = [
                'spot'      => $spot,
                'name'      => $name,
                'number'    => $number,
                'text'      => $this->countText($number),
                'url'       => $number || $name === $this->filters['place'] ? $this->getPlaceUrl($name) : '',
                'isCurrent' => $name === $this->filters['place'],
            ];
        }

        $groups = [];

        foreach ($model->getMarkers($this->board, $this->filters) as $note) {
            $marker = $this->board->cleanMarker($note->marker);

            if ($marker !== '') {
                $groups[$marker][] = ['id' => (int) $note->id, 'text' => Labels::summary($note), 'url' => $this->getNoteUrl((int) $note->id) . '#note-' . (int) $note->id];
            }
        }

        foreach ($groups as $marker => $notes) {
            $pins[] = [
                'spot'      => array_map('floatval', explode(',', $marker)),
                'number'    => \count($notes),
                'text'      => $this->countText(\count($notes)),
                'isRounded' => BoardTable::isRounded($marker),
                'notes'     => $notes,
            ];
        }

        return $pins;
    }

    protected function countText(int $number): string
    {
        return Text::plural(Extras::needsDay($this->board) ? 'COM_CORKWALL_N_ACTIVITIES' : 'COM_CORKWALL_N_NOTES', $number);
    }

    /** The note that the user wants to change or repeat, if that is allowed. */
    private function findOwn(BoardModel $model, int $id, callable $isAllowed): ?NoteTable
    {
        if (!$id) {
            return null;
        }

        try {
            $note = $model->getNote($id);
        } catch (\RuntimeException) {
            $note = null;
        }

        if ($note && (int) $note->board_id === (int) $this->board->id && $isAllowed($this->getCurrentUser(), $this->board, $note)) {
            return $note;
        }

        Factory::getApplication()->enqueueMessage(Text::_(Labels::key($this->board, 'COM_CORKWALL_NOTE_GONE')), 'info');

        return null;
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
            Factory::getApplication()->enqueueMessage(Text::_(Labels::key($this->board, 'COM_CORKWALL_NOTE_GONE')), 'info');

            return 0;
        }

        $this->target = $id;

        return $model->findStart($this->board, $note);
    }
}
