<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Who may do what on a board. Every request is checked here, also when the page showed no button. */
final class Permissions
{
    public static function view(User $user, object $board): bool
    {
        return (int) $board->state === 1 && \in_array((int) $board->access, $user->getAuthorisedViewLevels(), true);
    }

    public static function create(User $user, object $board): bool
    {
        return self::view($user, $board) && self::allowed($user, 'core.create', $board);
    }

    public static function moderate(User $user, object $board): bool
    {
        return self::view($user, $board) && self::allowed($user, 'core.edit.state', $board);
    }

    public static function move(User $user, object $board, object $note): bool
    {
        return self::moderate($user, $board)
            || (self::view($user, $board) && self::owns($user, $note) && self::allowed($user, 'core.create', $board));
    }

    public static function delete(User $user, object $board, object $note): bool
    {
        return self::view($user, $board)
            && (self::allowed($user, 'core.delete', $board)
                || (self::owns($user, $note) && self::allowed($user, 'corkwall.delete.own', $board)));
    }

    /** The author comes from the database. Visitors who are not logged in own nothing. */
    private static function owns(User $user, object $note): bool
    {
        return $user->id > 0 && (int) $note->created_by === (int) $user->id;
    }

    private static function allowed(User $user, string $action, object $board): bool
    {
        return (bool) $user->authorise($action, 'com_corkwall.board.' . (int) $board->id);
    }
}
