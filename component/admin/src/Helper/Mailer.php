<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use PHPMailer\PHPMailer\PHPMailer;

\defined('_JEXEC') or die;

/** Mail from the address of the site, in the house style and in plain text. A fault in the mail must never break the board. */
final class Mailer
{
    private const LOGO = 'corkwall-logo';

    /** @var array<string, array> The texts for a type and language. A task sends many mails after each other. */
    private static array $texts = [];

    /**
     * Without a sender, an answer goes to the site.
     *
     * @param string               $type    One of MailTexts::TYPES.
     * @param array<string, string> $words  Values for the words of this type. The site and the receiver are added here.
     * @param array                $content The part between the texts, see compose().
     */
    public static function send(string $type, User $receiver, Language $language, array $words, array $content, ?User $sender = null, string $senderName = ''): bool
    {
        try {
            $texts = self::$texts[$type . $language->getTag()] ??= (new MailTexts(Factory::getContainer()->get(DatabaseInterface::class)))->get($type, $language);

            return self::deliver($receiver, self::compose($type, $texts, $receiver, $language, $words, $content), $sender, $senderName);
        } catch (\Throwable $e) {
            Log::add('CorkWall, mail: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return false;
        }
    }

    /** @param array $mail From compose(). */
    public static function deliver(User $receiver, array $mail, ?User $sender = null, string $senderName = ''): bool
    {
        $mailer = Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer();
        $mailer->addRecipient($receiver->email);
        $mailer->setSubject($mail['subject']);

        if ($mail['html'] !== '' && $mailer instanceof PHPMailer) {
            if ($mail['logo']) {
                $mailer->addStringEmbeddedImage($mail['logo']['data'], self::LOGO, 'logo.' . $mail['logo']['extension'], 'base64', $mail['logo']['type']);
            }

            $mailer->isHtml(true);
            $mailer->setBody($mail['html']);
            $mailer->AltBody = MailHelper::cleanText($mail['text']);
        } else {
            $mailer->setBody($mail['text']);
        }

        if ($sender) {
            $mailer->addReplyTo($sender->email, $senderName);
        }

        return $mailer->send() === true;
    }

    /**
     * Makes the mail in both forms.
     *
     * @param array $content Each part is optional: message (what a member wrote), link (for the button), boards (a list with title, url,
     *                       notes as [text, url], and more as [text, url] or null), and stop (a list of [title, url]).
     *
     * @return array{subject: string, text: string, html: string, logo: ?array} The HTML is empty if the options say so.
     */
    public static function compose(string $type, array $texts, User $receiver, Language $language, array $words, array $content): array
    {
        $brand  = Brand::forMail();
        $words += ['you' => self::nameOf($receiver), 'site' => $brand['name']];
        $values = [];

        foreach (MailTexts::TYPES[$type] as $word) {
            $values['%' . $word . '%'] = self::line($words[$word] ?? '');
        }

        // In one go, so that a word in the title of a note stays as it is.
        $texts    = array_map(static fn (string $text): string => strtr($text, $values), $texts);
        $content += ['message' => '', 'link' => '', 'boards' => [], 'stop' => []];
        $subject  = mb_strimwidth(self::line($texts['subject']), 0, 120, '…');
        $data     = ['subject' => $subject, 'stopText' => $language->_('COM_CORKWALL_MAIL_FOLLOW_STOP')] + $texts + $content;
        $logo     = self::isHtml() ? Brand::logoForMail() : null;
        $html     = self::isHtml() ? self::render($data + [
            'brand'     => $brand,
            'logo'      => $logo ? ['url' => 'cid:' . self::LOGO, 'width' => $logo['width'], 'height' => $logo['height']] : null,
            'language'  => $language->getTag(),
            'direction' => $language->isRtl() ? 'rtl' : 'ltr',
        ]) : '';

        return ['subject' => $subject, 'text' => self::plain($data), 'html' => $html, 'logo' => $logo];
    }

    /** The mail with made-up words, for the administrator who changes the texts. */
    public static function example(string $type, array $texts, User $receiver, Language $language): array
    {
        $get     = static fn (string $name): string => $language->_('COM_CORKWALL_MAIL_EXAMPLE_' . $name);
        $words   = ['user' => $get('USER'), 'email' => 'robin@example.com', 'title' => $get('TITLE'), 'board' => $get('BOARD')];
        $url     = Uri::root();
        $content = match ($type) {
            'follow' => [
                'boards' => [['title' => $get('BOARD'), 'url' => $url, 'notes' => [[$get('TITLE'), $url], [$get('TITLE_2'), $url]], 'more' => null]],
                'stop'   => [[$get('BOARD'), $url]],
            ],
            'response', 'middle', 'anonymous', 'access' => ['message' => $get('MESSAGE'), 'link' => $url],
            default                           => ['link' => $url],
        };

        return self::compose($type, $texts, $receiver, $language, $words, $content);
    }

    /** The HTML for on a page, where the logo cannot come from the mail itself. */
    public static function forPage(array $mail): string
    {
        return $mail['logo']
            ? str_replace('cid:' . self::LOGO, 'data:' . $mail['logo']['type'] . ';base64,' . base64_encode($mail['logo']['data']), $mail['html'])
            : $mail['html'];
    }

    public static function isHtml(): bool
    {
        return (bool) ComponentHelper::getParams('com_corkwall')->get('mail_html', 1);
    }

    /** The name that this site shows of a member. */
    public static function nameOf(User $user): string
    {
        return self::line((string) (Reports::nameField() === 'u.username' ? $user->username : $user->name));
    }

    /** One line without control characters, for the subject and names. */
    public static function line(string $text): string
    {
        return trim((string) preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text));
    }

    private static function plain(array $data): string
    {
        $text = [$data['intro'], $data['message'] === '' ? '' : '> ' . str_replace("\n", "\n> ", $data['message'])];

        foreach ($data['boards'] as $board) {
            $text[] = $board['title'] . "\n" . str_repeat('-', min(60, mb_strlen($board['title'])));

            foreach ($board['notes'] as [$title, $url]) {
                $text[] = '* ' . $title . "\n" . $url;
            }

            $text[] = $board['more'] ? implode("\n", $board['more']) : '';
        }

        $text[] = $data['outro'];
        $text[] = $data['link'];

        if ($data['stop']) {
            $text[] = '--';
            $text[] = $data['stopText'] . "\n" . implode("\n", array_map(static fn (array $stop): string => $stop[0] . ': ' . $stop[1], $data['stop']));
        }

        return implode("\n\n", array_filter($text, static fn (string $part): bool => $part !== ''));
    }

    /** The layout can have an override in the template of the site. The administrator and tasks do not look there by themselves. */
    private static function render(array $data): string
    {
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['template', 'parent']))
            ->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('home') . ' = ' . $db->quote('1'));
        $layout = new FileLayout('corkwall.mail', null, ['component' => 'com_corkwall', 'client' => 0]);

        // The last one comes first.
        foreach (array_reverse(array_filter($db->setQuery($query)->loadRow() ?: [])) as $template) {
            $layout->addIncludePath(JPATH_SITE . '/templates/' . basename($template) . '/html/layouts/com_corkwall');
        }

        return trim($layout->render($data + ['root' => Uri::root()]));
    }
}
