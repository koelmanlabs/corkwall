<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * The texts of the mails, for each language. The database only has what an administrator changed on the page "Mail templates".
 * The others come from the language files: COM_CORKWALL_MAIL_<TYPE>_<FIELD>.
 */
final class MailTexts
{
    /** The kinds of mail, with the words that a text can have between percent signs. */
    public const TYPES = [
        'response'  => ['you', 'user', 'email', 'title', 'board', 'site'],
        // The contact person must not read here who the anonymous author is, so there is no word for it.
        'middle'    => ['you', 'user', 'email', 'title', 'board', 'site'],
        // Without the name of the receiver, who could otherwise pass it on by accident.
        'anonymous' => ['user', 'email', 'title', 'board', 'site'],
        // For the contact person or the author, so also without the name of the receiver.
        'access'    => ['user', 'title', 'board', 'site'],
        // The author can be anonymous, so there is no word for who gave the access.
        'granted'   => ['you', 'title', 'board', 'site'],
        'relay'     => ['you', 'title', 'board', 'site'],
        'follow'    => ['you', 'board', 'site'],
        'waiting'   => ['you', 'title', 'board', 'site'],
        'reported'  => ['you', 'title', 'board', 'site'],
    ];

    /** The fields with their maximum length. */
    public const FIELDS = ['subject' => 255, 'intro' => 5000, 'outro' => 5000, 'button' => 100];

    /** These are one line, and cannot be empty. */
    public const ONE_LINE = ['subject', 'button'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /** Who may change the options may also change the mails. */
    public static function mayEdit(User $user): bool
    {
        return $user->authorise('core.admin', 'com_corkwall') || $user->authorise('core.options', 'com_corkwall');
    }

    /** The mail about new notes has a link for each note, so it has no button. */
    public static function fields(string $type): array
    {
        return array_values(array_diff(array_keys(self::FIELDS), $type === 'follow' ? ['button'] : []));
    }

    /** @return array<string, string> The languages of the site, as tag => name. */
    public static function languages(): array
    {
        return array_map(static fn (array $language): string => $language['nativeName'] ?? $language['name'], LanguageHelper::getKnownLanguages(JPATH_SITE));
    }

    public static function defaults(string $type, Language $language): array
    {
        $texts = [];

        foreach (self::fields($type) as $field) {
            $key           = 'COM_CORKWALL_MAIL_' . strtoupper($type . '_' . $field);
            $texts[$field] = $language->hasKey($key) ? $language->_($key) : '';
        }

        return $texts + ['button' => ''];
    }

    /** What the administrator changed. */
    public function own(string $type, string $tag): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(array_keys(self::FIELDS)))
            ->from($this->db->quoteName('#__corkwall_mails'))
            ->where($this->db->quoteName('type') . ' = :type')
            ->where($this->db->quoteName('language') . ' = :language')
            ->bind(':type', $type)
            ->bind(':language', $tag);

        return array_filter($this->db->setQuery($query)->loadAssoc() ?: [], 'is_string');
    }

    public function get(string $type, Language $language): array
    {
        return array_merge(self::defaults($type, $language), $this->own($type, $language->getTag()));
    }

    /** What a form sent, as texts that a mail can have. */
    public static function clean(string $type, array $texts, Language $language): array
    {
        $result = self::defaults($type, $language);

        foreach (self::fields($type) as $field) {
            $text = mb_scrub(\is_string($texts[$field] ?? null) ? $texts[$field] : '', 'UTF-8');
            $text = \in_array($field, self::ONE_LINE, true)
                ? Mailer::line($text)
                : trim((string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', str_replace(["\r\n", "\r"], "\n", $text)));

            if ($text !== '' || !\in_array($field, self::ONE_LINE, true)) {
                $result[$field] = mb_substr($text, 0, self::FIELDS[$field]);
            }
        }

        return $result;
    }

    /** Keeps only what differs, so that a better standard text in a new version also arrives. */
    public function save(string $type, Language $language, array $texts): void
    {
        $own = array_diff_assoc(self::clean($type, $texts, $language), self::defaults($type, $language));

        $this->db->transactionStart();

        try {
            $this->reset($type, $language->getTag());

            if ($own) {
                $row = (object) (['type' => $type, 'language' => $language->getTag()] + $own);
                $this->db->insertObject('#__corkwall_mails', $row);
            }

            $this->db->transactionCommit();
        } catch (\Throwable $e) {
            $this->db->transactionRollback();

            throw $e;
        }
    }

    public function reset(string $type, string $tag): void
    {
        $query = $this->db->getQuery(true)
            ->delete($this->db->quoteName('#__corkwall_mails'))
            ->where($this->db->quoteName('type') . ' = :type')
            ->where($this->db->quoteName('language') . ' = :language')
            ->bind(':type', $type)
            ->bind(':language', $tag);
        $this->db->setQuery($query)->execute();
    }

    /** @return array<string, true> The kinds of mail with an own text in this language. */
    public function changed(string $tag): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('type'))
            ->from($this->db->quoteName('#__corkwall_mails'))
            ->where($this->db->quoteName('language') . ' = :language')
            ->bind(':language', $tag);

        return array_fill_keys($this->db->setQuery($query)->loadColumn(), true);
    }
}
