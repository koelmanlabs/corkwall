<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Helper;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * What a board is for. A small board only has notes, and the form of the board only shows what fits.
 * Settings that the form hides stay in the database, but are off on the board. So nothing is lost if
 * the administrator chooses another purpose for a while. See showon in board.xml for the same lists.
 */
final class Purpose
{
    public const SIMPLE = 'simple';

    public const AREA = 'area';

    public const BANK = 'bank';

    /** Small requests between members: who joins, who helps, who has something to lend. */
    public const REQUESTS = 'requests';

    /** Also for boards from before 1.8.0, which do not have a purpose. */
    public const ALL = 'all';

    /** What these purposes have. ALL has everything. */
    private const FEATURES = [
        self::SIMPLE   => [],
        self::AREA     => ['topics', 'photos', 'regions', 'events', 'map', 'private', 'follow', 'feed'],
        self::REQUESTS => ['topics', 'photos', 'respond', 'vacancies', 'details', 'private', 'follow', 'feed'],
        self::BANK     => ['topics', 'photos', 'contact', 'respond', 'vacancies', 'length', 'details', 'private', 'follow', 'feed'],
    ];

    /** The columns of a feature, and their values when it is off. */
    private const COLUMNS = [
        'topics'  => ['topics' => ''],
        'photos'  => ['photos' => 0],
        'regions' => ['regions' => ''],
        'events'  => ['events' => 0],
        'map'     => ['map_type' => ''],
    ];

    /** The same for the settings in params. The contact people stay: they may still see who wrote the notes that go through them. */
    private const PARAMS = [
        'events'    => ['jem' => 0],
        'contact'   => ['contacts' => [Contact::NAME], 'relay_notice' => 0],
        'respond'   => ['respond' => 0],
        'vacancies' => ['fulfil' => 0, 'titles' => 0],
        'length'    => ['max_text' => 500],
        'details'   => ['details' => 0],
        'private'   => ['private' => 0],
        'follow'    => ['follow' => 0],
        'feed'      => ['feed' => 0],
    ];

    public static function of(object $board): string
    {
        $purpose = (new Registry($board->params))->get('purpose');

        return \is_string($purpose) && isset(self::FEATURES[$purpose]) ? $purpose : self::ALL;
    }

    public static function has(object $board, string $feature): bool
    {
        return \in_array($feature, self::FEATURES[self::of($board)] ?? [$feature], true);
    }

    /** Turns off what the purpose of this board does not have. The board, or a row with params and some of its columns, is only for reading then. */
    public static function apply(object $board): void
    {
        foreach (self::COLUMNS as $feature => $columns) {
            foreach (self::has($board, $feature) ? [] : $columns as $column => $value) {
                if (property_exists($board, $column)) {
                    $board->$column = $value;
                }
            }
        }

        foreach (self::PARAMS as $feature => $values) {
            if (!self::has($board, $feature)) {
                $params = new Registry($board->params);
                array_map([$params, 'set'], array_keys($values), $values);
                $board->params = $params->toString();
            }
        }
    }
}
