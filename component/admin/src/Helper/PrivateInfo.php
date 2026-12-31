<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Details of a note that only some members see, such as a phone number or an address, and who may see them.
 * They have a table of their own, so a query for notes never has them. Only text() reads them for a page.
 */
final class PrivateInfo
{
    public const MAX_LENGTH = 500;

    public const MAX_MESSAGE = 500;

    public const MIN_PASSWORD = 6;

    /** bcrypt ignores what comes after 72 bytes. */
    public const MAX_PASSWORD = 72;

    /** For each member in 24 hours, on all boards together. */
    public const MAX_ASKED = 10;

    public const MAX_TRIES = 10;

    /** Wrong passwords of all members together for one note in 24 hours. After that, only asking for access works. */
    public const MAX_NOTE_TRIES = 50;

    /** The states of a request. Somebody who is refused, or whose access was taken back, cannot ask again. */
    public const ASKED = 0;

    public const GRANTED = 1;

    public const REFUSED = 2;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public static function isOn(object $board): bool
    {
        return (bool) (new Registry($board->params))->get('private', 0);
    }

    public static function hasPasswords(object $board): bool
    {
        return self::isOn($board) && (new Registry($board->params))->get('private_password', 0);
    }

    /**
     * What a form of the author sent, ready for save(), or null if the form did not have these fields.
     *
     * @param array $data   Checked form data.
     * @param int   $noteId The note that the author changes, or 0.
     */
    public function prepare(array $data, int $noteId = 0): ?array
    {
        if (!\array_key_exists('private', $data)) {
            return null;
        }

        $text     = self::clean((string) $data['private'], self::MAX_LENGTH);
        $password = (string) ($data['private_password'] ?? '');
        $old      = $noteId ? $this->find([$noteId])[$noteId] ?? '' : '';

        if ($password === '') {
            return ['details' => $text, 'password' => empty($data['remove_private_password']) ? $old : ''];
        }

        if ($text === '') {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_PRIVATE_EMPTY'));
        }

        if (mb_strlen($password) < self::MIN_PASSWORD || \strlen($password) > self::MAX_PASSWORD) {
            throw new \UnexpectedValueException(Text::sprintf('COM_CORKWALL_ERROR_PRIVATE_PASSWORD_LENGTH', self::MIN_PASSWORD));
        }

        return ['details' => $text, 'password' => UserHelper::hashPassword($password)];
    }

    /** Without details, nothing stays. With another password, those who came in with the old one lose their access. */
    public function save(int $noteId, array $values): void
    {
        $old = $this->find([$noteId])[$noteId] ?? null;

        if ($values['details'] === '') {
            if ($old !== null) {
                $this->deleteForNote($noteId);
            }

            return;
        }

        $row = (object) (['note_id' => $noteId] + $values);

        if ($old === null) {
            $this->db->insertObject('#__corkwall_private', $row);

            return;
        }

        $this->db->updateObject('#__corkwall_private', $row, 'note_id');

        if ($old !== '' && $old !== $values['password']) {
            $query = $this->db->getQuery(true)
                ->delete($this->db->quoteName('#__corkwall_access'))
                ->where($this->db->quoteName('note_id') . ' = ' . $noteId)
                ->where($this->db->quoteName('state') . ' = ' . self::GRANTED)
                ->where($this->db->quoteName('by_password') . ' = 1');
            $this->db->setQuery($query)->execute();
        }
    }

