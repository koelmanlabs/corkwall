<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** What a note is about, as HTML: the neighbourhood, the topic, and the day and place of an activity. */
final class Labels
{
    /** What the board calls its regions, such as Neighbourhood or Village. */
    public static function regionName(object $board): string
    {
        return (string) $board->region_label !== '' ? $board->region_label : Text::_('COM_CORKWALL_FIELD_REGION');
    }

    public static function allRegions(object $board): string
    {
        return Text::_((string) $board->region_label !== '' ? 'COM_CORKWALL_EVERYWHERE' : 'COM_CORKWALL_ALL_REGIONS');
    }

    /**
     * @param object $board    The board, or a row with its columns regions, region_label and events.
     * @param string $placeUrl Where the place is on the map, or nothing.
     */
    public static function render(object $note, object $board, string $placeUrl = ''): string
    {
        $labels = '';

        if (trim((string) $board->regions) !== '') {
            $labels .= '<span class="corkwall-region">' . self::escape($note->region !== '' ? $note->region : self::allRegions($board)) . '</span>';
        }

        if ($note->topic !== '') {
            $labels .= '<span class="corkwall-topic">' . self::escape($note->topic) . '</span>';
        }

        return ($labels === '' ? '' : '<div class="corkwall-labels">' . $labels . '</div>')
            . ((int) $board->events === 1 && $note->event_date ? self::event($note, $placeUrl) : '');
    }

    private static function event(object $note, string $placeUrl): string
    {
        $moment = trim($note->event_date . ' ' . $note->event_time);
        // Without a time zone, so it is the same for every visitor.
        $part = static fn (string $format): string => self::escape(HTMLHelper::_('date', $moment, $format, null));
        // Far away, the day and month alone are not clear.
        $year = $note->event_date > Factory::getDate('+300 days')->format('Y-m-d') ? ' ' . $part('Y') : '';
        $time = $note->event_time === '' ? '' : ' ' . $part(Text::_('COM_CORKWALL_TIME_FORMAT'));

        $place = self::escape($note->place);
        $place = $placeUrl === '' ? $place : '<a href="' . self::escape($placeUrl) . '">' . $place . '</a>';

        return '<div class="corkwall-event"><time class="corkwall-day" datetime="' . self::escape(str_replace(' ', 'T', $moment)) . '"><span>' . $part('M') . '</span> <b>' . $part('j') . '</b></time>'
            . '<div><strong>' . $part('D') . $year . $time . '</strong>'
            . ($note->place === '' ? '' : '<span class="corkwall-place">' . $place . '</span>') . '</div></div>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
