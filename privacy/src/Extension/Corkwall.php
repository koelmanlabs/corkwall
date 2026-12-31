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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Authors;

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

        $reports = $this->createDomain('corkwall_reports', 'corkwall_reports_data');

        foreach ($this->getReports((int) $user->id) as $report) {
            $reports->addItem($this->createItemFromArray($report, $report['note_id']));
        }

        $responses = $this->createDomain('corkwall_responses', 'corkwall_responses_data');

        foreach ($this->getResponses((int) $user->id) as $response) {
            $responses->addItem($this->createItemFromArray($response, $response['note_id']));
        }

        $follows = $this->createDomain('corkwall_follows', 'corkwall_follows_data');

        foreach ($this->getFollows((int) $user->id) as $follow) {
            $follows->addItem($this->createItemFromArray($follow, $follow['board_id']));
        }

        $favourites = $this->createDomain('corkwall_favourites', 'corkwall_favourites_data');

        foreach ($this->getFavourites((int) $user->id) as $favourite) {
            $favourites->addItem($this->createItemFromArray($favourite, $favourite['note_id']));
        }

        $event->addResult([$domain, $reports, $responses, $follows, $favourites]);
    }

    /** Deletes the notes, their photos, the reports and favourites of the user, and the boards that the user follows. */
    public function onPrivacyRemoveData(RemoveDataEvent $event): void
    {
        $user = $event->getUser();

        if (!$user || !$user->id) {
            return;
        }

        Authors::deleteNotes($this->getDatabase(), (int) $user->id);
    }

    private function getNotes(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['a.id', 'b.title', 'a.title', 'a.text', 'a.topic', 'a.region', 'a.event_date', 'a.event_time', 'a.moment', 'a.people', 'a.place', 'a.marker', 'a.color', 'a.shape', 'a.contact', 'a.phone', 'a.photo', 'a.created', 'a.publish_down', 'a.state', 'a.fulfilled'], [null, 'board', null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null, null]))
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->join('LEFT', $db->quoteName('#__corkwall_boards', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.board_id'))
            ->where($db->quoteName('a.created_by') . ' = :user')
            ->order($db->quoteName('a.id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }

    /** The notes that the user responded to. CorkWall does not store the messages. */
    private function getResponses(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['note_id', 'created']))
            ->from($db->quoteName('#__corkwall_responses'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->order($db->quoteName('note_id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }

    /** The boards that the user receives mail about. */
    private function getFollows(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['board_id', 'days', 'topic', 'region', 'since']))
            ->from($db->quoteName('#__corkwall_follows'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->order($db->quoteName('board_id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }

    /** The notes that the user keeps. Only their IDs, because others wrote them. */
    private function getFavourites(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['note_id', 'created']))
            ->from($db->quoteName('#__corkwall_favourites'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->order($db->quoteName('note_id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }

    /** Reports that the user made. Reports about the notes of the user belong to other members, so they are not in here. */
    private function getReports(int $userId): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['note_id', 'reason', 'created']))
            ->from($db->quoteName('#__corkwall_reports'))
            ->where($db->quoteName('user_id') . ' = :user')
            ->order($db->quoteName('note_id'))
            ->bind(':user', $userId, ParameterType::INTEGER);

        return $db->setQuery($query)->loadAssocList();
    }
}
