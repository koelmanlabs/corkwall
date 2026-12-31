<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Joomla\CMS\User\UserFactoryInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

\defined('_JEXEC') or die;

/**
 * The button at a note to write with uddeIM to its author, or to whoever answers for the author. The chat window of uddeIM opens from the same link.
 * Without uddeIM 6 there is no button.
 */
final class MessageButton
{
    public const REFERENCE = 'corkwall:';

    private ?object $api = null;

    public function __construct(private readonly User $user, private readonly object $board)
    {
        if (!$user->guest && ComponentHelper::getParams('com_corkwall')->get('message_button', 1)) {
            $this->api = Uddeim::getApi();
        }
    }

    private function isActive(int $id): bool
    {
        $user = $id && $this->api ? Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($id) : null;

        return $user && $user->id && !$user->block;
    }

    /** Address and other attributes of the link, safe for HTML, or null when there is no button. */
    public function getAttributes(object $note): ?string
    {
        // The name of the receiver is in the form of uddeIM, so a note without a name has no button.
        if ($note->showAuthor) {
            $receiver = $note->user_active ? (int) $note->created_by : 0;
        } else {
            $receiver = $this->isActive($note->relayUser) ? $note->relayUser : 0;
        }

        if (!$this->api || !$receiver || $note->isFulfilled || !$note->state || $receiver === (int) $this->user->id) {
            return null;
        }

        return Uddeim::guard(function () use ($receiver, $note): ?string {
            if (!$this->api->canShowMessageLink((int) $this->user->id, $receiver)) {
                return null;
            }

            $about = self::REFERENCE . (int) $note->id;
            $quick = $this->api->getQuickMessageAttributes($receiver);

            if ($quick !== '') {
                $quick .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                    . htmlspecialchars(Uddeim::noteTitle($note), ENT_QUOTES, 'UTF-8') . '"';
            }

            return 'href="' . Route::_($this->api->getLinkToCompose($receiver) . '&about=' . $about) . '"' . $quick;
        });
    }
}
