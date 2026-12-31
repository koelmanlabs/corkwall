<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The house style of the organisation, from the options of CorkWall. It is for all boards, and brand.css draws it. */
final class Brand
{
    public const MAIN = '#1f5f8b';

    public const ACCENT = '#a32a1d';

    private const FONTS = [
        'sans'  => 'system-ui, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        'serif' => 'Georgia, "Times New Roman", serif',
    ];

    /** The corners of cards and pictures, and of buttons and fields. */
    private const CORNERS = ['square' => ['0', '0'], 'round' => ['1rem', '1.5rem']];

    public static function isOn(): bool
    {
        return (bool) self::params()->get('brand', 0);
    }

    public static function mainColor(): string
    {
        return Style::cleanColor(self::params()->get('brand_color'), self::MAIN);
    }

    /** Main color, mixed with a lot of white. Black text is always readable on it. */
    public static function softColor(): string
    {
        $parts = array_map(static fn (string $hex): int => (int) round(255 - (255 - hexdec($hex)) * .14), str_split(substr(self::mainColor(), 1), 2));

        return vsprintf('#%02x%02x%02x', $parts);
    }

    /** Every page of CorkWall calls this, and the module too. Without a house style, it does nothing. */
    public static function useStyle(): void
    {
        if (!self::isOn()) {
            return;
        }

        $main   = self::mainColor();
        $accent = Style::cleanColor(self::params()->get('brand_accent'), self::ACCENT);
        $css    = ':root{--corkwall-main:' . $main . ';--corkwall-on-main:' . self::textOn($main)
            . ';--corkwall-accent:' . $accent . ';--corkwall-on-accent:' . self::textOn($accent) . ';--corkwall-soft:' . self::softColor() . '}';

        if ($font = self::FONTS[self::choice('brand_font')] ?? '') {
            $css .= ':is(.com-corkwall,.corkwall-upcoming),.com-corkwall :is(h1,h2,.btn,input,select,textarea){font-family:' . $font . '}';
        }

        if ([$card, $button] = self::CORNERS[self::choice('brand_corners')] ?? null) {
            $css .= '.com-corkwall :is(.corkwall-message,.corkwall-map img,.corkwall-osm,.corkwall-ask,.corkwall-organisation,.corkwall-jem li,.alert){border-radius:' . $card . '}'
                . '.com-corkwall :is(.btn,.form-control,.form-select){border-radius:' . $button . '}';
        }

        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.brand');

        // The module can be on the same page as a board.
        if (!$assets->assetExists('style', 'com_corkwall.brand.colors')) {
            $assets->addInlineStyle($css, ['name' => 'com_corkwall.brand.colors']);
        }
    }

    /** The logo and the name, for above a board. A site that already has them in its template can leave them out. */
    public static function header(): string
    {
        $show = self::choice('brand_show', 'both');
        $data = [
            'name' => \in_array($show, ['both', 'name'], true) ? self::text('brand_name') : '',
            'logo' => \in_array($show, ['both', 'logo'], true) ? self::logo() : '',
            'alt'  => $show === 'logo' ? self::text('brand_name') : '',
        ];

        return self::isOn() && $data['name'] . $data['logo'] !== '' ? self::render('header', $data) : '';
    }

    /** How to reach the organisation, for below a board. */
    public static function contact(): string
    {
        $url  = self::text('brand_url');
        $data = [
            'text'  => self::text('brand_text'),
            'phone' => self::text('brand_phone'),
            'email' => filter_var(self::text('brand_email'), FILTER_VALIDATE_EMAIL) ?: '',
            'url'   => preg_match('#\Ahttps?://#i', $url) ? $url : '',
        ];

        return self::isOn() && implode('', $data) !== '' ? self::render('contact', $data + ['name' => self::text('brand_name')]) : '';
    }

    private static function render(string $layout, array $data): string
    {
        // Without a path: Joomla puts a given path before the overrides of the template.
        return LayoutHelper::render('corkwall.' . $layout, $data, '', ['component' => 'com_corkwall', 'client' => 0]);
    }

    private static function logo(): string
    {
        $logo = self::text('brand_logo');

        return $logo === '' ? '' : (string) HTMLHelper::_('cleanImageURL', $logo)->url;
    }

    private static function textOn(string $color): string
    {
        return Style::isDark($color) ? '#ffffff' : '#000000';
    }

    private static function text(string $name): string
    {
        return trim((string) self::params()->get($name, ''));
    }

    private static function choice(string $name, string $default = ''): string
    {
        return self::text($name) ?: $default;
    }

    private static function params(): Registry
    {
        return ComponentHelper::getParams('com_corkwall');
    }
}
