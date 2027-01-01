<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Field\MarkerField;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Favourites;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Responses;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Search;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Placement;
use KoelmanLabs\Component\Corkwall\Site\Helper\Profiles;
use KoelmanLabs\Component\Corkwall\Site\Helper\Style;

\defined('_JEXEC') or die;

class BoardModel extends FormModel
{
    private const REPEAT_SECONDS = 60;

    private const MAX_MARKERS = 500;

    private const MAX_PAST = 5;

    /** The note that the form changes, or null for a new note. */
    private ?NoteTable $edited = null;

    /** The activity that a new note starts with, or null. */
    private ?NoteTable $repeated = null;

    /** A board that the current user may see, or an exception. */
    public function getBoard(int $id): object
    {
        $table = $this->getMVCFactory()->createTable('Board', 'Administrator');

        if ($id < 1 || !$table->open($id) || (int) $table->state !== 1) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_BOARD_NOT_FOUND'), 404);
        }

        if (!Permissions::view($this->getCurrentUser(), $table)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $table;
    }

    public function getNote(int $id): NoteTable
    {
        $table = $this->getMVCFactory()->createTable('Note', 'Administrator');

        if ($id < 1 || !$table->load($id)) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_NOTE_NOT_FOUND'), 404);
        }

        return $table;
    }

    /**
     * One page of notes, the newest first. Activities are in the order in which they take place.
     *
     * @param array $filters Any of search, topic, region, when, place, mine and favourites, see HtmlView, and note: the ID of one note.
     */
    public function getNotes(object $board, int $start = 0, array $filters = []): array
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $query = $this->visibleNotes($board, $filters)
            ->select('a.*')
            ->select($db->quoteName(Reports::nameField(), 'user_name'))
            ->select('CASE WHEN ' . $db->quoteName('u.block') . ' = 0 THEN 1 ELSE 0 END AS ' . $db->quoteName('user_active'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.created_by'))
            ->order($this->getOrder($board));

        $notes = $db->setQuery($query, $start, (int) $board->per_page)->loadObjectList();

        foreach ($notes as $note) {
            $note->isHidden   = Contact::isHidden($note);
            $note->showAuthor = $note->isHidden ? Permissions::seeHidden($user, $board, $note) : (bool) $board->show_author;
        }

        $profiles = new Profiles(array_column(array_filter($notes, static fn (object $note): bool => $note->showAuthor), 'created_by'));
        $hasPhone = Contact::isOffered($board, Contact::PHONE);
        $hasRelay = Contact::isOffered($board, Contact::RELAY);

        $ids         = array_column($notes, 'id');
        $reports     = new Reports($this->getDatabase());
        $open        = Permissions::moderate($user, $board) ? $reports->getOpen($ids) : [];
        $reported    = (int) $board->reports === 1 ? $reports->getReported($ids, (int) $user->id) : [];

        $favourites = (new Favourites($this->getDatabase()))->find($ids, (int) $user->id);

        $answered = Responses::isOn($board) ? (new Responses($this->getDatabase()))->getAnswered($ids, (int) $user->id) : [];

        $numbers  = Responses::isOn($board) && Extras::hasDetails($board) ? (new Responses($this->getDatabase()))->count($ids) : [];

        $private   = new PrivateInfo($this->getDatabase());
        $passwords = PrivateInfo::isOn($board) ? $private->find($ids) : [];
        $access    = $private->states(array_keys($passwords), (int) $user->id);
        $asked     = $private->countAsked(array_keys($passwords));

        foreach ($notes as $note) {
            $note->version    = NoteTable::getVersion($note);
            $note->responses  = $numbers[(int) $note->id] ?? 0;
            $note->reports    = $open[(int) $note->id] ?? [];
            $note->isReported = \in_array((int) $note->id, $reported, true);
            $note->canReport  = !$note->isReported && Permissions::report($user, $board, $note);
            $note->author    = $note->showAuthor ? ($note->user_name ?: $note->author_name) : ($note->isHidden && $board->show_author ? Text::_('COM_CORKWALL_ANONYMOUS') : '');
            $note->avatar    = '';
            $note->profile   = '';

            if ($note->showAuthor) {
                $profiles->complete($note);
            } else {
                // Also for a template override that shows other fields.
                $note->user_name = $note->author_name = '';
            }

            $relay           = $hasRelay ? Contact::relayOf($board, $note) : null;
            $note->relayName = $relay['name'] ?? '';
            $note->relayUser = $relay['user'] ?? 0;
            $note->isFulfilled = Extras::isFulfilled($board, $note);
            // Only for members, so search engines do not find the number.
            $note->isPhoneSecret = $hasPhone && $note->phone !== '' && !$user->id;
            $note->phone         = $hasPhone && $user->id ? $note->phone : '';
            $note->isAnswered = \in_array((int) $note->id, $answered, true);
            // The query already knows if the account of the author is active.
            $note->canRespond = !$note->isAnswered && Permissions::respond($user, $board, $note)
                && ($note->contact === Contact::RELAY ? (bool) Responses::receiver($board, $note) : (bool) $note->user_active);
            $this->addPrivateFlags($board, $note, $passwords[$note->id] ?? null, $access[$note->id] ?? null, $asked[$note->id] ?? 0);
            $note->canEdit   = Permissions::edit($user, $board, $note);
            $note->canRepeat = Permissions::repeat($user, $board, $note);
            $note->canFulfil = Permissions::fulfil($user, $board, $note);
            $note->canFeature = Permissions::feature($user, $board, $note);
            $note->isFavourite  = \in_array((int) $note->id, $favourites, true);
            $note->canFavourite = Permissions::favourite($user, $board, $note);
            $note->canMove   = Permissions::move($user, $board, $note);
            $note->canRenew  = Permissions::renew($user, $board, $note);
            $note->canDelete = Permissions::delete($user, $board, $note);
        }

        return $notes;
    }

    /**
     * What the current user can do with the private details. The details are not here, so no page or template shows them by accident.
     *
     * @param ?string $hash  The hash of the password, an empty string without one, or null if the note has no private details.
     * @param ?int    $state See PrivateInfo::states().
     */
    private function addPrivateFlags(object $board, object $note, ?string $hash, ?int $state, int $asked): void
    {
        $user                   = $this->getCurrentUser();
        $has                    = $hash !== null;
        $note->hasPrivate       = $has;
        $note->privateState     = $state;
        $note->canDecidePrivate = $has && Permissions::decidePrivate($user, $board, $note);
        $note->canReadPrivate   = $has && Permissions::readPrivate($user, $board, $note, $state);
        // A moderator with a report to handle, who has no access as a member.
        $note->isPrivateReview  = $has && !$note->canReadPrivate && Permissions::reviewPrivate($user, $board, (bool) $note->reports);
        $note->canReadPrivate   = $note->canReadPrivate || $note->isPrivateReview;
        // An author with an active account can always answer. The query already knows that, so this saves loading the user for each note.
        $note->canAskPrivate    = $has && !$note->isPrivateReview && Permissions::askPrivate($user, $board, $note, $state)
            && (!empty($note->user_active) || PrivateInfo::receiver($board, $note));
        $note->canUnlockPrivate = $has && !$note->isPrivateReview && $hash !== '' && Permissions::unlockPrivate($user, $board, $note, $state);
        $note->privateRequests  = $note->canDecidePrivate ? $asked : 0;
    }

    /** The private details of a note from getVisibleNote(), and who asked for them. Each is only there for who may see it. */
    public function getPrivate(object $note): array
    {
        $private = new PrivateInfo($this->getDatabase());

        return [
            'text'   => $note->canReadPrivate ? $private->text((int) $note->id) : '',
            'people' => $note->canDecidePrivate ? $private->people((int) $note->id) : [],
        ];
    }

    /** One note with everything that a page shows of it, or null if the current user cannot see it on the board. */
    public function getVisibleNote(object $board, int $id): ?object
    {
        return $id > 0 ? $this->getNotes($board, 0, ['note' => $id])[0] ?? null : null;
    }

    public function countNotes(object $board, array $filters = []): int
    {
        return (int) $this->getDatabase()->setQuery($this->visibleNotes($board, $filters)->select('COUNT(*)'))->loadResult();
    }

    /** How many of these notes are at each place, as name => number. */
    public function countPlaces(object $board, array $filters = []): array
    {
        $db    = $this->getDatabase();
        $place = $db->quoteName('a.place');
        $query = $this->visibleNotes($board, ['place' => ''] + $filters)
            ->select([$place, 'COUNT(*) AS ' . $db->quoteName('number')])
            ->where($place . " <> ''")
            ->group($place);

        return array_map('intval', $db->setQuery($query)->loadAssocList('place', 'number'));
    }

    /** The notes with a marker of their own, the ones on other pages too. */
    public function getMarkers(object $board, array $filters = []): array
    {
        $db    = $this->getDatabase();
        $query = $this->visibleNotes($board, $filters)
            ->select($db->quoteName(['a.id', 'a.title', 'a.text', 'a.marker']))
            ->where($db->quoteName('a.marker') . " <> ''")
            ->order($this->getOrder($board));

        return $db->setQuery($query, 0, self::MAX_MARKERS)->loadObjectList();
    }

    /** The last activities of the current user that are over, to put on the board again. */
    public function getPast(object $board): array
    {
        $userId = (int) $this->getCurrentUser()->id;

        if (!$userId || !(int) $board->events) {
            return [];
        }

        $db    = $this->getDatabase();
        $id    = (int) $board->id;
        $now   = Factory::getDate()->toSql();
        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :board')
            ->where($db->quoteName('created_by') . ' = :user')
            ->where($db->quoteName('state') . ' >= 0')
            ->where($db->quoteName('event_date') . ' IS NOT NULL')
            ->where($db->quoteName('publish_down') . ' <= :now')
            ->order([$db->quoteName('event_date') . ' DESC', $db->quoteName('id') . ' DESC'])
            ->bind(':board', $id, ParameterType::INTEGER)
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':now', $now);

        return array_filter(
            $db->setQuery($query, 0, self::MAX_PAST)->loadObjectList(),
            fn (object $note): bool => Permissions::repeat($this->getCurrentUser(), $board, $note)
        );
    }

    /** If the current user can see this note on the board. */
    public function isVisible(object $board, object $note): bool
    {
        return $this->countNotes($board, ['note' => (int) $note->id]) > 0;
    }

    /** Where the page with this note starts. */
    public function findStart(object $board, object $note): int
    {
        $db      = $this->getDatabase();
        $id      = (int) $note->id;
        $created = (string) $note->created;

        if ((int) $board->events) {
            $ids = $db->setQuery($this->visibleNotes($board)->select($db->quoteName('a.id'))->order($this->getOrder($board)))->loadColumn();
            $newer = (int) array_search($id, array_map('intval', $ids), true);

            return $newer - $newer % (int) $board->per_page;
        }

        $query   = $this->visibleNotes($board)->select('COUNT(*)')
            ->where('(' . $db->quoteName('a.created') . ' > :after OR (' . $db->quoteName('a.created') . ' = :same AND ' . $db->quoteName('a.id') . ' > :note))')
            ->bind(':after', $created)
            ->bind(':same', $created)
            ->bind(':note', $id, ParameterType::INTEGER);
        $newer = (int) $db->setQuery($query)->loadResult();

        return $newer - $newer % (int) $board->per_page;
    }

    /** Why the current user cannot add another note now, as a language key, or nothing. */
    public function getFullMessage(object $board): string
    {
        $db    = $this->getDatabase();
        $query = $this->currentNotes((int) $board->id)->select('COUNT(*)');

        if ((int) $db->setQuery($query)->loadResult() >= (int) $board->max_notes) {
            return 'COM_CORKWALL_ERROR_BOARD_FULL';
        }

        $user   = $this->getCurrentUser();
        $userId = (int) $user->id;

        // Guests share one user ID, so they cannot be told apart.
        if (!(int) $board->max_per_user || !$userId || Permissions::moderate($user, $board)) {
            return '';
        }

        $query->where($db->quoteName('a.created_by') . ' = :user')->bind(':user', $userId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() >= (int) $board->max_per_user ? 'COM_CORKWALL_ERROR_MEMBER_FULL' : '';
    }

    /** Stores a note with checked form data. Returns true if it is visible at once. */
    public function addNote(object $board, array $data, ?array $upload = null): bool
    {
        $user    = $this->getCurrentUser();
        $visible = !$board->approval || Permissions::moderate($user, $board);
        $private = Permissions::addPrivate($user, $board) ? (new PrivateInfo($this->getDatabase()))->prepare($data) : null;
        $table   = $this->getMVCFactory()->createTable('Note', 'Administrator');
        $db      = $this->getDatabase();
        $this->checkTime($board, $data);
        $photo   = Permissions::addPhoto($user, $board) ? Photos::add($upload) : '';
        $values  = [
            'topic'        => $data['topic'] ?? '',
            'region'       => ($data['region'] ?? '*') === '*' ? '' : $data['region'],
            'event_date'   => $data['event_date'] ?? null,
            'event_time'   => $data['event_time'] ?? '',
            'moment'       => $data['moment'] ?? '',
            'people'       => $data['people'] ?? 0,
            'place'        => $data['place'] ?? '',
            // A place that the administrator pinned has its own marker.
            'marker'       => isset($board->getPlaces()[$data['place'] ?? '']) ? '' : $board->cleanMarker($data['marker'] ?? ''),
            'board_id'     => (int) $board->id,
            'title'        => $data['title'] ?? '',
            'text'         => $data['text'],
            'color'        => $data['color'] ?? 'yellow',
            'shape'        => $data['shape'] ?? '',
            'author_name'  => $user->id ? '' : $data['author_name'],
            'contact'      => $data['contact'] ?? Contact::choices($board, $user)[0],
            'phone'        => $data['phone'] ?? '',
            'relay'        => $data['relay'] ?? '',
            'created_by'   => (int) $user->id,
            'state'        => $visible ? 1 : 0,
            'photo'        => $photo,
        ];

        if ($values['contact'] === Contact::RELAY) {
            $values['relay'] = $this->chooseRelay($board, $values['relay']);
        }

        try {
            Search::hold();
            $db->transactionStart();

            try {
                $this->lockBoard((int) $board->id);
                $table->bind($values);
                $table->check();
                $this->checkLength($board, $table);
                $this->checkDay($table);
                // The lifetime of a note that waits starts with the approval. After its day, nobody has to approve an activity.
                $table->publish_down = $visible || $table->event_date ? $table->getExpiry($board) : null;

                // Somebody who clicks twice, or sends the page again, wants one note.
                if ($this->isRepeated($table)) {
                    Search::cancel();
                    $db->transactionRollback();
                    Photos::delete($photo);

                    return $visible;
                }

                // Other requests can have filled the board since the first check.
                $full = $this->getFullMessage($board);

                if ($full) {
                    throw new \UnexpectedValueException(Text::_(Labels::key($board, $full)));
                }

                [$table->pos_x, $table->pos_y] = Placement::find($this->newestPlaces($board), (int) $board->per_page, $board->usesPlace());
                $table->store();

                if ($private) {
                    (new PrivateInfo($db))->save((int) $table->id, $private);
                }

                $db->transactionCommit();
                Search::release();
            } catch (\Throwable $e) {
                Search::cancel();
                $db->transactionRollback();

                throw $e;
            }
        } catch (\Throwable $e) {
            Photos::delete($photo);

            throw $e;
        }

        if (!$visible) {
            (new Notices($this->getDatabase()))->waiting($board, $table);
        } else {
            (new Notices($this->getDatabase()))->relayed($board, $table);
        }

        return $visible;
    }

    /**
     * Stores the changes of the author. What the form did not ask stays as it is. Returns true if the note now waits for approval.
     *
     * @param array $data Checked form data.
     */
    public function editNote(object $board, NoteTable $note, array $data, ?array $upload = null): bool
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        // Moderators do not see these, so a change does not have to be approved.
        $private = Permissions::addPrivate($user, $board) ? (new PrivateInfo($db))->prepare($data, (int) $note->id) : null;
        $this->checkTime($board, $data);
        $photo = Permissions::addPhoto($user, $board) ? Photos::add($upload) : '';

        try {
            Search::hold();
            $db->transactionStart();

            try {
                $this->lockBoard((int) $board->id);

                // Somebody else can have changed, approved or deleted the note since.
                $id = (int) $note->id;

                if (!NoteTable::lockRows($db, [$id]) || !$note->load($id)
                    || (int) $note->board_id !== (int) $board->id || !Permissions::edit($user, $board, $note)) {
                    throw new \UnexpectedValueException(Text::_(Labels::key($board, 'COM_CORKWALL_NOTE_GONE')));
                }

                $before = clone $note;
                $note->bind($this->changes($board, $note, $data));

                if ($photo !== '' || !empty($data['remove_photo'])) {
                    $note->photo = $photo;
                }

                $note->check();
                $this->checkLength($board, $note, $before);

                if ($note->event_date !== $before->event_date) {
                    $this->checkDay($note);
                    $note->publish_down = $note->getExpiry($board);
                }

                $isChanged = NoteTable::getVersion($note) !== NoteTable::getVersion($before);

                // Otherwise somebody could get a harmless note approved, and change it after that.
                if ($isChanged && $board->approval && !Permissions::moderate($user, $board)) {
                    $note->state = 0;
                }

                $note->store(true);

                if ($private) {
                    (new PrivateInfo($db))->save((int) $note->id, $private);
                }

                $db->transactionCommit();
                Search::release();
            } catch (\Throwable $e) {
                Search::cancel();
                $db->transactionRollback();

                throw $e;
            }
        } catch (\Throwable $e) {
            Photos::delete($photo);

            throw $e;
        }

        if ($note->photo !== $before->photo) {
            Photos::delete($before->photo);
        }

        $notices = new Notices($db);

        if (!$note->state && $before->state) {
            $notices->waiting($board, $note);
        } elseif ($note->state && $note->relay !== $before->relay) {
            $notices->relayed($board, $note);
        }

        return !$note->state;
    }

    /** The values of the fields that the form had. The settings of the board can have changed since the note was made. */
    private function changes(object $board, NoteTable $note, array $data): array
    {
        $values = array_intersect_key($data, array_flip(NoteTable::CONTENT));
        unset($values['author_name'], $values['relay']);

        if (($values['region'] ?? '') === '*') {
            $values['region'] = '';
        }

        if (isset($board->getPlaces()[$values['place'] ?? $note->place])) {
            $values['marker'] = '';
        } elseif (isset($values['marker'])) {
            $values['marker'] = $board->cleanMarker($values['marker']);
        }

        if (($values['contact'] ?? $note->contact) === Contact::RELAY) {
            $relay = $data['relay'] ?? '';
            // The note stays with a contact person who is gone, until the author chooses another. Nobody else may see the name by accident.
            $values['relay'] = $relay === '' && $note->contact === Contact::RELAY ? $note->relay : $this->chooseRelay($board, $relay);
        }

        return $values;
    }

    /** The ID of the contact person that the author chose, or an exception. */
    private function chooseRelay(object $board, string $relay): string
    {
        $relays = Contact::relays($board);

        // With one contact person, the form does not ask who it is.
        if ($relay === '' && \count($relays) === 1) {
            $relay = (string) array_key_first($relays);
        }

        if (!isset($relays[$relay])) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_RELAY'));
        }

        return $relay;
    }

    private function checkLength(object $board, NoteTable $note, ?NoteTable $before = null): void
    {
        $max = Extras::maxLength($board, $before);

        if (mb_strlen($note->text) > $max) {
            throw new \UnexpectedValueException(Text::sprintf('COM_CORKWALL_ERROR_TEXT_LENGTH', $max));
        }
    }

    /** Somebody who enters a time means an activity. Without its date, that would become another note that nobody finds by day. */
    private function checkTime(object $board, array $data): void
    {
        if (Extras::isMixed($board) && trim((string) ($data['event_time'] ?? '')) !== '' && trim((string) ($data['event_date'] ?? '')) === '') {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_EVENT_TIME_ONLY'));
        }
    }

    /** An activity must be possible to go to. The limit keeps notes from staying on the board for ever. */
    private function checkDay(NoteTable $note): void
    {
        [$first, $last] = self::getDays();

        if ($note->event_date && ($note->event_date < $first || $note->event_date > $last)) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_EVENT_RANGE'));
        }
    }

    /** Today on the site, and the last day that an author can choose. */
    private static function getDays(): array
    {
        $today = Factory::getDate('now', Factory::getApplication()->get('offset', 'UTC'));

        return [$today->format('Y-m-d', true), (clone $today)->modify('+2 years')->format('Y-m-d', true)];
    }

    /** Notes for one board are added one by one, until the end of the transaction. */
    private function lockBoard(int $id): void
    {
        $db = $this->getDatabase();
        $db->setQuery('SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__corkwall_boards') . ' WHERE ' . $db->quoteName('id') . ' = ' . $id . ' FOR UPDATE')->execute();
    }

    /** If the same author put the same note on the board a moment ago. */
    private function isRepeated(NoteTable $new): bool
    {
        $db    = $this->getDatabase();
        $since = Factory::getDate('-' . self::REPEAT_SECONDS . ' seconds')->toSql();
        $query = $this->currentNotes((int) $new->board_id)
            ->select($db->quoteName(array_map(static fn (string $field): string => 'a.' . $field, [...NoteTable::CONTENT, 'photo'])))
            ->where($db->quoteName('a.created_by') . ' = :author')
            ->where($db->quoteName('a.created') . ' >= :since')
            ->bind(':author', $new->created_by, ParameterType::INTEGER)
            ->bind(':since', $since);

        foreach ($db->setQuery($query)->loadObjectList() as $note) {
            if (
                !array_filter(NoteTable::CONTENT, static fn (string $field): bool => (string) $note->$field !== (string) $new->$field)
                && Photos::isSame($note->photo, (string) $new->photo)
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * The form for a new note on a board, or to change a note.
     *
     * @param ?NoteTable $repeated An activity that the new note starts with.
     */
    public function getNoteForm(object $board, bool $loadData = true, ?NoteTable $note = null, ?NoteTable $repeated = null)
    {
        $this->edited   = $note;
        $this->repeated = $repeated;
        $form           = $this->getForm([], $loadData);
        $form->setFieldAttribute('text', 'maxlength', (string) Extras::maxLength($board, $note));

        if (!Extras::hasTitles($board)) {
            // A title from before stays, but is not needed any more.
            if ((string) $note?->title === '') {
                $form->removeField('title');
            } else {
                $form->setFieldAttribute('title', 'required', 'false');
            }
        }

        if ((string) $note?->photo === '') {
            $form->removeField('remove_photo');
        }

        $topics = $board->getTopics();

        if (!$board->isWall() || Style::hasFixedPaper($board)) {
            $form->removeField('color');
        }

        if (!$board->isWall() || !Style::authorChooses($board)) {
            $form->removeField('shape');
        }

        if (!Permissions::addPhoto($this->getCurrentUser(), $board)) {
            $form->removeField('photo');
        }

        if (($form->getField('photo') || $form->getField('remove_photo')) && $form->getField('shape')) {
            $form->getField('shape')->addOption('COM_CORKWALL_SHAPE_POLAROID', ['value' => 'polaroid']);
        }

        if (!$topics) {
            $form->removeField('topic');
        }

        $regions = $board->getRegions();

        if ($regions) {
            $form->setFieldAttribute('region', 'label', Labels::regionName($board));
            $form->getField('region')->addOption(Labels::allRegions($board), ['value' => '*']);

            foreach ($regions as $region) {
                $form->getField('region')->addOption($region, ['value' => $region]);
            }
        } else {
            $form->removeField('region');
        }

        if (Extras::hasDays($board)) {
            [$first, $last] = self::getDays();
            $form->setFieldAttribute('event_date', 'min', $first);
            $form->setFieldAttribute('event_date', 'max', $last);
        } else {
            array_map([$form, 'removeField'], ['event_date', 'event_time']);
        }

        $this->prepareDetails($form, $board);

        $places    = $board->getPlaces();
        $ownMarker = MarkerField::prepare($form, $board);

        if (!$ownMarker) {
            $form->removeField('marker');
        }

        if (!$board->usesPlace()) {
            $form->removeField('place');
        } elseif ($places) {
            // On a map, authors choose one of its places, so nobody types the address of a home.
            $form->setFieldAttribute('place', 'type', 'list');
            $form->setFieldAttribute('place', 'validate', 'options');
            $form->setFieldAttribute('place', 'description', '');
            // An anonymous author cannot place a marker, so the form does not ask for one.
            $canMark = $ownMarker && !array_intersect(Contact::choices($board, $this->getCurrentUser()), [Contact::ANONYMOUS, Contact::RELAY]);
            $form->getField('place')->addOption($canMark ? 'COM_CORKWALL_OWN_PLACE' : 'COM_CORKWALL_OTHER_PLACE', ['value' => '']);

            foreach (array_keys($places) as $place) {
                $form->getField('place')->addOption((string) $place, ['value' => (string) $place]);
            }
        }

        $this->prepareContact($form, $board);
        $this->preparePrivate($form, $board);

        foreach ($topics as $topic) {
            $form->getField('topic')->addOption($topic, ['value' => $topic]);
        }

        return $form;
    }

    /** A request can have a day, or say in words when it is, or neither. An activity always has a day, but a mixed board has other notes too. */
    private function prepareDetails(Form $form, object $board): void
    {
        $isRequest = Extras::hasDetails($board) && !(int) $board->events;

        if ($isRequest) {
            $form->setFieldAttribute('event_date', 'required', 'false');
            $form->setFieldAttribute('event_date', 'label', 'COM_CORKWALL_FIELD_DAY');
            $form->setFieldAttribute('event_date', 'description', 'COM_CORKWALL_FIELD_DAY_DESC');
        } else {
            $form->removeField('moment');
        }

        // An activity that somebody posts again needs its new day.
        if (Extras::isMixed($board) && !$this->repeated) {
            $form->setFieldAttribute('event_date', 'required', 'false');
            $form->setFieldAttribute('event_date', 'label', 'COM_CORKWALL_FIELD_DAY_MIXED');
            $form->setFieldAttribute('event_date', 'description', 'COM_CORKWALL_FIELD_DAY_MIXED_DESC');
        }

        if (!Extras::hasDetails($board)) {
            $form->removeField('people');
        } elseif (!(int) $form->getValue('people')) {
            $form->setValue('people', null, '');
        }
    }

    /** The ways to be reached that the author can choose. With one way there is no choice, but the author has to know about it. */
    private function prepareContact(Form $form, object $board): void
    {
        $choices = Contact::choices($board, $this->getCurrentUser());

        // An author who changes a note keeps its way, also if the board no longer offers it. An anonymous note must not get a name by accident.
        if ($this->edited && !\in_array($this->edited->contact, $choices, true)) {
            $choices[] = $this->edited->contact;
        }

        foreach ($choices as $way) {
            $form->getField('contact')->addOption(Contact::label($way, $board), ['value' => $way]);
        }

        if (array_intersect($choices, [Contact::ANONYMOUS, Contact::RELAY])) {
            $help = Text::_(Labels::key($board, \in_array(Contact::RELAY, $choices, true) ? 'COM_CORKWALL_FIELD_CONTACT_RELAY_DESC' : 'COM_CORKWALL_FIELD_CONTACT_DESC'));

            if ($form->getField('marker')) {
                $help .= ' ' . Text::_(Labels::key($board, 'COM_CORKWALL_FIELD_CONTACT_MARKER_DESC'));
                $form->setFieldAttribute('marker', 'showon', Contact::SHOW_MARKER);
            }

            $form->setFieldAttribute('contact', 'description', $help);
        }

        if ($choices === [Contact::NAME]) {
            $form->removeField('contact');
        }

        if (\in_array(Contact::RELAY, $choices, true) && \count(Contact::relays($board)) > 1) {
            Contact::addRelays($form, $board);
        } else {
            $form->removeField('relay');
        }

        $form->setFieldAttribute('phone', 'description', Labels::key($board, 'COM_CORKWALL_FIELD_PHONE_DESC'));

        if (!\in_array(Contact::PHONE, $choices, true)) {
            $form->removeField('phone');
        }
    }

    private function preparePrivate(Form $form, object $board): void
    {
        $user = $this->getCurrentUser();

        if (!Permissions::addPrivate($user, $board)) {
            array_map([$form, 'removeField'], ['private', 'private_password', 'remove_private_password']);

            return;
        }

        $form->setFieldAttribute('private', 'maxlength', (string) PrivateInfo::MAX_LENGTH);

        if (array_intersect(Contact::choices($board, $user), [Contact::ANONYMOUS, Contact::RELAY]) || ($this->edited && Contact::isHidden($this->edited))) {
            $form->setFieldAttribute('private', 'description', 'COM_CORKWALL_FIELD_PRIVATE_ANONYMOUS_DESC');
        }

        $id  = (int) $this->edited?->id;
        $has = $id && ((new PrivateInfo($this->getDatabase()))->find([$id])[$id] ?? '') !== '';

        if (!$has) {
            $form->removeField('remove_private_password');
        } else {
            $form->setFieldAttribute('private_password', 'label', 'COM_CORKWALL_FIELD_PRIVATE_PASSWORD_NEW');
            $form->setFieldAttribute('private_password', 'description', 'COM_CORKWALL_FIELD_PRIVATE_PASSWORD_NEW_DESC');
        }

        if (!PrivateInfo::hasPasswords($board)) {
            $form->removeField('private_password');
        }
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_corkwall.sitenote', 'note', ['control' => 'jform', 'load_data' => $loadData]);

        if ($this->getCurrentUser()->id) {
            $form->removeField('author_name');
            $form->removeField('captcha');

            return $form;
        }

        $captcha = (string) ComponentHelper::getParams('com_corkwall')->get('captcha', '');

        if ($captcha === '') {
            $captcha = (string) Factory::getApplication()->get('captcha', '');
        }

        if ($captcha === '' || $captcha === '0') {
            $form->removeField('captcha');
        } else {
            $form->setFieldAttribute('captcha', 'plugin', $captcha);
        }

        return $form;
    }

    protected function loadFormData()
    {
        $data = (array) Factory::getApplication()->getUserState('com_corkwall.note.data', []);
        $id   = (int) $this->edited?->id;

        // What the user typed before a mistake, if it was in this form.
        if ($data && (int) ($data['edit'] ?? 0) === $id) {
            return $data;
        }

        $source = $this->edited ?? $this->repeated;

        if (!$source) {
            return [];
        }

        $values = ['region' => $source->region === '' ? '*' : $source->region] + $source->getProperties();

        // Only the author gets this form. The password is not readable, so it is not here.
        $private = ['private' => (new PrivateInfo($this->getDatabase()))->text((int) $source->id)];

        // The author chooses another day, and the photo again.
        return $private + ($id ? $values : ['event_date' => ''] + array_intersect_key($values, array_flip(NoteTable::CONTENT)));
    }

    /** The notes that share a page with the next note. */
    private function newestPlaces(object $board): array
    {
        $db    = $this->getDatabase();
        $query = $this->currentNotes((int) $board->id)
            ->select($db->quoteName(['a.pos_x', 'a.pos_y']))
            ->order($db->quoteName('a.created') . ' DESC, ' . $db->quoteName('a.id') . ' DESC');

        return $db->setQuery($query, 0, (int) $board->per_page - 1)->loadObjectList();
    }

    /** Moderators also see the notes that wait for approval, and authors their own. */
    private function visibleNotes(object $board, array $filters = []): DatabaseQuery
    {
        ['search' => $search, 'topic' => $topic, 'region' => $region, 'when' => $when, 'place' => $place, 'mine' => $mine, 'favourites' => $favourites, 'note' => $note]
            = $filters + ['search' => '', 'topic' => '', 'region' => '', 'when' => '', 'place' => '', 'mine' => '', 'favourites' => '', 'note' => 0];

        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $query = $this->currentNotes((int) $board->id);

        if (!Permissions::moderate($user, $board)) {
            $userId = (int) $user->id;

            if ($userId) {
                $query->where('(' . $db->quoteName('a.state') . ' = 1 OR ' . $db->quoteName('a.created_by') . ' = :user)')
                    ->bind(':user', $userId, ParameterType::INTEGER);
            } else {
                $query->where($db->quoteName('a.state') . ' = 1');
            }
        }

        if ($note) {
            $query->where($db->quoteName('a.id') . ' = :note')->bind(':note', $note, ParameterType::INTEGER);
        }

        if ($mine !== '') {
            // Notes of guests have user ID 0, and are nobody's.
            $author = (int) $user->id ?: -1;
            $query->where($db->quoteName('a.created_by') . ' = :mine')->bind(':mine', $author, ParameterType::INTEGER);
        }

        if ($favourites !== '') {
            $query->where($db->quoteName('a.id') . ' IN (' . Favourites::ofUser($db, (int) $user->id) . ')');
        }

        if ($search !== '') {
            $like = '%' . addcslashes(mb_strtolower($search), '\\%_') . '%';
            $query->where('(LOWER(' . $db->quoteName('a.text') . ') LIKE :search OR LOWER(' . $db->quoteName('a.place') . ') LIKE :place OR LOWER(' . $db->quoteName('a.title') . ') LIKE :title OR LOWER(' . $db->quoteName('a.moment') . ') LIKE :moment)')
                ->bind([':search', ':place', ':title', ':moment'], $like);
        }

        if ($topic !== '') {
            $query->where($db->quoteName('a.topic') . ' = :topic')->bind(':topic', $topic);
        }

        // A note for all regions is also for this one.
        if ($region !== '') {
            $query->where($db->quoteName('a.region') . " IN (:region, '')")->bind(':region', $region);
        }

        if ($place !== '') {
            $query->where($db->quoteName('a.place') . ' = :spot')->bind(':spot', $place);
        }

        if ($when !== '') {
            $last = Factory::getDate('now', Factory::getApplication()->get('offset', 'UTC'))->modify('+' . (int) $when . ' days')->format('Y-m-d', true);
            $query->where($db->quoteName('a.event_date') . ' <= :last')->bind(':last', $last);
        }

        return $query;
    }

    private function getOrder(object $board): array
    {
        $db    = $this->getDatabase();
        $order = [$db->quoteName('a.created') . ' DESC', $db->quoteName('a.id') . ' DESC'];

        // Notes from before the board had activities have no day, and come last.
        return (int) $board->events
            ? ['CASE WHEN ' . $db->quoteName('a.event_date') . ' IS NULL THEN 1 ELSE 0 END', $db->quoteName('a.event_date'), $db->quoteName('a.event_time'), ...$order]
            : $order;
    }

    private function currentNotes(int $boardId): DatabaseQuery
    {
        $db  = $this->getDatabase();
        $now = Factory::getDate()->toSql();

        return $db->getQuery(true)
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->where($db->quoteName('a.board_id') . ' = :board')
            // Not those in the trash.
            ->where($db->quoteName('a.state') . ' >= 0')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > :now)')
            ->bind(':board', $boardId, ParameterType::INTEGER)
            ->bind(':now', $now);
    }
}
