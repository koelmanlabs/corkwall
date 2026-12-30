<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

\defined('_JEXEC') or die;

/**
 * The button at a note to write to its author with uddeIM. The chat window of uddeIM opens from the same link.
 * Without uddeIM 6 there is no button.
 */
final class MessageButton
{
    public const REFERENCE = 'corkwall:';

    private ?object $api = null;

    public function __construct(private readonly User $user, private readonly object $board)
    {
        // The name of the author is in the form, so a board that hides its authors has no button.
        if (!$user->guest && $board->show_author && ComponentHelper::getParams('com_corkwall')->get('message_button', 1)) {
            $this->api = Uddeim::getApi();
        }
    }

    /** Address and other attributes of the link, safe for HTML, or null when there is no button. */
    public function getAttributes(object $note): ?string
    {
        $author = (int) $note->created_by;

        if (!$this->api || !$note->user_active || !$note->state || $author === (int) $this->user->id) {
            return null;
        }

        return Uddeim::guard(function () use ($author, $note): ?string {
            if (!$this->api->canShowMessageLink((int) $this->user->id, $author)) {
                return null;
            }

            $about = self::REFERENCE . (int) $note->id;
            $quick = $this->api->getQuickMessageAttributes($author);

            if ($quick !== '') {
                $quick .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                    . htmlspecialchars(Uddeim::title($note->text), ENT_QUOTES, 'UTF-8') . '"';
            }

            return 'href="' . Route::_($this->api->getLinkToCompose($author) . '&about=' . $about) . '"' . $quick;
        });
    }
}
