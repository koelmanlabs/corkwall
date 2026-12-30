<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScript;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\Folder;

class com_corkwallInstallerScript extends InstallerScript
{
    protected $minimumPhp = '8.1.0';

    protected $minimumJoomla = '5.4.0';

    /** The notes go with the tables, so their photos go too. */
    public function uninstall(InstallerAdapter $adapter): void
    {
        $folder = JPATH_ROOT . '/images/corkwall';

        if (is_dir($folder)) {
            Folder::delete($folder);
        }
    }

    /** On a new installation, members may post notes and delete their own. */
    public function postflight(string $type, InstallerAdapter $adapter): void
    {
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
}
