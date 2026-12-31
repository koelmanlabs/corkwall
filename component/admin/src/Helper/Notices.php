<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;

\defined('_JEXEC') or die;

/** Notices in the inbox of uddeIM. Without uddeIM, only moderators and contact people hear something, by mail. */
final class Notices
{
    private const SENDER = 'CorkWall';

    /** A board where so many users may approve notes does not need to tell all of them. */
    private const MAX_MODERATORS = 100;

    /** Mails go one by one while the author waits for the page. */
    private const MAX_MAILS = 10;

    /** Notes of one author in 24 hours that a contact person hears about. */
    private const MAX_RELAYED = 10;

    /** @var array<string, Language> */
    private static array $languages = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Tells the author that a note is on the board now. */
    public function approved(object $board, object $note): void
    {
        $api      = Uddeim::getApi();
        $authorId = (int) $note->created_by;
        $userId   = (int) Factory::getApplication()->getIdentity()?->id;

        $this->relayed($board, $note);

        if (!$api) {
            return;
        }

        $this->seen($api, $userId, $note);

        if (!$authorId || $authorId === $userId || !$this->isOn('notice_approved')) {
            return;
        }

        Uddeim::guard(function () use ($api, $board, $note, $authorId): void {
            $language = $this->getLanguage($this->getUser($authorId));
            $api->sendNotice($authorId, self::SENDER, \sprintf($language->_('COM_CORKWALL_NOTICE_APPROVED'), $this->link($note), Uddeim::plain($board->title)));
        });
    }

    /** Tells the contact person that a note is on the board now: in uddeIM, or else by mail. */
    public function relayed(object $board, object $note): void
    {
        $id   = $note->contact === Contact::RELAY && Extras::tellsRelay($board) ? Contact::relayOf($board, $note)['user'] ?? 0 : 0;
        $user = $this->getUser($id);

        if (!$user || $user->block || $id === (int) $note->created_by || $id === (int) Factory::getApplication()->getIdentity()?->id || $this->isBusy((int) $note->created_by)) {
            return;
        }

        $language = $this->getLanguage($user);

        if ($api = Uddeim::getApi()) {
            Uddeim::guard(fn () => $api->sendNotice($id, self::SENDER, \sprintf($language->_('COM_CORKWALL_NOTICE_RELAY'), $this->link($note), Uddeim::plain($board->title))));

            return;
        }

        Mailer::send('relay', $user, $language, ['title' => Uddeim::noteTitle($note), 'board' => $board->title], ['link' => Uri::root() . Labels::pageLink($note)]);
    }

    /** Tells the contact person or the author that a member asks to see the private details of a note. */
    public function accessAsked(object $board, object $note, User $sender, string $message): void
    {
        $user = PrivateInfo::receiver($board, $note);
        $this->tellAccess('access', $user, $board, $note, ['user' => Mailer::nameOf($sender)], $message);
    }

    /** Tells a member that they can see the private details. The details are not in it, and neither is who decided. */
    public function accessGranted(object $board, object $note, int $userId): void
    {
        $this->tellAccess('granted', $this->getUser($userId), $board, $note);
    }

    /** In uddeIM, or else by mail. An answer to the mail goes to the site, so it does not tell who an anonymous author is. */
    private function tellAccess(string $type, ?User $user, object $board, object $note, array $words = [], string $message = ''): void
    {
        if (!$user || $user->block) {
            return;
        }

        $language = $this->getLanguage($user);
        $link     = Uri::root() . Labels::pageLink($note);

        if ($api = Uddeim::getApi()) {
            Uddeim::guard(fn () => $api->sendNotice((int) $user->id, self::SENDER, strtr($language->_('COM_CORKWALL_NOTICE_' . strtoupper($type)), [
                '%user%'  => Uddeim::plain($words['user'] ?? ''),
                '%note%'  => '[url=' . $link . ']' . Uddeim::plain(Uddeim::noteTitle($note)) . '[/url]',
                '%board%' => Uddeim::plain($board->title),
            ])));

            return;
        }

        if ($user->email) {
            Mailer::send($type, $user, $language, $words + ['title' => Uddeim::noteTitle($note), 'board' => $board->title], ['message' => $message, 'link' => $link]);
        }
    }

    /** An author who posts very many notes must not fill the inbox of a contact person. */
    private function isBusy(int $authorId): bool
    {
        $since = Factory::getDate('-1 day')->toSql();
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_notes'))
            ->where($this->db->quoteName('created_by') . ' = :author')
            ->where($this->db->quoteName('contact') . ' = ' . $this->db->quote(Contact::RELAY))
            ->where($this->db->quoteName('created') . ' > :since')
            ->bind(':author', $authorId, ParameterType::INTEGER)
            ->bind(':since', $since);

        return (int) $this->db->setQuery($query)->loadResult() > self::MAX_RELAYED;
    }

