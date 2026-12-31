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
     * The language key for this board: a board with only activities or requests does not talk about notes. A text without
     * its own version for them stays as it is.
     */
    public static function key(object $board, string $key): string
    {
        $own = $key . match (true) {
            Extras::needsDay($board)                   => '_EVENT',
            Extras::isMixed($board)                    => '_MIXED',
            Purpose::of($board) === Purpose::REQUESTS => '_REQUEST',
            default                                    => '',
        };

        return Factory::getApplication()->getLanguage()->hasKey($own) ? $own : $key;
    }

    /**
     * @param object $board    The board, or a row with its columns regions, region_label, events and params.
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

        $labels = $labels === '' ? '' : '<div class="corkwall-labels">' . $labels . '</div>';
        $event  = $note->event_date && Extras::hasDays($board) ? self::event($note, $placeUrl) : '';

        if (Extras::hasDetails($board)) {
            return $labels . $event . self::details($note, $event === '' ? self::place($note, $placeUrl) : '');
        }

        return $labels . ($event === '' ? self::place($note, $placeUrl) : $event);
    }

    /**
     * When, where and how many people, as far as the author said so.
     *
     * @param string $place The place as HTML, or nothing.
     */
    private static function details(object $note, string $place): string
    {
        $people = (int) $note->people ? Text::plural('COM_CORKWALL_N_PEOPLE', (int) $note->people) : '';

        // Only the board counts these, see BoardModel.
        if ($people !== '' && ($note->responses ?? 0)) {
            $people .= ' (' . Text::plural('COM_CORKWALL_N_RESPONSES', $note->responses) . ')';
        }

        $rows = '';

        foreach (['COM_CORKWALL_WHEN' => self::escape($note->moment), 'COM_CORKWALL_WHERE' => $place, 'COM_CORKWALL_PEOPLE' => $people] as $label => $value) {
            $rows .= $value === '' ? '' : '<div><dt>' . Text::_($label) . '</dt> <dd>' . $value . '</dd></div>';
        }

        return $rows === '' ? '' : '<dl class="corkwall-details">' . $rows . '</dl>';
    }

    /** The page of one note, not made ready for the menu of the site yet. The board is for the router. */
    public static function pageLink(object $note): string
    {
        return 'index.php?option=com_corkwall&view=note&id=' . (int) $note->id . '&board_id=' . (int) $note->board_id;
    }

    /** A note in a few words, as plain text. */
    public static function summary(object $note, int $length = 80): string
    {
        return mb_strimwidth($note->title !== '' ? $note->title : (string) strtok($note->text, "\n"), 0, $length, '…');
    }

    /** The day, time and place of an activity. */
    public static function event(object $note, string $placeUrl = ''): string
    {
        $moment = trim($note->event_date . ' ' . $note->event_time);
        // Without a time zone, so it is the same for every visitor.
        $part = static fn (string $format): string => self::escape(HTMLHelper::_('date', $moment, $format, null));
        // Far away, the day and month alone are not clear.
        $year = $note->event_date > Factory::getDate('+300 days')->format('Y-m-d') ? ' ' . $part('Y') : '';
        $time = $note->event_time === '' ? '' : ' ' . $part(Text::_('COM_CORKWALL_TIME_FORMAT'));

        return '<div class="corkwall-event"><time class="corkwall-day" datetime="' . self::escape(str_replace(' ', 'T', $moment)) . '"><span>' . $part('M') . '</span> <b>' . $part('j') . '</b></time>'
            . '<div><strong>' . $part('D') . $year . $time . '</strong>'
            . self::place($note, $placeUrl) . '</div></div>';
    }

    /** The title of an event of JEM with its link, its last day if it takes longer, and if it is cancelled or postponed. */
    public static function jemEvent(object $event): string
    {
        return '<a href="' . self::escape($event->url) . '">' . self::escape(self::summary($event)) . '</a>'
            . ($event->status === '' ? '' : ' <strong class="corkwall-jem-status">' . Text::_($event->status) . '</strong>')
            . ($event->last_date === '' ? '' : '<small>' . Text::sprintf('COM_CORKWALL_JEM_UNTIL', self::escape(HTMLHelper::_('date', $event->last_date, Text::_('DATE_FORMAT_LC3'), null))) . '</small>');
    }

    private static function place(object $note, string $url): string
    {
        // A marker of the author does not need a name.
        $name = $note->place === '' && $url !== '' ? Text::_('COM_CORKWALL_ON_MAP') : self::escape($note->place);

        return $name === '' ? '' : '<span class="corkwall-place">' . ($url === '' ? $name : '<a href="' . self::escape($url) . '">' . $name . '</a>') . '</span>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}
