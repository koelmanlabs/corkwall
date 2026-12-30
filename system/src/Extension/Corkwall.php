<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\System\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\User\AfterDeleteEvent;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Authors;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

\defined('_JEXEC') or die;

/** Links a message in uddeIM to the note that it is about, and deletes the notes of an account that is deleted. */
final class Corkwall extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public static function getSubscribedEvents(): array
    {
        return ['onUddeimGetReference' => 'describeNote', 'onUserAfterDelete' => 'deleteNotes'];
    }

    /** Nobody could answer for these notes, and their author can no longer delete them. */
    public function deleteNotes(AfterDeleteEvent $event): void
    {
        if (!$event->getDeletingResult()) {
            return;
        }

        // The account is already gone, so a fault here must not stop what other extensions do.
        try {
            Authors::deleteNotes($this->getDatabase(), (int) ($event->getUser()['id'] ?? 0));
        } catch (\Throwable $e) {
            Log::add('CorkWall: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');
        }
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
            $event->setArgument('title', Uddeim::plain(Uddeim::title($note->text)));
            $event->setArgument('link', Uddeim::getNoteLink($note));
        }
    }
}
