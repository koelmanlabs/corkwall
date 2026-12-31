<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;
use Joomla\Registry\Registry;

class com_corkwallInstallerScript extends InstallerScript
{
    protected $minimumPhp = '8.1.0';

    protected $minimumJoomla = '5.4.0';

    /** From betas of 1.10.0. The example is a plugin of its own now, which also takes over media/com_corkwall/demo. */
    protected $deleteFiles = [
        '/administrator/components/com_corkwall/src/Controller/DemoController.php',
        '/administrator/components/com_corkwall/src/Helper/Demo.php',
        '/administrator/components/com_corkwall/language/en-GB/com_corkwall_demo.ini',
        '/administrator/components/com_corkwall/language/nl-NL/com_corkwall_demo.ini',
    ];

    /** The notes go with the tables, so their photos go too. */
    public function uninstall(InstallerAdapter $adapter): void
    {
        $folder = JPATH_ROOT . '/images/corkwall';

        if (is_dir($folder)) {
            Folder::delete($folder);
        }

        // The texts of the notes are also in Smart Search, if its plugin was on.
        try {
            $db    = Factory::getContainer()->get(DatabaseInterface::class);
            $query = $db->getQuery(true)->select($db->quoteName('link_id'))->from($db->quoteName('#__finder_links'))
                ->where($db->quoteName('url') . ' LIKE ' . $db->quote('index.php?option=com_corkwall&view=note&id=%'));

            foreach ($db->setQuery($query)->loadColumn() as $id) {
                (new Indexer($db))->remove($id, false);
            }
        } catch (\Throwable) {
            // Somebody can still clear the index in Smart Search.
        }
    }

    /** On a new installation, members may post notes and delete their own. */
    public function postflight(string $type, InstallerAdapter $adapter): void
    {
        if ($type !== 'uninstall') {
            $this->keepName($type === 'update' ? 'name' : 'username');
        }

        if ($type === 'update') {
            $this->removeFiles();
        }

        if ($type !== 'install') {
            return;
        }

        $group = (int) ComponentHelper::getParams('com_users')->get('new_usertype', 2);
        $asset = new Asset(Factory::getContainer()->get(DatabaseInterface::class));

        if ($asset->loadByName('com_corkwall')) {
            $rules = new Rules($asset->rules ?: '{}');
            $rules->merge(new Rules([
                'core.create'         => [$group => 1],
                'corkwall.delete.own' => [$group => 1],
            ]));
            $asset->rules = (string) $rules;
            $asset->store();
        }
    }

    /**
     * Before 1.11.0, a site where nobody saved the options showed real names. It keeps doing that. A new site stores its
     * choice too, so the next update does not take it for an old one.
     */
    private function keepName(string $name): void
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $where = [$db->quoteName('type') . ' = ' . $db->quote('component'), $db->quoteName('element') . ' = ' . $db->quote('com_corkwall')];
        $query = $db->getQuery(true)->select($db->quoteName('params'))->from($db->quoteName('#__extensions'))->where($where);

        $params = new Registry($db->setQuery($query)->loadResult());

        if ($params->exists('author_name')) {
            return;
        }

        $params->set('author_name', $name);
        $value = (string) $params;
        $query = $db->getQuery(true)->update($db->quoteName('#__extensions'))->set($db->quoteName('params') . ' = :params')->where($where)->bind(':params', $value);
        $db->setQuery($query)->execute();
    }
}
