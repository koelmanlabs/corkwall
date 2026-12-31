<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

/** Notes of an account that goes away. */
final class Authors
{
    /** Deletes the notes of a user and their photos, the reports, favourites and requests of the user, and the boards that the user follows. */
    public static function deleteNotes(DatabaseInterface $db, int $userId): void
    {
        // Notes of guests have user ID 0.
        if ($userId < 1) {
            return;
        }

        (new Reports($db))->deleteForUser($userId);
        (new Responses($db))->deleteForUser($userId);
        (new Follows($db))->deleteForUser($userId);
        (new Favourites($db))->deleteForUser($userId);
        (new PrivateInfo($db))->deleteForUser($userId);

        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('created_by') . ' = :user')
            ->bind(':user', $userId, ParameterType::INTEGER);
        $notices = new Notices($db);

        foreach ($db->setQuery($query)->loadColumn() as $id) {
            $note = new NoteTable($db);

            if ($note->load($id) && $note->delete()) {
                $notices->deleted($note);
            }
        }
    }
}
