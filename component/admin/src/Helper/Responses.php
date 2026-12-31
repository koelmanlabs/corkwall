<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Members who are interested in a note, and their mail to whoever answers for it. The message itself is not stored.
 * The sender never hears who the receiver is, unless the receiver answers.
 */
final class Responses
{
    public const MAX_LENGTH = 1000;

    /** For each member in 24 hours, on all boards together. */
    public const MAX_PER_DAY = 10;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public static function isOn(object $board): bool
    {
        return (bool) (new Registry($board->params))->get('respond', 0);
    }

    /** The ID of the user who receives the mail: the contact person, or the author. 0 if there is nobody with an account. */
    public static function receiverId(object $board, object $note): int
    {
        return $note->contact === Contact::RELAY ? Contact::relayOf($board, $note)['user'] ?? 0 : (int) $note->created_by;
    }

    /** The receiver, or null if this account cannot receive mail. */
    public static function receiver(object $board, object $note): ?User
    {
        $id   = self::receiverId($board, $note);
        $user = $id ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($id) : null;

        return $user && $user->id && !$user->block && $user->email ? $user : null;
    }

    /** Remembers that this user responds. Returns false if the user did so before, and null if the user responded too often today. */
    public function add(int $noteId, int $userId): ?bool
    {
        $row = (object) ['note_id' => $noteId, 'user_id' => $userId, 'created' => Factory::getDate()->toSql()];

        $this->db->transactionStart();

        try {
            // Responses of one user at the same moment wait for each other, so all of them count.
            $user = $this->db->getQuery(true)
                ->select($this->db->quoteName('id'))
                ->from($this->db->quoteName('#__users'))
                ->where($this->db->quoteName('id') . ' = ' . $userId);
            $this->db->setQuery($user . ' FOR UPDATE')->loadResult();

            $added = match (true) {
                (bool) $this->getAnswered([$noteId], $userId) => false,
                $this->isLimitReached($userId)                => null,
                default                                       => $this->db->insertObject('#__corkwall_responses', $row),
            };
            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }

        return $added;
    }

    /** Sends the mail, or forgets the response if that fails, so the user can try again. */
    public function send(object $board, object $note, User $sender, User $receiver, string $message): bool
    {
        try {
            $isSent = $this->mail($board, $note, $sender, $receiver, $message);
        } catch (\Throwable $e) {
            $isSent = false;
            Log::add('CorkWall, mail: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');
        }

        if (!$isSent) {
            $noteId = (int) $note->id;
            $userId = (int) $sender->id;
            $query  = $this->db->getQuery(true)
                ->delete($this->db->quoteName('#__corkwall_responses'))
                ->where($this->db->quoteName('note_id') . ' = :note')
                ->where($this->db->quoteName('user_id') . ' = :user')
                ->bind(':note', $noteId, ParameterType::INTEGER)
                ->bind(':user', $userId, ParameterType::INTEGER);
            $this->db->setQuery($query)->execute();
        }

        return $isSent;
    }

    private function mail(object $board, object $note, User $sender, User $receiver, string $message): bool
    {
        $language = (new Notices($this->db))->getLanguage($receiver);
        $name     = self::line(Reports::nameField() === 'u.username' ? $sender->username : $sender->name);
        $title    = self::line(Uddeim::title($note->text));
        $way      = match ($note->contact) {
            Contact::RELAY     => 'RELAY',
            Contact::ANONYMOUS => 'ANONYMOUS',
            default            => 'AUTHOR',
        };
        $text = implode("\n\n", [
            \sprintf($language->_('COM_CORKWALL_MAIL_INTRO_' . ($way === 'RELAY' ? 'RELAY' : 'AUTHOR')), $name, $title, self::line($board->title)),
            '> ' . str_replace("\n", "\n> ", $message),
            \sprintf($language->_('COM_CORKWALL_MAIL_ANSWER_' . $way), $name, $sender->email),
            Uri::root() . Uddeim::getNoteLink($note),
        ]);

        $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
        $mailer->addRecipient($receiver->email);
        $mailer->setSubject(\sprintf($language->_('COM_CORKWALL_MAIL_SUBJECT'), $title));
        $mailer->setBody($text);

        // An automatic answer, such as one for a holiday, must not tell the sender who an anonymous author is. It goes to the site.
        if ($way !== 'ANONYMOUS') {
            $mailer->addReplyTo($sender->email, $name);
        }

        return $mailer->send() === true;
    }

    /** The message as the user typed it, without control characters, or an empty string. */
    public static function clean(string $message): string
    {
        $message = str_replace(["\r\n", "\r"], "\n", mb_scrub($message, 'UTF-8'));

        return mb_substr(trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $message)), 0, self::MAX_LENGTH);
    }

    /** To which of these notes the user responded, as a list of IDs. */
    public function getAnswered(array $noteIds, int $userId): array
    {
        if (!$noteIds || $userId < 1) {
            return [];
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('note_id'))
            ->from($this->db->quoteName('#__corkwall_responses'))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->whereIn($this->db->quoteName('note_id'), array_map('intval', $noteIds))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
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
            ->delete($this->db->quoteName('#__corkwall_responses'))
            ->where($this->db->quoteName($field) . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }

    private function isLimitReached(int $userId): bool
    {
        $since = Factory::getDate('-1 day')->toSql();
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_responses'))
            ->where($this->db->quoteName('user_id') . ' = :user')
            ->where($this->db->quoteName('created') . ' > :since')
            ->bind(':user', $userId, ParameterType::INTEGER)
            ->bind(':since', $since);

        return (int) $this->db->setQuery($query)->loadResult() >= self::MAX_PER_DAY;
    }

    private static function line(string $text): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
    }
}
