<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Task\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;

\defined('_JEXEC') or die;

/** Scheduled task: deletes notes that expired long ago, tells authors with uddeIM that their note disappears soon, and mails new notes to members who follow a board. */
final class Corkwall extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;
    use TaskPluginTrait;

    /** The rest goes the next day, so one run does not take too long. */
    private const MAX_DELETE = 1000;

    private const TASKS_MAP = [
        'corkwall.expiring' => ['langConstPrefix' => 'PLG_TASK_CORKWALL_EXPIRING', 'method' => 'run'],
    ];

    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onTaskOptionsList' => 'advertiseRoutines', 'onExecuteTask' => 'standardRoutineHandler'];
    }

    private function run(ExecuteTaskEvent $event): int
    {
        if (!ComponentHelper::isEnabled('com_corkwall')) {
            $this->logTask('CorkWall is disabled.');

            return Status::OK;
        }

        $this->deleteExpired();

        // On the command line Joomla only knows the address of the site from its configuration.
        try {
            $hasAddress = !str_contains(Uri::root(), 'joomla.invalid');
        } catch (\RuntimeException) {
            $hasAddress = false;
        }

        if (!$hasAddress) {
            $this->logTask('CorkWall: set $live_site in configuration.php, with a slash at the end, or use --live-site.', 'error');

            return Status::KNOCKOUT;
        }

        $this->tellAuthors();

        return $this->tellFollowers();
    }

    /** With many members, the task goes on in a new run. */
    private function tellFollowers(): int
    {
        [$sent, $failed, $more] = (new Follows($this->getDatabase()))->send();
        $this->logTask('CorkWall: ' . $sent . ' members have a mail with new notes. Not sent: ' . $failed . '.', $failed ? 'warning' : 'info');

        return $more ? Status::WILL_RESUME : Status::OK;
    }

    private function deleteExpired(): void
    {
        $days = (int) ComponentHelper::getParams('com_corkwall')->get('delete_expired_days', 0);

        if ($days < 1) {
            return;
        }

        $db     = $this->getDatabase();
        $before = Factory::getDate('-' . $days . ' days')->toSql();
        $query  = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('publish_down') . ' < :before')
            ->order($db->quoteName('publish_down'))
            ->bind(':before', $before);
        $deleted = 0;

        foreach ($db->setQuery($query, 0, self::MAX_DELETE)->loadColumn() as $id) {
            $deleted += (int) (new NoteTable($db))->delete((int) $id);
        }

        $this->logTask('CorkWall: ' . $deleted . ' notes deleted that expired more than ' . $days . ' days ago.');
    }

    private function tellAuthors(): void
    {
        $notices = new Notices($this->getDatabase());
        $api     = $notices->isOn('notice_expires') ? Uddeim::getApi() : null;

        if (!$api) {
            $this->logTask('CorkWall: uddeIM 6 is not available, or the notice is off.');

            return;
        }

        $db    = $this->getDatabase();
        $now   = Factory::getDate()->toSql();
        $soon  = Factory::getDate('+' . Permissions::RENEW_DAYS . ' days')->toSql();
        $days  = Permissions::RENEW_DAYS;
        $query = $db->getQuery(true)
            ->select($db->quoteName('a') . '.*')
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->join('INNER', $db->quoteName('#__corkwall_boards', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.board_id'))
            ->where($db->quoteName('b.state') . ' = 1')
            // On a board with a very short lifetime, the notice would come right after the note.
            ->where($db->quoteName('b.lifetime') . ' > ' . $days)
            ->where($db->quoteName('a.state') . ' = 1')
            // The note of an activity goes after its day, and cannot be renewed.
            ->where('(' . $db->quoteName('b.events') . ' = 0 OR ' . $db->quoteName('a.event_date') . ' IS NULL)')
            ->where($db->quoteName('a.created_by') . ' > 0')
            ->where($db->quoteName('a.publish_down') . ' > :now')
            ->where($db->quoteName('a.publish_down') . ' <= :soon')
            ->bind(':now', $now)
            ->bind(':soon', $soon);
        $factory = $this->getApplication()->bootComponent('com_corkwall')->getMVCFactory();
        $boards  = [];
        $told    = 0;

        foreach ($db->setQuery($query)->loadObjectList() as $note) {
            $id = (int) $note->board_id;

            if (!isset($boards[$id])) {
                $boards[$id] = $factory->createTable('Board', 'Administrator');
                $boards[$id]->open($id);
            }

            // Nor can a request that has a day.
            if ($note->event_date && Extras::hasDays($boards[$id])) {
                continue;
            }

            $told += (int) $notices->expires($api, $boards[$id], $note);
        }

        $this->logTask('CorkWall: ' . $told . ' authors have a notice about a note that expires.');
    }
}