    /** A moderator deleted a note, so the notice about it needs no attention any more. */
    public function deleted(object $note): void
    {
        if ($api = Uddeim::getApi()) {
            $this->seen($api, (int) Factory::getApplication()->getIdentity()?->id, $note);
        }
    }

    /**
     * Tells authors that somebody else took their notes off the board. There is no link, because the notes are gone.
     * An author with more notes, such as a spammer, gets one notice for all of them.
     *
     * @param array<array{object, object}> $removed Boards with a note.
     */
    public function removed(array $removed): void
    {
        $api     = $this->isOn('notice_removed') ? Uddeim::getApi() : null;
        $userId  = (int) Factory::getApplication()->getIdentity()?->id;
        $authors = [];

        foreach ($removed as [$board, $note]) {
            $authors[(int) $note->created_by][] = [$board, $note];
        }

        unset($authors[0], $authors[$userId]);

        foreach ($api ? $authors : [] as $authorId => $items) {
            Uddeim::guard(function () use ($api, $authorId, $items): void {
                $user = $this->getUser($authorId);

                if (!$user || $user->block) {
                    return;
                }

                $language       = $this->getLanguage($user);
                [$board, $note] = $items[0];
                $text           = \count($items) > 1
                    ? \sprintf($language->_('COM_CORKWALL_NOTICE_REMOVED_MORE'), \count($items))
                    : \sprintf($language->_('COM_CORKWALL_NOTICE_REMOVED'), Uddeim::plain(Uddeim::noteTitle($note)), Uddeim::plain($board->title));
                $api->sendNotice($authorId, self::SENDER, $text);
            });
        }
    }

    /** Tells the moderators that a note waits. One unread notice for each board is enough. */
    public function waiting(object $board, object $note): void
    {
        if ($this->isOn('notice_waiting')) {
            $this->tellModerators($board, fn (Language $language): string => \sprintf(
                $language->_('COM_CORKWALL_NOTICE_WAITING'),
                Uddeim::plain($board->title),
                $this->link($note)
            ), $this->stillWaits(...), fn () => $this->mailModerators($board, $note, 'waiting', $this->countWaiting(...)));
        }
    }

    /** Tells the moderators that a member reported a note. One unread notice for each board is enough: the board lists all of them. */
    public function reported(object $board, object $note, string $name): void
    {
        if ($this->isOn('notice_reported')) {
            $this->tellModerators($board, fn (Language $language): string => \sprintf(
                $language->_('COM_CORKWALL_NOTICE_REPORTED'),
                Uddeim::plain($name),
                Uddeim::plain($board->title),
                $this->link($note)
            ), $this->stillReported(...), fn () => $this->mailModerators($board, $note, 'reported', $this->countReported(...)));
        }
    }

    /** The moderator dealt with the reports of a note. */
    public function handled(object $note): void
    {
        $api = Uddeim::getApi();

        if ($api) {
            $this->seen($api, (int) Factory::getApplication()->getIdentity()?->id, $note);
        }
    }

    private function tellModerators(object $board, callable $write, \Closure $isUseful, \Closure $mail): void
    {
        $api = Uddeim::getApi();

        if (!$api) {
            $mail();

            return;
        }

        Uddeim::guard(function () use ($api, $board, $write, $isUseful): void {
            $texts = [];

            foreach ($this->getModerators($board) as $user) {
                $texts[$write($this->getLanguage($user))][] = (int) $user->id;
            }

            $once = 'com_corkwall&view=board&id=' . (int) $board->id . '&noteid=';

            foreach ($texts as $text => $userIds) {
                $api->sendNotices($userIds, self::SENDER, (string) $text, 0, 0, $once, $isUseful);
            }
        });
    }

    /**
     * Without uddeIM, moderators get a mail. There is no second one if another note came in the last day that they did not look at yet.
     *
     * @param \Closure $count Counts the notes on a board that need a moderator, and came since a date.
     */
    private function mailModerators(object $board, object $note, string $type, \Closure $count): void
    {
        if ($count((int) $board->id, (int) $note->id, Factory::getDate('-1 day')->toSql())) {
            return;
        }

        $userId = (int) Factory::getApplication()->getIdentity()?->id;
        $words  = ['title' => Uddeim::noteTitle($note), 'board' => $board->title];

        foreach (\array_slice(array_filter($this->getModerators($board), static fn (User $user): bool => $user->email && (int) $user->id !== $userId), 0, self::MAX_MAILS) as $user) {
            Mailer::send($type, $user, $this->getLanguage($user), $words, ['link' => Uri::root() . Labels::pageLink($note)]);
        }
    }

    /** Other notes on this board that wait for approval. */
    private function countWaiting(int $boardId, int $noteId, string $since): int
    {
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_notes'))
            ->where($this->db->quoteName('board_id') . ' = ' . $boardId)
            ->where($this->db->quoteName('id') . ' <> ' . $noteId)
            ->where($this->db->quoteName('state') . ' = 0')
            ->where($this->db->quoteName('created') . ' > :since')
            ->bind(':since', $since);

        return (int) $this->db->setQuery($query)->loadResult();
    }

