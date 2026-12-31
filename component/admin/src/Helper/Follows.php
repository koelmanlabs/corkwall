<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;

\defined('_JEXEC') or die;

/** Members who follow a board receive one mail with the new notes of all their boards, each day or each week. */
final class Follows
{
    /** How often a member can choose to receive mail, in days. */
    public const PERIODS = [1, 7];

    /** For each run of the scheduled task. The task continues with the others right after that. */
    private const MAX_USERS = 100;

    /** After so many mails that fail one after another, the mail server is probably down. */
    private const MAX_FAILURES = 5;

    /** Notes of one board in a mail. */
    private const MAX_NOTES = 10;

    /** The task does not start at exactly the same time each day. */
    private const SLACK_HOURS = 2;

    /** @var array<int, ?BoardTable> */
    private array $boards = [];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public static function isOn(object $board): bool
    {
        return (bool) (new Registry($board->params))->get('follow', 0);
    }

    /** How this user follows a board: an object with days, topic and region, or null. */
    public function get(int $boardId, int $userId): ?object
    {
        $query = $this->db->getQuery(true)
            ->select('*')
            ->from($this->db->quoteName('#__corkwall_follows'));

        return $userId > 0 ? $this->db->setQuery($this->only($query, $boardId, $userId))->loadObject() : null;
    }

    /** Starts to follow a board, or changes how. A member who changes something does not miss notes. */
    public function save(object $board, int $userId, int $days, string $topic, string $region): void
    {
        $now    = Factory::getDate()->toSql();
        $old    = $this->get((int) $board->id, $userId);
        $follow = (object) [
            'board_id' => (int) $board->id,
            'user_id'  => $userId,
            'days'     => \in_array($days, self::PERIODS, true) ? $days : max(self::PERIODS),
            'topic'    => \in_array($topic, $board->getTopics(), true) ? $topic : '',
            'region'   => \in_array($region, $board->getRegions(), true) ? $region : '',
            'since'    => $old->since ?? $now,
            'tried'    => $old->tried ?? $now,
        ];

        if ($old) {
            $this->db->updateObject('#__corkwall_follows', $follow, ['board_id', 'user_id']);

            return;
        }

        try {
            $this->db->insertObject('#__corkwall_follows', $follow);
        } catch (\RuntimeException $e) {
            // The same form can arrive twice at the same moment.
            if (!$this->get((int) $board->id, $userId)) {
                throw $e;
            }
        }
    }

    public function stop(int $boardId, int $userId): void
    {
        $this->db->setQuery($this->only($this->db->getQuery(true)->delete($this->db->quoteName('#__corkwall_follows')), $boardId, $userId))->execute();
    }

    public function deleteForBoard(int $boardId): void
    {
        $this->delete('board_id', $boardId);
    }

    public function deleteForUser(int $userId): void
    {
        $this->delete('user_id', $userId);
    }

    /** Proves that a link to stop comes from a mail to this user, so it also works without logging in. */
    public static function key(int $boardId, int $userId): string
    {
        return hash_hmac('sha256', 'com_corkwall.follow.' . $boardId . '.' . $userId, (string) Factory::getApplication()->get('secret'));
    }

    /**
     * Sends the mails that are due.
     *
     * @return array{int, int, bool} How many mails were sent, how many failed, and if there are more to send now.
     */
    public function send(): array
    {
        $users    = $this->getDueUsers();
        $more     = \count($users) > self::MAX_USERS;
        $sent     = 0;
        $failed   = 0;
        $inARow   = 0;

        foreach (\array_slice($users, 0, self::MAX_USERS) as $userId) {
            $result = $this->sendTo((int) $userId);

            if ($result === null) {
                continue;
            }

            $sent   += (int) $result;
            $failed += (int) !$result;
            $inARow  = $result ? 0 : $inARow + 1;

            if ($inARow >= self::MAX_FAILURES) {
                return [$sent, $failed, false];
            }
        }

        return [$sent, $failed, $more];
    }

