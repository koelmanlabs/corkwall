<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\CMS\Date\Date;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;

\defined('_JEXEC') or die;

/** An activity as a file for the calendar on a phone or computer (iCalendar, RFC 5545). It does not say who wrote the note. */
final class Calendar
{
    /** A longer line continues on the next one. */
    private const LINE_BYTES = 74;

    /**
     * @param string $url  The note on the board.
     * @param string $zone The time zone of the site, which the time of the note is in.
     */
    public static function make(object $note, string $url, string $zone): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Koelmanlabs//CorkWall//EN',
            'BEGIN:VEVENT',
            'UID:corkwall-' . (int) $note->id . '@' . parse_url($url, PHP_URL_HOST),
            'DTSTAMP:' . (new Date())->format('Ymd\THis\Z'),
            $note->event_time === ''
                ? 'DTSTART;VALUE=DATE:' . str_replace('-', '', $note->event_date)
                : 'DTSTART:' . (new Date($note->event_date . ' ' . $note->event_time, $zone))->format('Ymd\THis\Z'),
            'SUMMARY:' . self::escape(Labels::summary($note)),
            'DESCRIPTION:' . self::escape($note->text . "\n\n" . $url),
            'URL:' . $url,
        ];

        if ($note->place !== '') {
            $lines[] = 'LOCATION:' . self::escape($note->place);
        }

        return implode("\r\n", array_map(self::fold(...), [...$lines, 'END:VEVENT', 'END:VCALENDAR'])) . "\r\n";
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\;', '\,', '\n', '\n', ''], $text);
    }

    private static function fold(string $line): string
    {
        $parts = [];

        while (\strlen($line) > self::LINE_BYTES) {
            // Does not cut a character in two.
            $parts[] = mb_strcut($line, 0, self::LINE_BYTES, 'UTF-8');
            $line    = substr($line, \strlen(end($parts)));
        }

        return implode("\r\n ", [...$parts, $line]);
    }
}