    /** Open reports on this board, without the one that is being told about. */
    private function countReported(int $boardId, int $noteId, string $since): int
    {
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_reports', 'r'))
            ->join('INNER', $this->db->quoteName('#__corkwall_notes', 'a'), $this->db->quoteName('a.id') . ' = ' . $this->db->quoteName('r.note_id'))
            ->where($this->db->quoteName('a.board_id') . ' = ' . $boardId)
            ->where($this->db->quoteName('r.handled') . ' = 0')
            ->where($this->db->quoteName('r.created') . ' > :since')
            ->bind(':since', $since);

        return max(0, (int) $this->db->setQuery($query)->loadResult() - 1);
    }

    /** Tells an author that a note disappears soon. The same notice is never sent twice, because uddeIM compares the text. */
    public function expires(object $api, object $board, object $note): bool
    {
        $user = $this->getUser((int) $note->created_by);

        // The author needs to be able to do something about it.
        if (!$user || $user->block || !Permissions::renew($user, $board, $note)) {
            return false;
        }

        $language = $this->getLanguage($user);
        $date     = Factory::getDate($note->publish_down);
        $date->setTimezone($user->getTimezone());
        $text = \sprintf(
            $language->_('COM_CORKWALL_NOTICE_EXPIRES'),
            $this->link($note),
            Uddeim::plain($board->title),
            $date->format($language->_('DATE_FORMAT_LC4'), true)
        );

        // An unread notice disappears together with the note.
        return $api->sendNotice((int) $user->id, self::SENDER, $text, 0, 24 * Permissions::RENEW_DAYS);
    }

    public function isOn(string $option): bool
    {
        return (bool) ComponentHelper::getParams('com_corkwall')->get($option, 1);
    }

    private function seen(object $api, int $userId, object $note): void
    {
        if ($userId) {
            Uddeim::guard(static fn () => $api->markNoticesAsRead($userId, self::SENDER, ['&noteid=' . (int) $note->id . '#']));
        }
    }

    /** An unread notice about a note that was approved or deleted must not hold back a new one. */
    private function stillWaits(string $text): bool
    {
        if (!preg_match('/&noteid=(\d+)#/', $text, $match)) {
            return false;
        }

        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_notes'))
            ->where($this->db->quoteName('id') . ' = ' . (int) $match[1])
            ->where($this->db->quoteName('state') . ' = 0');

        return (bool) $this->db->setQuery($query)->loadResult();
    }

    private function stillReported(string $text): bool
    {
        return preg_match('/&noteid=(\d+)#/', $text, $match) && (new Reports($this->db))->isOpen((int) $match[1]);
    }

    /** @return User[] */
    private function getModerators(object $board): array
    {
        $db     = $this->db;
        $asset  = 'com_corkwall.board.' . (int) $board->id;
        $groups = array_filter(
            $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__usergroups')))->loadColumn(),
            static fn ($id): bool => Access::checkGroup((int) $id, 'core.edit.state', $asset) || Access::checkGroup((int) $id, 'core.admin')
        );

        if (!$groups) {
            return [];
        }

        $query = $db->getQuery(true)
            ->select('DISTINCT ' . $db->quoteName('u.id'))
            ->from($db->quoteName('#__users', 'u'))
            ->join('INNER', $db->quoteName('#__user_usergroup_map', 'm'), $db->quoteName('m.user_id') . ' = ' . $db->quoteName('u.id'))
            ->where($db->quoteName('u.block') . ' = 0')
            ->whereIn($db->quoteName('m.group_id'), array_map('intval', $groups))
            ->order($db->quoteName('u.id'));
        $users = array_filter(array_map(
            fn ($id): ?User => $this->getUser((int) $id),
            $db->setQuery($query, 0, self::MAX_MODERATORS)->loadColumn()
        ));

        // A user can be in another group that is not allowed to do this.
        return array_filter($users, static fn (User $user): bool => Permissions::moderate($user, $board));
    }

    private function getUser(int $id): ?User
    {
        $user = $id ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($id) : null;

        return $user?->id ? $user : null;
    }

    /** The language of the receiver, not of the user who does something. */
    public function getLanguage(?User $user): Language
    {
        return self::language(($user?->getParam('language') ?: '') ?: ComponentHelper::getParams('com_languages')->get('site', 'en-GB'));
    }

    /** A language with the texts of the site, also in the administrator. */
    public static function language(string $tag): Language
    {
        if (!isset(self::$languages[$tag])) {
            self::$languages[$tag] = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            self::$languages[$tag]->load('com_corkwall', JPATH_SITE . '/components/com_corkwall');
        }

        return self::$languages[$tag];
    }

    private function link(object $note): string
    {
        return '[url=' . Uri::root() . Uddeim::getNoteLink($note) . ']' . Uddeim::plain(Uddeim::noteTitle($note)) . '[/url]';
    }
}
