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
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;

class plgCorkwallExampleInstallerScript extends InstallerScript
{
    /** The first CorkWall that has a place for this plugin on its dashboard. */
    private const CORKWALL = '1.10.0-beta7';

    protected $minimumPhp = '8.1.0';

    protected $minimumJoomla = '5.4.0';

    /** The plugin takes over these pictures, see adopt(). */
    protected $deleteFolders = ['/media/com_corkwall/demo'];

    public function preflight($type, $parent)
    {
        if ($type !== 'uninstall' && version_compare($this->getCorkWallVersion(), self::CORKWALL, '<')) {
            Factory::getApplication()->enqueueMessage(Text::_('PLG_CORKWALL_EXAMPLE_ERROR_CORKWALL'), 'error');

            return false;
        }

        return parent::preflight($type, $parent);
    }

    public function postflight(string $type, InstallerAdapter $adapter): void
    {
        if ($type === 'uninstall') {
            return;
        }

        $db = $this->getDatabase();

        // Joomla installs plugins disabled. After that, the choice is up to the administrator.
        if ($type === 'install') {
            $db->setQuery(
                $db->getQuery(true)
                    ->update($db->quoteName('#__extensions'))
                    ->set($db->quoteName('enabled') . ' = 1')
                    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
                    ->where($db->quoteName('folder') . ' = ' . $db->quote('corkwall'))
                    ->where($db->quoteName('element') . ' = ' . $db->quote('example'))
            )->execute();
        }

        $this->getExample()->adopt();
        $this->removeFiles();
    }

    /** The example goes too. Boards with other notes stay, and keep their map. */
    public function uninstall(InstallerAdapter $adapter): void
    {
        // Without CorkWall, there is no example any more.
        if ($this->getCorkWallVersion() === '0' || !class_exists(BoardTable::class)) {
            return;
        }

        $example = $this->getExample();
        $example->remove();
        $example->keepMap();
    }

    private function getExample(): \KoelmanLabs\Plugin\Corkwall\Example\Helper\Example
    {
        // Joomla does not know the classes of a new plugin yet.
        require_once JPATH_PLUGINS . '/corkwall/example/src/Helper/Example.php';

        return new \KoelmanLabs\Plugin\Corkwall\Example\Helper\Example($this->getDatabase());
    }

    private function getCorkWallVersion(): string
    {
        $db       = $this->getDatabase();
        $manifest = $db->setQuery(
            $db->getQuery(true)->select($db->quoteName('manifest_cache'))->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
                ->where($db->quoteName('element') . ' = ' . $db->quote('com_corkwall'))
        )->loadResult();

        return (string) (json_decode((string) $manifest)->version ?? '0');
    }

    private function getDatabase(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }
}
