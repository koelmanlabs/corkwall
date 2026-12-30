<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** How readers can reach the author of a note. The board decides what authors can choose, see the field contacts in board.xml. */
final class Contact
{
    public const NAME = 'name';

    public const ANONYMOUS = 'anonymous';

    /** Somebody else, whom the administrator names, answers for the author. */
    public const RELAY = 'relay';

    public const PHONE = 'phone';

    public const ALL = [self::NAME, self::ANONYMOUS, self::RELAY, self::PHONE];

    /** For the form: an anonymous note has no marker, see NoteTable. */
    public const SHOW_MARKER = 'contact!:' . self::ANONYMOUS . '[AND]contact!:' . self::RELAY;

    /** The ways that this board offers. Never empty. */
    public static function offered(object $board): array
    {
        $params  = new Registry((string) $board->params);
        $offered = array_values(array_intersect(self::ALL, (array) $params->get('contacts', [])));

        if (self::relayName($board) === '') {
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

    public static function relayName(object $board): string
    {
        return trim((string) (new Registry((string) $board->params))->get('contact_name', ''));
    }

    /** The user who receives messages for the authors, or 0. */
    public static function relayUser(object $board): int
    {
        return (int) (new Registry((string) $board->params))->get('contact_user', 0);
    }

    /** The label of a way, as plain text. */
    public static function label(string $way, object $board): string
    {
        return match ($way) {
            self::ANONYMOUS => Text::_('COM_CORKWALL_CONTACT_ANONYMOUS'),
            self::RELAY     => Text::sprintf('COM_CORKWALL_CONTACT_VIA', self::relayName($board)),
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
