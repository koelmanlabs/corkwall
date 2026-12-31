<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Events of JEM (Joomla Event Manager) next to the activities on a board. A fault in JEM must never break the board. */
final class Jem
{
    /** Searching happens here, because the search of JEM depends on its own settings. */
    private const MAX_SEARCHED = 200;

    private const STATUSES = ['cancelled' => 'COM_CORKWALL_JEM_CANCELLED', 'postponed' => 'COM_CORKWALL_JEM_POSTPONED'];

    public static function isInstalled(): bool
    {
        return ComponentHelper::isEnabled('com_jem') && is_file(JPATH_SITE . '/components/com_jem/models/eventslist.php');
    }

    /** @param object $board A board from BoardTable::open(). */
    public static function isOn(object $board): bool
    {
        return (int) $board->events === 1 && (int) (new Registry($board->params))->get('jem', 0) === 1 && self::isInstalled();
    }

    /**
     * The next events that the current visitor may see in JEM, for Labels::event(). Only for the site.
     *
     * @param string $days Only events that start within this number of days, or nothing.
     */
    public static function getEvents(object $board, int $limit, string $search = '', string $days = ''): array
    {
        if (!self::isOn($board)) {
            return [];
        }

        try {
            return self::load((array) (new Registry($board->params))->get('jem_categories', []), $limit, $search, $days);
        } catch (\Throwable $e) {
            Log::add('CorkWall, JEM: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return [];
        }
    }

    /** All events in JEM. */
    public static function getListUrl(): string
    {
        return Route::_('index.php?option=com_jem&view=eventslist', false);
    }

    /** The model of JEM knows who may see an event, its category and its venue. The modules of JEM use it in the same way. */
    private static function load(array $categories, int $limit, string $search, string $days): array
    {
        foreach (['helpers/helper.php', 'helpers/route.php', 'classes/output.class.php', 'factory.php', 'models/eventslist.php'] as $file) {
            require_once JPATH_SITE . '/components/com_jem/' . $file;
        }

        $app        = Factory::getApplication();
        $db         = Factory::getContainer()->get('DatabaseDriver');
        $today      = Factory::getDate('now', $app->get('offset', 'UTC'));
        $categories = array_values(array_filter(array_map('intval', $categories)));

        $model = new \JemModelEventslist(['ignore_request' => true, 'dbo' => $db]);
        $model->setState('params', new Registry());
        $model->setState('filter.published', 1);
        // Also for sites where JEM announces events that the visitor may not open.
        $model->setState('filter.strict_access', true);
        $model->setState('filter.calendar_from', 'COALESCE(a.enddates, a.dates) >= ' . $db->quote($today->format('Y-m-d', true)));
        $model->setState('filter.groupby', 'a.id');
        $model->setState('filter.orderby', ['a.dates ASC', 'a.times ASC', 'a.id ASC']);
        $model->setState('list.limit', $search === '' ? $limit : self::MAX_SEARCHED);

        if ($days !== '') {
            $model->setState('filter.calendar_to', 'a.dates <= ' . $db->quote($today->modify('+' . (int) $days . ' days')->format('Y-m-d', true)));
        }

        if ($categories) {
            $model->setState('filter.category_id', $categories);
            $model->setState('filter.category_id.include', true);
        }

        $events = [];

        foreach ($model->getItems() as $row) {
            // JEM 4 does not know strict_access.
            if (!$row->user_has_access_event || !$row->user_has_access_venue) {
                continue;
            }

            $place = implode(', ', array_filter([(string) $row->venue, (string) $row->city], 'strlen'));

            if ($search !== '' && mb_stripos($row->title . "\n" . $place, $search) === false) {
                continue;
            }

            $events[] = (object) [
                'id'         => (int) $row->id,
                'title'      => (string) $row->title,
                'text'       => '',
                'event_date' => $row->dates,
                'event_time' => substr((string) $row->times, 0, 5),
                'last_date'  => $row->enddates > $row->dates ? $row->enddates : '',
                'place'      => $place,
                'status'     => self::STATUSES[$row->event_status ?? ''] ?? '',
                'url'        => Route::_(\JemHelperRoute::getEventRoute($row->slug), false),
            ];
        }

        return \array_slice($events, 0, $limit);
    }
}
