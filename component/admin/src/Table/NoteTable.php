<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Favourites;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Responses;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Search;

\defined('_JEXEC') or die;

class NoteTable extends Table
{
    /** Largest value of a position: the right or lower edge of the wall. */
    public const MAX_POSITION = 1000;

    public const MAX_LENGTH = 2000;

    public const MAX_TITLE = 100;

    /** What the author decides about, without the photo. */
    public const CONTENT = ['title', 'text', 'topic', 'region', 'event_date', 'event_time', 'moment', 'people', 'place', 'marker', 'color', 'shape', 'author_name', 'contact', 'relay', 'phone'];

    /** Characters in the name of a place. */
    public const MAX_PLACE = 60;

    /** Characters in the words for when something takes place. */
    public const MAX_MOMENT = 60;

    public const MAX_PEOPLE = 999;

    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__corkwall_notes', 'id', $db, $dispatcher);

        $this->setColumnAlias('published', 'state');
    }

    /** Remembers when the note first came on the board, for the mail to members who follow it. */
    public function store($updateNulls = false)
    {
        if ((int) $this->state === 1 && !$this->posted) {
            $this->posted = Factory::getDate()->toSql();
        }

        if (!parent::store($updateNulls)) {
            return false;
        }

        Search::notesChanged([$this->id]);

        return true;
    }

    /** Joomla changes the state from a list without store(). */
    public function publish($pks = null, $state = 1, $userId = 0)
    {
        if (!parent::publish($pks, $state, $userId)) {
            return false;
        }

        $ids = array_map('intval', (array) ($pks ?? $this->id));

        if ((int) $state === 1 && $ids) {
            $this->rememberPosted($ids);
        }

        Search::notesChanged($ids);

        return true;
    }

    /** A note from the trash can come on the board without store(), for the first time. */
    private function rememberPosted(array $ids): void
    {
        $db    = $this->getDatabase();
        $now   = Factory::getDate()->toSql();
        $query = $db->getQuery(true)
            ->update($db->quoteName('#__corkwall_notes'))
            ->set($db->quoteName('posted') . ' = :now')
            ->where($db->quoteName('state') . ' = 1')
            ->where($db->quoteName('posted') . ' IS NULL')
            ->whereIn($db->quoteName('id'), $ids)
            ->bind(':now', $now);
        $db->setQuery($query)->execute();
    }

    /** Changes when the author changes the note, so nobody approves something else than what the page showed. */
    public static function getVersion(object $note): string
    {
        return md5(json_encode(array_map(static fn (string $field): string => (string) $note->$field, ['board_id', ...self::CONTENT, 'photo'])));
    }

    /** Reads and locks the latest rows until the caller's transaction ends. */
    public static function lockRows(DatabaseInterface $db, array $ids): array
    {
        $ids = implode(',', array_map('intval', $ids));
        $id  = $db->quoteName('id');
        $db->setQuery('SELECT * FROM ' . $db->quoteName('#__corkwall_notes') . " WHERE $id IN ($ids) ORDER BY $id FOR UPDATE");

        return $db->loadObjectList('id');
    }

    /** Keeps the version check and publication together and reindexes only committed changes. */
    public static function withLockedRows(DatabaseInterface $db, array $ids, \Closure $change): mixed
    {
        $db->transactionStart();
        Search::hold();

        try {
            $result = $change(self::lockRows($db, $ids));

            if ($result === false) {
                $db->transactionRollback();
                Search::cancel();

                return false;
            }

            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            Search::cancel();

            throw $e;
        }

        Search::release();

        return $result;
    }

    /** Puts a note that waited on the board. Its lifetime starts now. */
    public function approve(BoardTable $board): void
    {
        $this->state        = 1;
        $this->publish_down = $this->getExpiry($board) ?? $this->publish_down;
        if (!$this->store(true)) {
            throw new \RuntimeException(Text::_('JLIB_APPLICATION_ERROR_RECORD'));
        }
    }

    /** When this note disappears if it is on the board from now on, or null. A note with a day stays until the end of that day. */
    public function getExpiry(BoardTable $board): ?string
    {
        return $this->event_date && Extras::hasDays($board) ? self::endOfDay($this->event_date) : $board->getExpiry();
    }

    /** The end of a day in the time zone of the site, as UTC. */
    public static function endOfDay(string $date): string
    {
        return Factory::getDate($date . ' +1 day', Factory::getApplication()->get('offset', 'UTC'))->toSql();
    }

    public static function isDate(string $date): bool
    {
        return preg_match('/\A([1-9]\d{3})-(\d\d)-(\d\d)\z/', $date, $part) && checkdate((int) $part[2], (int) $part[3], (int) $part[1]);
    }

    /** The photo of a note goes with it. */
    public function delete($pk = null)
    {
        $id = (int) ($pk ?? $this->id);

        // The caller may have loaded another note, or none.
        if ((int) $this->id !== $id && !$this->load($id)) {
            return false;
        }

        $photo = $this->photo;

        if (!parent::delete($id)) {
            return false;
        }

        Photos::delete($photo);
        (new Reports($this->getDatabase()))->deleteForNote($id);
        (new Responses($this->getDatabase()))->deleteForNote($id);
        (new Favourites($this->getDatabase()))->deleteForNote($id);
        (new PrivateInfo($this->getDatabase()))->deleteForNote($id);
        Search::notesChanged([$id]);

        return true;
    }

    public function check()
    {
        // A changed form can send lists.
        foreach (['title', 'text', 'topic', 'region', 'event_date', 'event_time', 'moment', 'people', 'place', 'marker', 'author_name', 'contact', 'relay', 'phone'] as $field) {
            $this->$field = \is_array($this->$field) ? '' : $this->$field;
        }

        // The text is stored as the author typed it, also with < and >. So every page has to escape it.
        // A browser counts a new line as one character.
        $text       = str_replace("\r\n", "\n", mb_scrub((string) $this->text, 'UTF-8'));
        $this->text = trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $text));

        if ($this->text === '') {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_TEXT'));
        }

        if (mb_strlen($this->text) > self::MAX_LENGTH) {
            throw new \UnexpectedValueException(Text::sprintf('COM_CORKWALL_ERROR_TEXT_LENGTH', self::MAX_LENGTH));
        }

        $this->title        = mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', mb_scrub((string) $this->title, 'UTF-8'))), 0, self::MAX_TITLE);
        $this->fulfilled    = (int) $this->fulfilled === 1 ? 1 : 0;
        $this->featured     = (int) $this->featured === 1 ? 1 : 0;
        $this->topic        = trim((string) $this->topic);
        $this->region       = mb_substr(trim((string) $this->region), 0, 100);
        $this->moment       = mb_substr(trim((string) $this->moment), 0, self::MAX_MOMENT);
        $this->people       = max(0, min(self::MAX_PEOPLE, (int) $this->people));
        $this->place        = mb_substr(trim((string) $this->place), 0, self::MAX_PLACE);
        // The board decides which markers are possible, see BoardTable::cleanMarker().
        $this->marker       = mb_substr((string) $this->marker, 0, 30);
        $this->checkEvent();
        $this->checkContact();
        $this->pos_x        = max(0, min(self::MAX_POSITION, (int) $this->pos_x));
        $this->pos_y        = max(0, min(self::MAX_POSITION, (int) $this->pos_y));
        $this->created_by   = (int) $this->created_by;
        $this->author_name  = trim((string) $this->author_name);
        $this->publish_down = $this->publish_down ?: null;
        $this->created      = $this->created ?: Factory::getDate()->toSql();

        return parent::check();
    }

    /** A phone number is only stored for a note that shows it. */
    private function checkContact(): void
    {
        $this->contact = (string) $this->contact ?: Contact::NAME;

        // The name of an author never appears by mistake.
        if (!\in_array($this->contact, Contact::ALL, true)) {
            $this->contact = Contact::ANONYMOUS;
        }

        $this->relay = $this->contact === Contact::RELAY ? mb_substr((string) $this->relay, 0, 20) : '';

        // A marker can point to a home, and so to the author.
        if (Contact::isHidden($this)) {
            $this->marker = '';
        }

        $this->phone = $this->contact === Contact::PHONE ? trim(preg_replace('/\s+/u', ' ', (string) $this->phone)) : '';

        if ($this->contact === Contact::PHONE && (!preg_match('#\A\+?[0-9 ()/.-]{6,29}\z#', $this->phone) || preg_match_all('/\d/', $this->phone) < 6)) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PHONE'));
        }
    }

    /** The day and time are those on the clock at the place itself, so they have no time zone. */
    private function checkEvent(): void
    {
        $this->event_date = trim((string) $this->event_date) ?: null;
        $this->event_time = $this->event_date ? trim((string) $this->event_time) : '';

        if ($this->event_date && !self::isDate($this->event_date)) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_EVENT_DATE'));
        }

        // A browser can add seconds.
        if ($this->event_time !== '') {
            if (!preg_match('/\A(\d|[01]\d|2[0-3]):([0-5]\d)(:\d\d)?\z/', $this->event_time, $part)) {
                throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_EVENT_TIME'));
            }

            $this->event_time = str_pad($part[1], 2, '0', STR_PAD_LEFT) . ':' . $part[2];
        }
    }
}
