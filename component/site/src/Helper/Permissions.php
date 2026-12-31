<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Responses;

\defined('_JEXEC') or die;

/** Who may do what on a board. Every request is checked here, also when the page showed no button. */
final class Permissions
{
    /** A note can be renewed in its last days. */
    public const RENEW_DAYS = 2;

    public static function view(User $user, object $board): bool
    {
        return (int) $board->state === 1 && \in_array((int) $board->access, $user->getAuthorisedViewLevels(), true);
    }

    public static function create(User $user, object $board): bool
    {
        return self::view($user, $board) && self::allowed($user, 'core.create', $board);
    }

    /** Only users who are logged in, so it is always known whose photo it is. */
    public static function addPhoto(User $user, object $board): bool
    {
        return $user->id > 0 && (int) $board->photos === 1 && Photos::isAvailable() && self::create($user, $board);
    }

    public static function moderate(User $user, object $board): bool
    {
        return self::view($user, $board) && self::allowed($user, 'core.edit.state', $board);
    }

    /** Moderators make a note stand out, not authors themselves. */
    public static function feature(User $user, object $board, object $note): bool
    {
        return (int) $note->state === 1 && self::moderate($user, $board);
    }

    public static function move(User $user, object $board, object $note): bool
    {
        return self::moderate($user, $board)
            || (self::view($user, $board) && self::owns($user, $note) && self::allowed($user, 'core.create', $board));
    }

    /** The name of an anonymous author is for the author, the moderators, and whoever answers for the author. */
    public static function seeHidden(User $user, object $board, object $note): bool
    {
        return self::owns($user, $note)
            || self::moderate($user, $board)
            || ($user->id > 0 && (Contact::relayOf($board, $note)['user'] ?? 0) === (int) $user->id);
    }

    /** Authors change their own notes. Moderators do this in the administrator. */
    public static function edit(User $user, object $board, object $note): bool
    {
        return self::owns($user, $note)
            && \in_array((int) $note->state, [0, 1], true)
            && (!$note->publish_down || $note->publish_down > Factory::getDate()->toSql())
            && self::create($user, $board);
    }

    /** Authors put an activity on the board again with another day, also when it is over. */
    public static function repeat(User $user, object $board, object $note): bool
    {
        return (int) $board->events === 1
            && $note->event_date
            && self::owns($user, $note)
            && (int) $note->state >= 0
            && self::create($user, $board)
            // The form would offer the name instead of the way that hid it.
            && (!Contact::isHidden($note) || \in_array($note->contact, Contact::choices($board, $user), true));
    }

    /** Says that nobody has to respond any more, or takes that back. */
    public static function fulfil(User $user, object $board, object $note): bool
    {
        return Extras::canFulfil($board) && (int) $note->state === 1 && (self::moderate($user, $board) || self::edit($user, $board, $note));
    }

    /** Members can mail whoever answers for a note of somebody else. */
    public static function respond(User $user, object $board, object $note): bool
    {
        return $user->id > 0
            && Responses::isOn($board)
            && !Extras::isFulfilled($board, $note)
            && (int) $note->state === 1
            && self::view($user, $board)
            && !self::owns($user, $note)
            && !\in_array(Responses::receiverId($board, $note), [0, (int) $user->id], true);
    }

    /** Only authors with an account, because somebody has to answer the requests. */
    public static function addPrivate(User $user, object $board): bool
    {
        return $user->id > 0 && PrivateInfo::isOn($board) && self::create($user, $board);
    }

    /** The author, or the contact person whom the author chose, decides who sees the private details. Moderators do not, also when they can read them. */
    public static function decidePrivate(User $user, object $board, object $note): bool
    {
        return PrivateInfo::isOn($board)
            && self::view($user, $board)
            && (self::owns($user, $note) || ($user->id > 0 && (Contact::relayOf($board, $note)['user'] ?? 0) === (int) $user->id));
    }

    /** @param ?int $state The state of the request of this user, or null without one, see PrivateInfo::states(). */
    public static function readPrivate(User $user, object $board, object $note, ?int $state): bool
    {
        return self::decidePrivate($user, $board, $note)
            || ($user->id > 0 && $state === PrivateInfo::GRANTED && PrivateInfo::isOn($board) && self::view($user, $board));
    }

    /** Moderators see the private details of a note only while a report about it waits. The form tells authors so. */
    public static function reviewPrivate(User $user, object $board, bool $hasReports): bool
    {
        return $hasReports && $user->id > 0 && PrivateInfo::isOn($board) && self::moderate($user, $board);
    }

    /** Members ask once for each note. */
    public static function askPrivate(User $user, object $board, object $note, ?int $state): bool
    {
        return $user->id > 0
            && $state === null
            && PrivateInfo::isOn($board)
            && !Extras::isFulfilled($board, $note)
            && (int) $note->state === 1
            && self::view($user, $board)
            && !self::decidePrivate($user, $board, $note);
    }

    /** With a password, a member does not have to wait for an answer. It does not help somebody who was refused. */
    public static function unlockPrivate(User $user, object $board, object $note, ?int $state): bool
    {
        return $user->id > 0
            && \in_array($state, [null, PrivateInfo::ASKED], true)
            && PrivateInfo::hasPasswords($board)
            && (int) $note->state === 1
            && self::view($user, $board)
            && !self::decidePrivate($user, $board, $note);
    }

    /** Members receive mail about new notes, if the board offers that. */
    public static function follow(User $user, object $board): bool
    {
        return $user->id > 0 && Follows::isOn($board) && self::view($user, $board);
    }

    /** Members keep notes of others for themselves. They find their own notes with another filter. */
    public static function favourite(User $user, object $board, object $note): bool
    {
        return $user->id > 0 && (int) $note->state === 1 && self::view($user, $board) && !self::owns($user, $note);
    }

    /** If the board has a feed. Everybody can read a feed, so only a board that guests may see has one. */
    public static function feed(object $board): bool
    {
        return (int) $board->state === 1
            && (bool) (new Registry($board->params))->get('feed', 0)
            && \in_array((int) $board->access, array_map('intval', Access::getAuthorisedViewLevels(0)), true);
    }

    /** Members tell the moderators about a note of somebody else. Moderators act themselves. */
    public static function report(User $user, object $board, object $note): bool
    {
        return (int) $board->reports === 1
            && $user->id > 0
            && (int) $note->state === 1
            && self::view($user, $board)
            && !self::owns($user, $note)
            && !self::moderate($user, $board);
    }

    /** Only on a board where notes expire, and only for a note that is still there. A note with a day ends with that day. */
    public static function renew(User $user, object $board, object $note): bool
    {
        return (int) $board->lifetime > 0
            && (int) $note->state === 1
            && !($note->event_date && Extras::hasDays($board))
            && $note->publish_down
            && $note->publish_down > Factory::getDate()->toSql()
            && $note->publish_down <= Factory::getDate('+' . self::RENEW_DAYS . ' days')->toSql()
            && self::move($user, $board, $note);
    }

    /** A moderator can also refuse a note that waits. */
    public static function delete(User $user, object $board, object $note): bool
    {
        return self::view($user, $board)
            && (self::allowed($user, 'core.delete', $board)
                || (!(int) $note->state && self::allowed($user, 'core.edit.state', $board))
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
