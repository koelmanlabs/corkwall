<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * The button at a note to write to its author with uddeIM. The chat window of uddeIM opens from the same link.
 *
 * Without uddeIM 6 there is no button. A fault in uddeIM must not break the board.
 */
final class MessageButton
{
    public const REFERENCE = 'corkwall:';

    private ?object $api = null;

    public function __construct(private readonly User $user, private readonly object $board)
    {
        // The name of the author is in the form, so a board that hides its authors has no button.
        if ($user->guest || !$board->show_author || !ComponentHelper::getParams('com_corkwall')->get('message_button', 1) || !ComponentHelper::isEnabled('com_uddeim')) {
            return;
        }

        $this->api = $this->guard(static function (): ?object {
            $component = Factory::getApplication()->bootComponent('com_uddeim');
            $api       = method_exists($component, 'getApi') ? $component->getApi() : null;

            return $api && method_exists($api, 'canShowMessageLink') ? $api : null;
        });
    }

    /** Address and other attributes of the link, safe for HTML, or null when there is no button. */
    public function getAttributes(object $note): ?string
    {
        $author = (int) $note->created_by;

        if (!$this->api || !$note->user_active || !$note->state || $author === (int) $this->user->id) {
            return null;
        }

        return $this->guard(function () use ($author, $note): ?string {
            if (!$this->api->canShowMessageLink((int) $this->user->id, $author)) {
                return null;
            }

            $about = self::REFERENCE . (int) $note->id;
            $quick = $this->api->getQuickMessageAttributes($author);

            if ($quick !== '') {
                $quick .= ' data-uddeim-quick-about="' . $about . '" data-uddeim-quick-about-title="'
                    . htmlspecialchars(self::title($note->text), ENT_QUOTES, 'UTF-8') . '"';
            }

            return 'href="' . Route::_($this->api->getLinkToCompose($author) . '&about=' . $about) . '"' . $quick;
        });
    }

    /** A note has no title, so the start of its text is used. */
    public static function title(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return mb_strlen($text) > 60 ? rtrim(mb_substr($text, 0, 59)) . '…' : $text;
    }

    private function guard(callable $action): mixed
    {
        try {
            return $action();
        } catch (\Throwable $e) {
            $this->api = null;
            Log::add('CorkWall, uddeIM: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return null;
        }
    }
}
