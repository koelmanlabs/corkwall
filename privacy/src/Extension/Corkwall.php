<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Privacy\Corkwall\Extension;

use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Privacy\Administrator\Plugin\PrivacyPlugin;
use Joomla\Database\ParameterType;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

/** The notes of a user in the privacy requests of Joomla. Notes of guests have no account, so nothing links them to a request. */
final class Corkwall extends PrivacyPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onPrivacyExportRequest' => 'onPrivacyExportRequest',
            'onPrivacyRemoveData'    => 'onPrivacyRemoveData',
        ];
    }

    public function onPrivacyExportRequest(ExportRequestEvent $event): void
    {
        $user = $event->getUser();

        if (!$user || !$user->id) {
            return;
        }

        $domain = $this->createDomain('corkwall_notes', 'corkwall_notes_data');

        foreach ($this->getNotes((int) $user->id) as $note) {
            $photo = $note['photo'] ? Uri::root() . 'images/corkwall/' . $note['photo'] . '.jpg' : '';
            $domain->addItem($this->createItemFromArray(['photo' => $photo] + $note, $note['id']));
        }

        $event->addResult([$domain]);
    }

    /** Deletes the notes and their photos. */
    public function onPrivacyRemoveData(RemoveDataEvent $event): void
    {
        $user = $event->getUser();

        if (!$user || !$user->id) {
            return;
        }

        $db      = $this->getDatabase();
        $notices = new Notices($db);

        foreach ($this->getNotes((int) $user->id) as $row) {
            $note = new NoteTable($db);

            if ($note->load($row['id']) && $note->delete()) {
                $notices->deleted($note);
            }
        }
    }

    private function getNotes(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['a.id', 'b.title', 'a.text', 'a.topic', 'a.color', 'a.photo', 'a.created', 'a.publish_down', 'a.state'], [null, 'board', null, null, null, null, null, null, null]))
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->join('LEFT', $db->quoteName('#__corkwall_boards', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.board_id'))
            ->where($db->quoteName('a.created_by') . ' = :user')
            ->order($db->quoteName('a.id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }
}
