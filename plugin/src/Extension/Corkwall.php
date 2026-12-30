<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\System\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Component\Corkwall\Site\Helper\MessageButton;

\defined('_JEXEC') or die;

/** Tells uddeIM which note a message is about, so the message starts with a link to it. */
final class Corkwall extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onUddeimGetReference' => 'describeNote'];
    }

    public function describeNote(EventInterface $event): void
    {
        if (!preg_match('/\Acorkwall:(\d{1,10})\z/', (string) $event->getArgument('reference'), $match) || !ComponentHelper::isEnabled('com_corkwall')) {
            return;
        }

        $app   = $this->getApplication();
        $model = $app->bootComponent('com_corkwall')->getMVCFactory()->createModel('Board', 'Site', ['ignore_request' => true]);
        $model->setCurrentUser($app->getIdentity());

        try {
            $note  = $model->getNote((int) $match[1]);
            $board = $model->getBoard((int) $note->board_id);
        } catch (\RuntimeException) {
            // No such note, or not for this user. The message is then sent without a link.
            return;
        }

        if ($model->isVisible($board, $note)) {
            $event->setArgument('title', MessageButton::title($note->text));
            $event->setArgument('link', 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id . '&noteid=' . (int) $note->id . '#note-' . (int) $note->id);
        }
    }
}