    /** Whether the mail was sent, or null if there is nothing to tell. */
    private function sendTo(int $userId): ?bool
    {
        // A note that is being stored at this moment goes with the next mail.
        $until   = Factory::getDate('-1 minute')->toSql();
        $user    = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($userId);
        $follows = $this->getDue($userId);
        $parts   = [];

        // Another mail can have the same notes if two tasks run at the same time, so this comes before sending.
        foreach ($follows as $follow) {
            $this->mark($follow, ['tried' => Factory::getDate()->toSql()]);
        }

        foreach ($follows as $follow) {
            $board = $this->getBoard((int) $follow->board_id);

            // Without access now, the member hears nothing, also not later about this time.
            if ($board && $user->id && !$user->block && !$user->activation && $user->email && Permissions::view($user, $board)) {
                [$notes, $total] = $this->getNotes($board, $follow, $until);

                if ($notes) {
                    $parts[] = [$board, $notes, $total];
                }
            }
        }

        $isSent = $parts ? $this->mail($user, $parts) : null;

        // After a failure, the next mail also has these notes.
        foreach ($isSent === false ? [] : $follows as $follow) {
            $this->mark($follow, ['since' => $until]);
        }

        return $isSent;
    }

    /** @param array<array{object, object[], int}> $parts Each board with its new notes, and how many there are. */
    private function mail(User $user, array $parts): bool
    {
        $language = (new Notices($this->db))->getLanguage($user);
        $titles   = array_map(static fn (array $part): string => Mailer::line($part[0]->title), $parts);
        $text     = [];
        $stop     = [];

        foreach ($parts as $i => [$board, $notes, $total]) {
            $url    = Uri::root() . 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id;
            $text[] = $titles[$i] . "\n" . str_repeat('-', min(60, mb_strlen($titles[$i])));

            foreach ($notes as $note) {
                $text[] = $this->describe($note, $board, $language) . "\n" . Uri::root() . Uddeim::getNoteLink($note);
            }

            if ($total > \count($notes)) {
                $text[] = \sprintf($language->_('COM_CORKWALL_MAIL_FOLLOW_MORE'), $total - \count($notes)) . "\n" . $url;
            }

            $stop[] = $titles[$i] . ': ' . Uri::root() . 'index.php?option=com_corkwall&view=follow&id=' . (int) $board->id . '&user=' . (int) $user->id . '&key=' . self::key((int) $board->id, (int) $user->id);
        }

        $text[] = '--';
        $text[] = $language->_('COM_CORKWALL_MAIL_FOLLOW_STOP') . "\n" . implode("\n", $stop);

        return Mailer::send($user, mb_strimwidth(\sprintf($language->_('COM_CORKWALL_MAIL_FOLLOW_SUBJECT'), implode(', ', $titles)), 0, 120, '…'), implode("\n\n", $text));
    }

    /** A note in one line. No names or phone numbers: a mail stays when the note is gone. */
    private function describe(object $note, object $board, Language $language): string
    {
        $day = (int) $board->events === 1 && $note->event_date
            ? Factory::getDate($note->event_date)->format($language->_('DATE_FORMAT_LC4')) . ($note->event_time === '' ? '' : ' ' . $note->event_time) . ': ' : '';

        return '* ' . $day . Mailer::line(Uddeim::noteTitle($note));
    }

    /** The new notes that this member wants to hear about, and how many there are. */
    private function getNotes(object $board, object $follow, string $until): array
    {
        $db      = $this->db;
        $now     = Factory::getDate()->toSql();
        $boardId = (int) $board->id;
        $userId  = (int) $follow->user_id;
        $query   = $db->getQuery(true)
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :board')
            ->where($db->quoteName('state') . ' = 1')
            ->where($db->quoteName('created_by') . ' <> :user')
            ->where($db->quoteName('posted') . ' > :since')
            ->where($db->quoteName('posted') . ' <= :until')
            ->where('(' . $db->quoteName('publish_down') . ' IS NULL OR ' . $db->quoteName('publish_down') . ' > :now)')
            ->bind(':board', $boardId, ParameterType::INTEGER)
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':since', $follow->since)
            ->bind(':until', $until)
            ->bind(':now', $now);

