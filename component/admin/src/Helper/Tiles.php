<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Where the pictures of OpenStreetMap come from. See https://operations.osmfoundation.org/policies/tiles/ */
final class Tiles
{
    private const DEFAULT_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

    public static function useAssets(): void
    {
        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.board')->useStyle('com_corkwall.leaflet')->useScript('com_corkwall.map');
    }

    /** What map.js needs to know, as attributes. The map credits its makers, as their licence asks. */
    public static function attributes(): string
    {
        $extra  = trim((string) ComponentHelper::getParams('com_corkwall')->get('tile_credit', ''));
        $credit = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>' . ($extra === '' ? '' : ', ' . self::escape($extra));

        return ' data-tiles="' . self::escape(self::url()) . '" data-credit="' . self::escape($credit) . '"';
    }

    /** The question before the first map, because the map server sees the IP address of the visitor. Empty if the site does not ask. */
    public static function question(): string
    {
        if (!(int) ComponentHelper::getParams('com_corkwall')->get('map_consent', 1)) {
            return '';
        }

        return '<div class="corkwall-ask" data-ask hidden><p>' . Text::sprintf('COM_CORKWALL_MAP_ASK', self::escape((string) parse_url(self::url(), PHP_URL_HOST))) . '</p>'
            . '<button type="button" class="btn btn-primary">' . Text::_('COM_CORKWALL_MAP_LOAD') . '</button></div>';
    }

    private static function url(): string
    {
        $url = trim((string) ComponentHelper::getParams('com_corkwall')->get('tile_url', ''));

        return preg_match('#\Ahttps://[^/{}]+/#i', $url) && str_contains($url, '{z}') && str_contains($url, '{x}') && str_contains($url, '{y}') ? $url : self::DEFAULT_URL;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
