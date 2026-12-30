<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Notes that members reported to the moderators. A report never changes the note: only a moderator does.
 * A member can report a note once, also after a moderator handled the report.
 */
final class Reports
{
    public const MAX_REASON = 200;

    /** For each member in 24 hours, on all boards together. */
    public const MAX_PER_DAY = 10;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Stores a report. Returns false if this user reported the note before, and null if the user reported too many notes today. */
    public function add(int $noteId, int $userId, string $reason): ?bool
    {
        $reason = trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', mb_scrub($reason, 'UTF-8')));
        $row    = (object) [
            'note_id' => $noteId,
            'user_id' => $userId,
            'reason'  => mb_substr($reason, 0, self::MAX_REASON),
            'created' => Factory::getDate()->toSql(),
            'handled' => 0,
        ];

        $this->db->transactionStart();

        try {
            // Reports of one user at the same moment wait for each other, so all of them count.
            $user = $this->db->getQuery(true)
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__users'))
                ->where($this->db->quoteName('id') . ' = ' . $userId);
            $this->db->setQuery($user . ' FOR UPDATE')->loadResult();

            $added = match (true) {
                (bool) $this->getReported([$noteId], $userId) => false,
                $this->isLimitReached($userId)                => null,
                default                                       => $this->db->insertObject('#__corkwall_reports', $row),
            };
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        return $added;
    }

    private function isLimitReached(int $userId): bool
    {
        $since = Factory::getDate('-1 day')->toSql();
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_reports'))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->where($this->db->quoteName('created') . ' > :since')
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':since', $since);

        return (int) $this->db->setQuery($query)->loadResult() >= self::MAX_PER_DAY;
    }

    /** Which of these notes the user reported, as a list of IDs. */
    public function getReported(array $noteIds, int $userId): array
    {
        if (!$noteIds || $userId < 1) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('note_id'))
            ->from($this->db->quoteName('#__corkwall_reports'))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->whereIn($this->db->quoteName('note_id'), array_map('intval', $noteIds))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
    }

    /** The reports that wait for a moderator, for each note ID: objects with name and reason. */
    public function getOpen(array $noteIds): array
    {
        if (!$noteIds) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['r.note_id', 'r.reason']))
            ->select($this->db->quoteName(self::nameField(), 'name'))
            ->from($this->db->quoteName('#__corkwall_reports', 'r'))
            ->join('LEFT', $this->db->quoteName('#__users', 'u'), $this->db->quoteName('u.id') . ' = ' . $this->db->quoteName('r.user_id'))
            ->where($this->db->quoteName('r.handled') . ' = 0')
            ->whereIn($this->db->quoteName('r.note_id'), array_map('intval', $noteIds))
            ->order($this->db->quoteName('r.created'));
        $reports = [];

        foreach ($this->db->setQuery($query)->loadObjectList() as $report) {
            $reports[(int) $report->note_id][] = $report;
        }

        return $reports;
    }

    /** Selects the IDs of the notes with reports that wait. */
    public static function openNotes(DatabaseInterface $db): string
    {
        return (string) $db->getQuery(true)
            ->select($db->quoteName('note_id'))
            ->from($db->quoteName('#__corkwall_reports'))
            ->where($db->quoteName('handled') . ' = 0');
    }

    public function isOpen(int $noteId): bool
    {
        return (bool) $this->getOpen([$noteId]);
    }

    /** A moderator looked at the note, and it stays. */
    public function handle(int $noteId): void
    {
        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__corkwall_reports'))
            ->set($this->db->quoteName('handled') . ' = 1')
            ->where($this->db->quoteName('note_id') . ' = :note')
            ->bind(':note', $noteId, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }

    public function deleteForNote(int $noteId): void
    {
        $this->delete('note_id', $noteId);
    }

    public function deleteForUser(int $userId): void
    {
        $this->delete('user_id', $userId);
    }

    /** The name that the site shows for users, as in the options. */
    public static function nameField(): string
    {
        return ComponentHelper::getParams('com_corkwall')->get('author_name') === 'username' ? 'u.username' : 'u.name';
    }

    private function delete(string $field, int $id): void
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__corkwall_reports'))
            ->where($this->db->quoteName($field) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }
}
