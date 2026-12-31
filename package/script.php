<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\Component\Scheduler\Administrator\Table\TaskTable;
use Joomla\Database\DatabaseInterface;

class pkg_corkwallInstallerScript extends InstallerScript
{
    private const TASK = 'corkwall.expiring';

    protected $minimumPhp = '8.1.0';

    protected $minimumJoomla = '5.4.0';

    /** The plugin for Smart Search is not here: it has nothing to show before the administrator builds the index. */
    private const ENABLE = ['system', 'task', 'privacy', 'quickicon', 'content'];

    /** The plugins that were not there yet. */
    private array $new = [];

    public function preflight($type, $parent)
    {
        $this->new = array_diff(self::ENABLE, $type === 'install' ? [] : $this->getPlugins());

        return parent::preflight($type, $parent);
    }

    /** Joomla installs plugins disabled. After that, the choice is up to the administrator. */
    public function postflight(string $type, InstallerAdapter $adapter): void
    {
        if ($type === 'uninstall') {
            return;
        }

        $db = $this->getDatabase();

        foreach ($this->new as $group) {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__extensions'))
                    ->set($db->quoteName('enabled') . ' = 1')
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('folder') . ' = ' . $db->quote($group))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('corkwall'))
            )->execute();
        }

        if (\in_array('task', $this->new, true)) {
            $this->addTask();
        }
    }

    public function uninstall(InstallerAdapter $adapter): void
    {
        $db    = $this->getDatabase();
        $table = new TaskTable($db);
        $query = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__scheduler_tasks'))
            ->where($db->quoteName('type') . ' = ' . $db->quote(self::TASK));

        foreach ($db->setQuery($query)->loadColumn() as $id) {
            $table->delete($id);
        }
    }

    /** Once a day is enough: the notice is sent in the last two days of a note. */
    private function addTask(): void
    {
        $next = Factory::getDate('+1 hour');

        (new TaskTable($this->getDatabase()))->save([
            'title'           => 'CorkWall',
            'type'            => self::TASK,
            'execution_rules' => json_encode(['rule-type' => 'interval-hours', 'interval-hours' => '24', 'exec-day' => '01', 'exec-time' => $next->format('H:00')]),
            'cron_rules'      => json_encode(['type' => 'interval', 'exp' => 'PT24H']),
            'state'           => 1,
            'next_execution'  => $next->format('Y-m-d H:00:00'),
            'params'          => json_encode(['individual_log' => false, 'log_file' => '', 'notifications' => [
                'success_mail' => '0', 'failure_mail' => '1', 'fatal_failure_mail' => '1', 'orphan_mail' => '1',
            ]]),
        ]);
    }

    private function getPlugins(): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->getQuery(true)->select($db->quoteName('folder'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('corkwall'))
        )->loadColumn();
    }

    private function getDatabase(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
