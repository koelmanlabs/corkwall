<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;

\defined('_JEXEC') or die;

/** The start page shows the statistics of the last 30 days, and what waits for the user. */
class DashboardModel extends StatisticsModel
{
    /** A site menu in which the current user can create an item. Joomla lets them choose another. */
    public function getMenuForNewItem(): ?string
    {
        $user = $this->getCurrentUser();

        if (!$user->authorise('core.manage', 'com_menus')) {
            return null;
        }

        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'menutype']))
            ->from($db->quoteName('#__menu_types'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->order($db->quoteName(['title', 'id']));

        foreach ($db->setQuery($query)->loadObjectList() as $menu) {
            if ($user->authorise('core.create', 'com_menus.menu.' . (int) $menu->id)) {
                return $menu->menutype;
            }
        }

        return null;
    }

    /** Published site menu items that open an individual CorkWall board. */
    public function getBoardsWithMenuItem(): array
    {
        $db = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('link'))
            ->from($db->quoteName('#__menu'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
            ->where($db->quoteName('component_id') . ' = ' . (int) ComponentHelper::getComponent('com_corkwall')->id);
        $boards = [];

        foreach ($db->setQuery($query)->loadColumn() as $link) {
            parse_str((string) parse_url($link, PHP_URL_QUERY), $args);

            if (($args['view'] ?? '') === 'board' && is_scalar($args['id'] ?? null)) {
                $boards[(int) $args['id']] = true;
            }
        }

        return $boards;
    }

    /**
     * How many notes wait for approval and how many are reported, for each board that the user moderates and that has them.
     * Null if the user moderates no board. This is on the home dashboard of Joomla, so it only counts what it needs.
     *
     * @return array{pending: array<int, int>, reported: array<int, int>}|null
     */
    public function getWaiting(): ?array
    {
        $db     = $this->getDatabase();
        $user   = $this->getCurrentUser();
        $boards = $db->setQuery(
            $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__corkwall_boards'))->whereIn($db->quoteName('state'), [0, 1])
        )->loadColumn();
        $boards = array_filter($boards, static fn ($id): bool => $user->authorise('core.edit.state', 'com_corkwall.board.' . (int) $id));

        if (!$boards) {
            return null;
        }

        $query = $db->getQuery(true)
            ->select([$db->quoteName('board_id'), 'COUNT(*) AS ' . $db->quoteName('number')])
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' IN (' . implode(',', array_map('intval', $boards)) . ')')
            ->group($db->quoteName('board_id'));
        $pending  = (clone $query)->where($db->quoteName('state') . ' = 0');
        $reported = (clone $query)->where($db->quoteName('state') . ' = 1')
            ->where('(' . $db->quoteName('publish_down') . ' IS NULL OR ' . $db->quoteName('publish_down') . ' > ' . $db->quote(Factory::getDate()->toSql()) . ')')
            ->where($db->quoteName('id') . ' IN (' . Reports::openNotes($db) . ')');

        return array_map(
            static fn ($counted): array => array_map('intval', $db->setQuery($counted)->loadAssocList('board_id', 'number')),
            ['pending' => $pending, 'reported' => $reported]
        );
    }

    /** If visitors can find a board: through a menu item, the module, or the code in an article. Only for the public site. */
    public function isReachable(): bool
    {
        $db    = $this->getDatabase();
        $menu  = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__menu'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1')
            ->where($db->quoteName('link') . ' LIKE ' . $db->quote('index.php?option=com\_corkwall&view=board%'));
        $module = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__modules'))
            ->where($db->quoteName('module') . ' = ' . $db->quote('mod_corkwall'))
            ->where($db->quoteName('client_id') . ' = 0')
            ->where($db->quoteName('published') . ' = 1');
        $article = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from($db->quoteName('#__content'))
            ->where($db->quoteName('state') . ' = 1')
            ->where('(' . $db->quoteName('introtext') . ' LIKE ' . $db->quote('%{corkwall %')
                . ' OR ' . $db->quoteName('fulltext') . ' LIKE ' . $db->quote('%{corkwall %') . ')');

        foreach ([$menu, $module, $article] as $query) {
            if ((int) $db->setQuery($query)->loadResult()) {
                return true;
            }
        }

        return false;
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
