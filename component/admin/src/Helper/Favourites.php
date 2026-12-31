<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** The notes that members keep for themselves. Nobody else sees them: not the author, and not the moderators. */
final class Favourites
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Which of these notes are favourites of this user, as IDs. */
    public function find(array $noteIds, int $userId): array
    {
        if (!$noteIds || $userId < 1) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('note_id'))
            ->from($this->db->quoteName('#__corkwall_favourites'))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->whereIn($this->db->quoteName('note_id'), array_map('intval', $noteIds))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
    }

    /** Selects the IDs of all favourites of this user. */
    public static function ofUser(DatabaseInterface $db, int $userId): string
    {
        return (string) $db->getQuery(true)
            ->select($db->quoteName('note_id'))
            ->from($db->quoteName('#__corkwall_favourites'))
            ->where($db->quoteName('user_id') . ' = ' . $userId);
    }

    public function add(int $noteId, int $userId): void
    {
        if ($this->find([$noteId], $userId)) {
            return;
        }

        $favourite = (object) ['note_id' => $noteId, 'user_id' => $userId, 'created' => Factory::getDate()->toSql()];

        try {
            $this->db->insertObject('#__corkwall_favourites', $favourite);
        } catch (\RuntimeException $e) {
            // The same form can arrive twice at the same moment.
            if (!$this->find([$noteId], $userId)) {
                throw $e;
            }
        }
    }

    public function remove(int $noteId, int $userId): void
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__corkwall_favourites'))
            ->where($this->db->quoteName('note_id') . ' = :note')
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->bind(':note', $noteId, ParameterType::INTEGER)
            ->bind(':user', $userId, ParameterType::INTEGER);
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

    private function delete(string $field, int $id): void
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__corkwall_favourites'))
            ->where($this->db->quoteName($field) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }
}