    /** Which of these notes have private details, as ID => the hash of the password, or an empty string without one. */
    public function find(array $noteIds): array
    {
        if (!$noteIds) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['note_id', 'password']))
            ->from($this->db->quoteName('#__corkwall_private'))
            ->whereIn($this->db->quoteName('note_id'), array_map('intval', $noteIds));

        return $this->db->setQuery($query)->loadAssocList('note_id', 'password');
    }

    /** The details themselves. The caller checks who may see them, see Permissions::readPrivate(). */
    public function text(int $noteId): string
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('details'))
            ->from($this->db->quoteName('#__corkwall_private'))
            ->where($this->db->quoteName('note_id') . ' = ' . $noteId);

        return (string) $this->db->setQuery($query)->loadResult();
    }

    /** What this user asked for, as note ID => state. */
    public function states(array $noteIds, int $userId): array
    {
        if (!$noteIds || $userId < 1) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['note_id', 'state']))
            ->from($this->db->quoteName('#__corkwall_access'))
            ->where($this->db->quoteName('user_id') . ' = ' . $userId)
            ->whereIn($this->db->quoteName('note_id'), array_map('intval', $noteIds));

        return array_map('intval', $this->db->setQuery($query)->loadAssocList('note_id', 'state'));
    }

    /** How many requests wait for an answer, as note ID => number. */
    public function countAsked(array $noteIds): array
    {
        if (!$noteIds) {
            return [];
        }

        $id    = $this->db->quoteName('note_id');
        $query = $this->db->getQuery(true)
            ->select([$id, 'COUNT(*) AS ' . $this->db->quoteName('number')])
            ->from($this->db->quoteName('#__corkwall_access'))
            ->where($this->db->quoteName('state') . ' = ' . self::ASKED)
            ->whereIn($id, array_map('intval', $noteIds))
            ->group($id);

        return array_map('intval', $this->db->setQuery($query)->loadAssocList('note_id', 'number'));
    }

    /** Everybody who asked or has access, for whoever decides. Requests that wait come first. */
    public function people(int $noteId): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['p.user_id', 'p.state', 'p.by_password', 'p.message', 'p.created']))
            ->select($this->db->quoteName(Reports::nameField(), 'name'))
            ->from($this->db->quoteName('#__corkwall_access', 'p'))
            ->join('INNER', $this->db->quoteName('#__users', 'u'), $this->db->quoteName('u.id') . ' = ' . $this->db->quoteName('p.user_id'))
            ->where($this->db->quoteName('p.note_id') . ' = ' . $noteId)
            ->order([$this->db->quoteName('p.state'), $this->db->quoteName('p.created')]);

        return $this->db->setQuery($query)->loadObjectList();
    }

    /** Stores a request. Returns false if there is one already, and null if this user asked too often today. */
    public function ask(int $noteId, int $userId, string $message): ?bool
    {
        return $this->alone($userId, function () use ($noteId, $userId, $message): ?bool {
            if ($this->states([$noteId], $userId)) {
                return false;
            }

            if ($this->countSince('#__corkwall_access', 'user_id', $userId) >= self::MAX_ASKED) {
                return null;
            }

            $row = (object) [
                'note_id' => $noteId,
                'user_id' => $userId,
                'state'   => self::ASKED,
                'message' => $message,
                'created' => Factory::getDate()->toSql(),
            ];

            return $this->db->insertObject('#__corkwall_access', $row);
        });
    }

    /**
     * Gives or takes back access. The message of the member is not needed any more then.
     *
     * @return ?int The state before, or null if this user did not ask.
     */
    public function decide(int $noteId, int $userId, int $state): ?int
    {
        return $this->alone($userId, function () use ($noteId, $userId, $state): ?int {
            $before = $this->states([$noteId], $userId)[$noteId] ?? null;

            if ($before !== null && $before !== $state) {
                $row = (object) ['note_id' => $noteId, 'user_id' => $userId, 'state' => $state, 'by_password' => 0, 'message' => ''];
                $this->db->updateObject('#__corkwall_access', $row, ['note_id', 'user_id']);
            }

            return $before;
        });
    }

    /** Gives access if the password is right. Returns null if there were too many wrong ones. */
    public function unlock(int $noteId, int $userId, string $password): ?bool
    {
        $hash = $this->find([$noteId])[$noteId] ?? '';

        if ($hash === '') {
            return false;
        }

        // Counts before it checks, so many passwords at the same moment do not get around the limit.
        $tryId = $this->alone($userId, fn (): ?int => $this->addTry($noteId, $userId));

        if ($tryId === null) {
            return null;
        }

        if (\strlen($password) > self::MAX_PASSWORD || !UserHelper::verifyPassword($password, $hash)) {
            return false;
        }

        return $this->alone($userId, function () use ($noteId, $userId, $tryId, $hash): bool {
            $state = $this->states([$noteId], $userId)[$noteId] ?? null;

            // The author can have refused this member, or changed the password, in the meantime.
            if ($state === self::REFUSED || ($this->find([$noteId])[$noteId] ?? '') !== $hash) {
                return false;
            }

            $row = (object) ['note_id' => $noteId, 'user_id' => $userId, 'state' => self::GRANTED, 'by_password' => 1, 'message' => ''];

            if ($state === null) {
                $row->created = Factory::getDate()->toSql();
                $this->db->insertObject('#__corkwall_access', $row);
            } elseif ($state === self::ASKED) {
                $this->db->updateObject('#__corkwall_access', $row, ['note_id', 'user_id']);
            }

            $this->db->setQuery($this->db->getQuery(true)->delete($this->db->quoteName('#__corkwall_tries'))->where($this->db->quoteName('id') . ' = ' . $tryId))->execute();

            return true;
        });
    }

    /** The ID of the try, or null if there were too many. */
    private function addTry(int $noteId, int $userId): ?int
    {
        $before = Factory::getDate('-1 day')->toSql();
        $query  = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__corkwall_tries'))
            ->where($this->db->quoteName('user_id') . ' = ' . $userId)
            ->where($this->db->quoteName('created') . ' <= :before')
            ->bind(':before', $before);
        $this->db->setQuery($query)->execute();

        if (
            $this->countSince('#__corkwall_tries', 'user_id', $userId) >= self::MAX_TRIES
            || $this->countSince('#__corkwall_tries', 'note_id', $noteId) >= self::MAX_NOTE_TRIES
        ) {
            return null;
        }

        $row = (object) ['id' => null, 'note_id' => $noteId, 'user_id' => $userId, 'created' => Factory::getDate()->toSql()];
        $this->db->insertObject('#__corkwall_tries', $row, 'id');

        return (int) $row->id;
    }

    private function countSince(string $table, string $field, int $id): int
    {
        $since = Factory::getDate('-1 day')->toSql();
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName($table))
            ->where($this->db->quoteName($field) . ' = ' . $id)
            ->where($this->db->quoteName('created') . ' > :since')
            ->bind(':since', $since);

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** Requests of one member at the same moment wait for each other, so all of them count. */
    private function alone(int $userId, \Closure $action): mixed
    {
        $this->db->transactionStart();

        try {
            $this->db->setQuery('SELECT ' . $this->db->quoteName('id') . ' FROM ' . $this->db->quoteName('#__users') . ' WHERE ' . $this->db->quoteName('id') . ' = ' . $userId . ' FOR UPDATE')->loadResult();
            $result = $action();
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        return $result;
    }

    /** Who hears about a request: the contact person, or else the author. Null if nobody can answer. */
    public static function receiver(object $board, object $note): ?User
    {
        $user = Responses::receiver($board, $note);

        // The author can decide too, so a contact person without an account is no problem.
        if (!$user && (int) $note->created_by) {
            $user = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById((int) $note->created_by);
        }

        return $user && $user->id && !$user->block ? $user : null;
    }

    /** A text as the user typed it, without control characters. */
    public static function clean(string $text, int $length): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", mb_scrub($text, 'UTF-8'));

        return mb_substr(trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $text)), 0, $length);
    }

    public function deleteForNote(int $noteId): void
    {
        $this->deleteForNotes((string) $noteId);
    }

    /** @param string $ids IDs with commas, or a query that selects them. */
    public function deleteForNotes(string $ids): void
    {
        foreach (['#__corkwall_private', '#__corkwall_access', '#__corkwall_tries'] as $table) {
            $query = $this->db->getQuery(true)->delete($this->db->quoteName($table))->where($this->db->quoteName('note_id') . ' IN (' . $ids . ')');
            $this->db->setQuery($query)->execute();
        }
    }

    /** What this user asked. The details on notes of the user go with those notes. */
    public function deleteForUser(int $userId): void
    {
        foreach (['#__corkwall_access', '#__corkwall_tries'] as $table) {
            $query = $this->db->getQuery(true)->delete($this->db->quoteName($table))->where($this->db->quoteName('user_id') . ' = ' . $userId);
            $this->db->setQuery($query)->execute();
        }
    }
}