        if (Extras::canFulfil($board)) {
            $query->where($db->quoteName('fulfilled') . ' = 0');
        }

        // If the administrator removed the topic or neighbourhood, the member hears about all notes instead of none.
        if ($follow->topic !== '' && \in_array($follow->topic, $board->getTopics(), true)) {
            $query->where($db->quoteName('topic') . ' = :topic')->bind(':topic', $follow->topic);
        }

        if ($follow->region !== '' && \in_array($follow->region, $board->getRegions(), true)) {
            $query->where($db->quoteName('region') . " IN (:region, '')")->bind(':region', $follow->region);
        }

        $total = (int) $db->setQuery((clone $query)->select('COUNT(*)'))->loadResult();
        $query->select('*')->order((int) $board->events === 1
            ? [$db->quoteName('event_date'), $db->quoteName('event_time'), $db->quoteName('id')]
            : [$db->quoteName('posted') . ' DESC', $db->quoteName('id') . ' DESC']);

        return [$total ? $db->setQuery($query, 0, self::MAX_NOTES)->loadObjectList() : [], $total];
    }

    /** The members with a mail that is due, who waited longest first. One more than a run can have. */
    private function getDueUsers(): array
    {
        $user  = $this->db->quoteName('user_id');
        $query = $this->dueQuery()
            ->select($user)
            ->group($user)
            ->order('MIN(' . $this->db->quoteName('tried') . '), ' . $user);

        return $this->db->setQuery($query, 0, self::MAX_USERS + 1)->loadColumn();
    }

    private function getDue(int $userId): array
    {
        $query = $this->dueQuery()->select('*')
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->order($this->db->quoteName('board_id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $this->db->setQuery($query)->loadObjectList();
    }

    /** After a failure, "tried" is newer than "since", and the next attempt is a day later. */
    private function dueQuery(): DatabaseQuery
    {
        $db    = $this->db;
        $query = $db->getQuery(true)->from($db->quoteName('#__corkwall_follows'));
        $due   = [];

        foreach (self::PERIODS as $days) {
            $due[] = '(' . $db->quoteName('days') . ' = ' . $days . ' AND ' . $db->quoteName('since') . ' <= ' . $db->quote($this->ago($days)) . ')';
        }

        return $query->where('(' . implode(' OR ', $due) . ')')->where($db->quoteName('tried') . ' <= ' . $db->quote($this->ago(1)));
    }

    private function ago(int $days): string
    {
        return Factory::getDate('-' . ($days * 24 - self::SLACK_HOURS) . ' hours')->toSql();
    }

    private function mark(object $follow, array $values): void
    {
        $query = $this->db->getQuery(true)->update($this->db->quoteName('#__corkwall_follows'));

        foreach ($values as $field => $value) {
            $query->set($this->db->quoteName($field) . ' = ' . $this->db->quote($value));
        }

        $this->db->setQuery($this->only($query, (int) $follow->board_id, (int) $follow->user_id))->execute();
    }

    /** The board as visitors have it, or null if nobody can follow it now. */
    private function getBoard(int $id): ?BoardTable
    {
        if (!\array_key_exists($id, $this->boards)) {
            $board             = new BoardTable($this->db);
            $this->boards[$id] = $board->open($id) && self::isOn($board) ? $board : null;
        }

        return $this->boards[$id];
    }

    private function only(DatabaseQuery $query, int $boardId, int $userId): DatabaseQuery
    {
        return $query->where($this->db->quoteName('board_id') . ' = ' . $boardId)->where($this->db->quoteName('user_id') . ' = ' . $userId);
    }

    private function delete(string $field, int $id): void
    {
        $this->db->setQuery($this->db->getQuery(true)->delete($this->db->quoteName('#__corkwall_follows'))->where($this->db->quoteName($field) . ' = ' . $id))->execute();
    }
}
