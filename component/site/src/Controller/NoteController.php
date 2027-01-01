<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Favourites;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Responses;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Calendar;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardModel;

\defined('_JEXEC') or die;

class NoteController extends BaseController
{
    public function add(): void
    {
        $this->checkToken();

        $model = $this->board();
        $board = $model->getBoard(Request::int($this->input->post, 'board_id'));

        if (!Permissions::create($this->app->getIdentity(), $board)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $data = $this->getData();
        $full = $model->getFullMessage($board);

        if ($full) {
            $this->back($board, $full, 'warning', $data);

            return;
        }

        $valid = $this->validate($model, $board, $data);

        if ($valid === null) {
            $this->back($board, '', 'warning', $data);

            return;
        }

        try {
            $visible = $model->addNote($board, $valid, $this->getUpload());
        } catch (\UnexpectedValueException $e) {
            $this->app->enqueueMessage($e->getMessage(), 'warning');
            $this->back($board, '', 'warning', $data);

            return;
        }

        $this->back($board, $visible ? 'COM_CORKWALL_NOTE_ADDED' : 'COM_CORKWALL_NOTE_WAITS');
    }

    /** The author changes a note. */
    public function save(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::edit($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $model = $this->board();
        $data  = $this->getData();
        $valid = $this->validate($model, $board, $data, $note);
        $id    = (int) $note->id;

        if ($valid === null) {
            $this->back($board, '', 'warning', ['edit' => $id] + $data, ['edit' => $id]);

            return;
        }

        try {
            $waits = $model->editNote($board, $note, $valid, $this->getUpload());
        } catch (\UnexpectedValueException $e) {
            $this->app->enqueueMessage($e->getMessage(), 'warning');
            $this->back($board, '', 'warning', ['edit' => $id] + $data, ['edit' => $id]);

            return;
        }

        $this->back($board, $waits ? 'COM_CORKWALL_NOTE_WAITS' : 'COM_CORKWALL_NOTE_SAVED', 'message', [], ['noteid' => $id]);
    }

    /** The author found what the note asks for, or takes that back. */
    public function fulfil(): void
    {
        $this->setFulfilled(1);
    }

    public function reopen(): void
    {
        $this->setFulfilled(0);
    }

    private function setFulfilled(int $value): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::fulfil($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $note->fulfilled = $value;
        $note->store();
        $this->back($board, $value ? 'COM_CORKWALL_NOTE_FULFILLED' : 'COM_CORKWALL_NOTE_REOPENED');
    }

    public function feature(): void
    {
        $this->setFeatured(1);
    }

    public function unfeature(): void
    {
        $this->setFeatured(0);
    }

    /** A moderator makes a note stand out, or takes that back. */
    private function setFeatured(int $value): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::feature($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $note->featured = $value;
        $note->store();
        $this->back($board, $value ? 'COM_CORKWALL_NOTE_FEATURED' : 'COM_CORKWALL_NOTE_UNFEATURED');
    }

    public function favourite(): void
    {
        $this->setFavourite(true);
    }

    public function unfavourite(): void
    {
        $this->setFavourite(false);
    }

    /** A member keeps a note, or no longer. The script of the board asks for JSON, so the page stays where it is. */
    private function setFavourite(bool $value): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;
        $user           = $this->app->getIdentity();

        if (!Permissions::favourite($user, $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!$this->board()->isVisible($board, $note)) {
            $this->back($board, 'COM_CORKWALL_NOTE_GONE', 'info');

            return;
        }

        $favourites = new Favourites(Factory::getContainer()->get(DatabaseInterface::class));
        $value ? $favourites->add((int) $note->id, (int) $user->id) : $favourites->remove((int) $note->id, (int) $user->id);

        if ($this->input->getCmd('format') === 'json') {
            $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $this->app->sendHeaders();
            echo new JsonResponse(['favourite' => $value]);
            $this->app->close();
        }

        $this->back($board, $value ? 'COM_CORKWALL_NOTE_FAVOURITE' : 'COM_CORKWALL_NOTE_UNFAVOURITE');
    }

    public function delete(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::delete($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $isCurrent = !$note->publish_down || $note->publish_down > Factory::getDate()->toSql();
        $note->delete();
        $this->notices()->deleted($note);

        if ($isCurrent) {
            $this->notices()->removed([[$board, $note]]);
        }

        $this->back($board, 'COM_CORKWALL_NOTE_DELETED');
    }

    public function approve(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::moderate($this->app->getIdentity(), $board)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $version = Request::string($this->input->post, 'version');
        $id      = (int) $note->id;
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $result  = NoteTable::withLockedRows($db, [$id], function (array $notes) use ($id, $board, $note, $version): string {
            $current = $notes[$id] ?? null;

            if (!$current || (int) $current->board_id !== (int) $board->id || !\in_array((int) $current->state, [0, 1], true)) {
                return 'COM_CORKWALL_NOTE_GONE';
            }

            if ((int) $current->state !== 0) {
                return '';
            }

            if ($version !== NoteTable::getVersion($current)) {
                return 'COM_CORKWALL_NOTE_CHANGED';
            }

            if (!$note->load($id)) {
                return 'COM_CORKWALL_NOTE_GONE';
            }

            $note->approve($board);

            return 'COM_CORKWALL_NOTE_APPROVED';
        });

        if ($result === 'COM_CORKWALL_NOTE_APPROVED') {
            $this->notices()->approved($board, $note);
        } elseif ($result !== '') {
            $this->back($board, $result, 'warning');

            return;
        }

        $this->back($board, 'COM_CORKWALL_NOTE_APPROVED');
    }

    /** Gives a note that is about to disappear the full lifetime again. */
    public function renew(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::renew($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $note->publish_down = $board->getExpiry();
        $note->store();
        $this->back($board, 'COM_CORKWALL_NOTE_RENEWED');
    }

    /** A member tells the moderators about a note. */
    public function report(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;
        $user           = $this->app->getIdentity();

        if (!Permissions::report($user, $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        // The note can have expired while the page was open.
        if (!$this->board()->isVisible($board, $note)) {
            $this->back($board, 'COM_CORKWALL_NOTE_GONE', 'info');

            return;
        }

        $added = $this->reports()->add((int) $note->id, (int) $user->id, Request::string($this->input->post, 'reason'));

        if ($added === null) {
            $this->back($board, 'COM_CORKWALL_ERROR_REPORT_LIMIT', 'warning');

            return;
        }

        if ($added) {
            $name = Reports::nameField() === 'u.username' ? $user->username : $user->name;
            $this->notices()->reported($board, $note, $name);
        }

        $this->back($board, 'COM_CORKWALL_NOTE_REPORTED');
    }

    /** A member is interested, and mails the contact person or the author. */
    public function respond(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;
        $user           = $this->app->getIdentity();

        if (!Permissions::respond($user, $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        if (!$this->board()->isVisible($board, $note)) {
            $this->back($board, 'COM_CORKWALL_NOTE_GONE', 'info');

            return;
        }

        $message = $this->input->post->get('message', '', 'raw');
        $message = \is_string($message) ? Responses::clean($message) : '';

        if ($message === '') {
            $this->back($board, 'COM_CORKWALL_ERROR_RESPONSE_EMPTY', 'warning');

            return;
        }

        $receiver  = Responses::receiver($board, $note);
        $responses = new Responses(Factory::getContainer()->get(DatabaseInterface::class));
        $added     = $receiver ? $responses->add((int) $note->id, (int) $user->id) : false;

        if ($added === null) {
            $this->back($board, 'COM_CORKWALL_ERROR_RESPONSE_LIMIT', 'warning');
        } elseif (!$receiver || ($added && !$responses->send($board, $note, $user, $receiver, $message))) {
            $this->back($board, 'COM_CORKWALL_ERROR_RESPONSE_SEND', 'warning');
        } else {
            $this->back($board, $added ? 'COM_CORKWALL_RESPONSE_SENT' : 'COM_CORKWALL_RESPONDED');
        }
    }

    /** A member asks the author or the contact person to see the private details of a note. */
    public function ask(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;
        $user           = $this->app->getIdentity();
        $visible        = $this->board()->getVisibleNote($board, (int) $note->id);

        if (!$visible) {
            $this->back($board, 'COM_CORKWALL_NOTE_GONE', 'info');

            return;
        }

        // The answer can have come while the page was open. The page shows what it is.
        if ($visible->hasPrivate && ($visible->privateState !== null || $visible->isPrivateReview)) {
            $this->back($board);

            return;
        }

        if (!$visible->canAskPrivate) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $message = $this->input->post->get('message', '', 'raw');
        $message = \is_string($message) ? PrivateInfo::clean($message, PrivateInfo::MAX_MESSAGE) : '';
        $added   = $this->privateInfo()->ask((int) $note->id, (int) $user->id, $message);

        if ($added === null) {
            $this->back($board, 'COM_CORKWALL_ERROR_PRIVATE_LIMIT', 'warning');

            return;
        }

        if ($added) {
            $this->notices()->accessAsked($board, $note, $user, $message);
        }

        $this->back($board, 'COM_CORKWALL_PRIVATE_ASKED');
    }

    /** A member enters the password of the private details. */
    public function unlock(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;
        $visible        = $this->board()->getVisibleNote($board, (int) $note->id);

        if (!$visible) {
            $this->back($board, 'COM_CORKWALL_NOTE_GONE', 'info');

            return;
        }

        if ($visible->canReadPrivate) {
            $this->back($board);

            return;
        }

        if (!$visible->canUnlockPrivate) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $password = $this->input->post->get('password', '', 'raw');
        $opened   = $this->privateInfo()->unlock((int) $note->id, (int) $this->app->getIdentity()->id, \is_string($password) ? $password : '');

        match ($opened) {
            true  => $this->back($board),
            false => $this->back($board, 'COM_CORKWALL_ERROR_PRIVATE_PASSWORD', 'warning'),
            null  => $this->back($board, 'COM_CORKWALL_ERROR_PRIVATE_TRIES', 'warning'),
        };
    }

    public function grant(): void
    {
        $this->decide(PrivateInfo::GRANTED);
    }

    /** Refuses a request, or takes access back. */
    public function refuse(): void
    {
        $this->decide(PrivateInfo::REFUSED);
    }

    private function decide(int $state): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::decidePrivate($this->app->getIdentity(), $board, $note)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $userId = Request::int($this->input->post, 'user');
        $before = $this->privateInfo()->decide((int) $note->id, $userId, $state);

        // Only the first answer, so nobody receives a mail each time that somebody changes their mind.
        if ($before === PrivateInfo::ASKED && $state === PrivateInfo::GRANTED) {
            $this->notices()->accessGranted($board, $note, $userId);
        }

        $message = $state === PrivateInfo::GRANTED ? 'COM_CORKWALL_PRIVATE_GRANTED' : 'COM_CORKWALL_PRIVATE_REFUSED';
        $before === null ? $this->back($board) : $this->back($board, $message);
    }

    /** A moderator decides that a reported note stays. */
    public function handle(): void
    {
        $this->checkToken();
        $found = $this->boardAndNoteOrBack();

        if (!$found) {
            return;
        }

        [$board, $note] = $found;

        if (!Permissions::moderate($this->app->getIdentity(), $board)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->reports()->handle((int) $note->id);
        $this->notices()->handled($note);
        $this->back($board, 'COM_CORKWALL_REPORT_HANDLED');
    }

    /** Visitors save an activity in their own calendar. */
    public function calendar(): void
    {
        $model = $this->board();
        $note  = $model->getNote(Request::int($this->input->get, 'id'));
        $board = $model->getBoard((int) $note->board_id);

        if (!$note->event_date || !Extras::hasDays($board) || !$model->isVisible($board, $note)) {
            throw new \RuntimeException(Text::_(Labels::key($board, 'COM_CORKWALL_ERROR_NOTE_NOT_FOUND')), 404);
        }

        $url = Route::_(Labels::pageLink($note), false, Route::TLS_IGNORE, true);

        $this->app->setHeader('Content-Type', 'text/calendar; charset=utf-8', true);
        $this->app->setHeader('Content-Disposition', 'attachment; filename="corkwall-' . (int) $note->id . '.ics"', true);
        $this->app->setHeader('X-Robots-Tag', 'noindex', true);
        $this->app->setHeader('Cache-Control', 'private, no-store', true);
        $this->app->sendHeaders();
        echo Calendar::make($note, $url, $this->app->get('offset', 'UTC'));
        $this->app->close();
    }

    /** Called by the script of the board after a note was moved. */
    public function move(): void
    {
        try {
            if (!Session::checkToken()) {
                throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
            }

            [$board, $note] = $this->boardAndNote();

            if (!Permissions::move($this->app->getIdentity(), $board, $note)) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }

            $note->pos_x = Request::int($this->input->post, 'x');
            $note->pos_y = Request::int($this->input->post, 'y');
            $note->check();
            $note->store();

            $response = new JsonResponse(['x' => $note->pos_x, 'y' => $note->pos_y]);
        } catch (\RuntimeException $e) {
            // A database error has no HTTP code, and its text is not for visitors.
            $known = \in_array($e->getCode(), [403, 404], true);
            $this->app->setHeader('status', $known ? $e->getCode() : 500, true);
            $response = new JsonResponse(null, $known ? $e->getMessage() : Text::_('COM_CORKWALL_ERROR_MOVE'), true);
        }

        $this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
        $this->app->sendHeaders();
        echo $response;
        $this->app->close();
    }

    /** Each field has one value. A changed form can send lists. */
    private function getData(): array
    {
        $data = array_filter($this->input->post->get('jform', [], 'array'), 'is_scalar');
        unset($data['edit']);

        return $data;
    }

    /** The checked data, or null after a message about what is wrong. */
    private function validate(BoardModel $model, object $board, array $data, ?NoteTable $note = null): ?array
    {
        $valid = $model->validate($model->getNoteForm($board, false, $note), $data);

        if ($valid !== false) {
            return $valid;
        }

        foreach ($model->getErrors() as $error) {
            $this->app->enqueueMessage($error instanceof \Exception ? $error->getMessage() : $error, 'warning');
        }

        return null;
    }

    /** Joomla 5 silently leaves out a suspicious file, unless it is asked for the raw data. Photos checks the file. */
    private function getUpload(): ?array
    {
        $files = $this->input->files->get('jform', [], 'raw');

        return $files['photo'] ?? null;
    }

    private function reports(): Reports
    {
        return new Reports(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function privateInfo(): PrivateInfo
    {
        return new PrivateInfo(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function notices(): Notices
    {
        return new Notices(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function board(): BoardModel
    {
        return $this->getModel('Board', 'Site', ['ignore_request' => true]);
    }

    /** The note says which board it is on, not the browser. */
    private function boardAndNote(): array
    {
        $model = $this->board();
        $note  = $model->getNote(Request::int($this->input->post, 'id'));

        return [$model->getBoard((int) $note->board_id), $note];
    }

    /** On a busy board, somebody else can be first. Then the user stays on the board, with a message, and the result is null. */
    private function boardAndNoteOrBack(): ?array
    {
        try {
            return $this->boardAndNote();
        } catch (\RuntimeException $e) {
            $boardId = Request::int($this->input->post, 'board_id');

            if ($e->getCode() !== 404 || $boardId < 1) {
                throw $e;
            }

            $this->back($this->board()->getBoard($boardId), 'COM_CORKWALL_NOTE_GONE', 'info');

            return null;
        }
    }

    private function back(object $board, string $message = '', string $type = 'message', array $data = [], array $extra = []): void
    {
        unset($data['captcha'], $data['private_password']);
        $this->app->setUserState('com_corkwall.note.data', $data);
        $text = $message ? Text::_(Labels::key($board, $message)) : null;

        // From the page of a note, the visitor goes back there, unless the note is gone.
        if (Request::int($this->input->post, 'single') === 1 && !\in_array($message, ['COM_CORKWALL_NOTE_DELETED', 'COM_CORKWALL_NOTE_GONE'], true)) {
            $itemId = Request::int($this->input, 'Itemid');
            $note   = (object) ['id' => Request::int($this->input->post, 'id'), 'board_id' => $board->id];
            $this->setRedirect(Route::_(Labels::pageLink($note) . ($itemId ? '&Itemid=' . $itemId : ''), false), $text, $type);

            return;
        }

        $query = array_filter($extra + [
            'Itemid' => Request::int($this->input, 'Itemid'),
            'start'  => max(0, Request::int($this->input->post, 'start')),
            'search' => Request::string($this->input->post, 'search'),
            'topic'  => Request::string($this->input->post, 'topic'),
            'region' => Request::string($this->input->post, 'region'),
            'when'   => Request::string($this->input->post, 'when'),
            'place'  => Request::string($this->input->post, 'place'),
            'mine'   => Request::int($this->input->post, 'mine'),
            'favourites' => Request::int($this->input->post, 'favourites'),
        ]);
        $url = 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id . ($query ? '&' . http_build_query($query) : '');
        $hash  = isset($extra['noteid']) ? '#note-' . $extra['noteid'] : '';
        $this->setRedirect(Route::_($url, false) . $hash, $text, $type);
    }
}
