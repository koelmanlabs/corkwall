<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Component\ComponentHelper;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Demo;

\defined('_JEXEC') or die;

/** The start page shows the statistics of the last 30 days, and what waits for the user. */
class DashboardModel extends StatisticsModel
{
    public function getDemo(): Demo
    {
        return new Demo($this->getDatabase());
    }

    /** True when the options ask to delete expired notes, but no scheduled task does it. */
    public function isCleanupStopped(): bool
    {
        if ((int) ComponentHelper::getParams('com_corkwall')->get('delete_expired_days', 0) < 1) {
            return false;
        }

        $db    = $this->getDatabase();
        $tasks = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__scheduler_tasks', 't'))
            ->join(
                'INNER',
                $db->quoteName('#__extensions', 'e'),
                $db->quoteName('e.type') . ' = ' . $db->quote('plugin') . ' AND ' . $db->quoteName('e.folder') . ' = ' . $db->quote('task')
                . ' AND ' . $db->quoteName('e.element') . ' = ' . $db->quote('corkwall') . ' AND ' . $db->quoteName('e.enabled') . ' = 1'
            )
            ->where($db->quoteName('t.type') . ' = ' . $db->quote('corkwall.expiring'))
            ->where($db->quoteName('t.state') . ' = 1');

        return !(int) $db->setQuery($tasks)->loadResult();
    }
}
