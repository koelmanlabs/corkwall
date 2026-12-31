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
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** Mail in plain text, from the address of the site. A fault in the mail must never break the board. */
final class Mailer
{
    /** Without a sender, an answer goes to the site. */
    public static function send(User $receiver, string $subject, string $text, ?User $sender = null, string $senderName = ''): bool
    {
        try {
            $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
            $mailer->addRecipient($receiver->email);
            $mailer->setSubject($subject);
            $mailer->setBody($text);

            if ($sender) {
                $mailer->addReplyTo($sender->email, $senderName);
            }

            return $mailer->send() === true;
        } catch (\Throwable $e) {
            Log::add('CorkWall, mail: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return false;
        }
    }

    /** One line without control characters, for the subject and names. */
    public static function line(string $text): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
    }
}
