<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\Event;

\defined('_JEXEC') or die;

/** Tells the plugin for Smart Search what changed. Without that plugin, this does nothing. */
final class Search
{
    /** The notes that changed in a transaction, or null outside one. */
    private static ?array $held = null;

    /** These notes are new, changed or deleted. */
    public static function notesChanged(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (self::$held !== null) {
            self::$held = [...self::$held, ...$ids];
        } elseif ($ids) {
            self::tell('onCorkwallNotesChange', ['ids' => $ids]);
        }
    }

    /** The access level, state or purpose of this board can be different now. */
    public static function boardChanged(int $id): void
    {
        self::tell('onCorkwallBoardChange', ['id' => $id]);
    }

    /** Smart Search empties tables, and that would end a transaction. So call this before one starts, and then release() or cancel(). */
    public static function hold(): void
    {
        self::$held = [];
    }

    public static function release(): void
    {
        $ids        = self::$held ?? [];
        self::$held = null;
        self::notesChanged($ids);
    }

    public static function cancel(): void
    {
        self::$held = null;
    }

    /** A note is stored already, so a fault in Smart Search must not look like a fault of the note. */
    private static function tell(string $name, array $arguments): void
    {
        if (!PluginHelper::isEnabled('finder', 'corkwall')) {
            return;
        }

        try {
            $dispatcher = Factory::getApplication()->getDispatcher();
            PluginHelper::importPlugin('finder', 'corkwall', true, $dispatcher);
            $dispatcher->dispatch($name, new Event($name, $arguments));
        } catch (\Throwable $e) {
            Log::add('CorkWall: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');
        }
    }
}
