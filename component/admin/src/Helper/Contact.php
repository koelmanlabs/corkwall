<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** How readers can reach the author of a note. The board decides what authors can choose, see the field contacts in board.xml. */
final class Contact
{
    public const NAME = 'name';

    public const ANONYMOUS = 'anonymous';

    /** Somebody else answers for the author. The administrator names these people, and the author chooses one. */
    public const RELAY = 'relay';

    public const PHONE = 'phone';

    public const ALL = [self::NAME, self::ANONYMOUS, self::RELAY, self::PHONE];

    /** For the form: an anonymous note has no marker, see NoteTable. */
    public const SHOW_MARKER = 'contact!:' . self::ANONYMOUS . '[AND]contact!:' . self::RELAY;

    /** The ways that this board offers. Never empty. */
    public static function offered(object $board): array
    {
        $params  = new Registry($board->params);
        $offered = array_values(array_intersect(self::ALL, (array) $params->get('contacts', [])));

        if (!self::relays($board)) {
            $offered = array_values(array_diff($offered, [self::RELAY]));
        }

        return $offered ?: [self::NAME];
    }

    /** The ways that this user can choose. A guest has no account, so nobody could check a phone number or pass on an answer. */
    public static function choices(object $board, User $user): array
    {
        $offered = self::offered($board);
        $choices = $user->id ? $offered : array_values(array_intersect($offered, [self::NAME, self::ANONYMOUS]));

        // On a board that shows no names at all, these two are the same.
        if (!(int) $board->show_author && \in_array(self::NAME, $choices, true)) {
            $choices = array_values(array_diff($choices, [self::ANONYMOUS]));
        }

        return $choices ?: [self::ANONYMOUS];
    }

    public static function isOffered(object $board, string $way): bool
    {
        return \in_array($way, self::offered($board), true);
    }

    /** Whether the name of the author is a secret. That stays so if the board no longer offers this way. */
    public static function isHidden(object $note): bool
    {
        return \in_array($note->contact, [self::ANONYMOUS, self::RELAY], true);
    }

    /**
     * The contact people of a board. The keys are IDs that stay the same when the administrator changes the text or the order.
     *
     * @return array<string, array{name: string, user: int}>
     */
    public static function relays(object $board): array
    {
        $params = new Registry($board->params);
        $rows   = $params->get('relays');
        $relays = [];

        // 1.7.0-beta1 and beta2 had one contact person. 1.7.1.sql gives its notes this ID.
        if ($rows === null) {
            $rows = [['id' => 'first', 'name' => $params->get('contact_name', ''), 'user' => $params->get('contact_user', 0)]];
        }

        foreach ((array) $rows as $row) {
            $row  = (array) $row;
            $name = \is_string($row['name'] ?? null) ? trim($row['name']) : '';
            $id   = \is_string($row['id'] ?? null) ? $row['id'] : '';

            if ($name !== '') {
                // An ID is never used again: old notes must not show their author to somebody new.
                $id          = preg_match('/\A[a-z0-9]{1,20}\z/', $id) && !isset($relays[$id]) ? $id : bin2hex(random_bytes(6));
                $relays[$id] = ['name' => $name, 'user' => (int) ($row['user'] ?? 0)];
            }
        }

        return $relays;
    }

    /** Who answers for the author of this note, or null. */
    public static function relayOf(object $board, object $note): ?array
    {
        return $note->contact === self::RELAY ? self::relays($board)[$note->relay] ?? null : null;
    }

    /** The contact people of the board, as options in the form of a note. */
    public static function addRelays(Form $form, object $board): void
    {
        foreach (self::relays($board) as $id => $relay) {
            $form->getField('relay')->addOption($relay['name'], ['value' => (string) $id]);
        }
    }

    /** The label of a way, as plain text. */
    public static function label(string $way, object $board): string
    {
        return match ($way) {
            self::ANONYMOUS => Text::_('COM_CORKWALL_CONTACT_ANONYMOUS'),
            self::RELAY     => \count($relays = self::relays($board)) === 1
                ? Text::sprintf('COM_CORKWALL_CONTACT_VIA', reset($relays)['name']) : Text::_('COM_CORKWALL_CONTACT_RELAY'),
            self::PHONE     => Text::_('COM_CORKWALL_CONTACT_PHONE'),
            default         => Text::_((int) $board->show_author ? 'COM_CORKWALL_CONTACT_NAME' : 'COM_CORKWALL_CONTACT_NONE'),
        };
    }

    /** The address of a link that calls this number. In +31 (0)20, the zero is not dialled. */
    public static function phoneLink(string $phone): string
    {
        $phone = str_starts_with($phone, '+') || str_starts_with($phone, '00') ? str_replace('(0)', '', $phone) : $phone;

        return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
    }
}
