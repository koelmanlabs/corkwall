<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Table;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Event\DispatcherInterface;
use Joomla\Registry\Registry;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Search;

\defined('_JEXEC') or die;

class BoardTable extends Table
{
    /** Layouts on which notes have a color and a place, see default_cork.php. */
    private const WALLS = ['cork', 'custom'];

    private const MAX_PLACES = 100;

    /** The map of OpenStreetMap ends here. */
    private const MAX_LATITUDE = 85;

    /** The Netherlands. */
    private const DEFAULT_VIEW = [52.2, 5.3, 7];

    /** Values of own_marker. With 0, authors cannot place a marker. */
    private const MARKER_ROUNDED = 1;

    private const MARKER_EXACT = 2;

    protected $_jsonEncode = ['params'];

    private bool $isReadOnly = false;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__corkwall_boards', 'id', $db, $dispatcher);

        $this->setColumnAlias('published', 'state');
    }

    public function bind($src, $ignore = [])
    {
        if (\is_array($src) && isset($src['rules']) && \is_array($src['rules'])) {
            $this->setRules(new Rules($src['rules']));
        }

        return parent::bind($src, $ignore);
    }

    /** Loads the board as visitors have it: without the settings that its purpose hides. Use load() to change the board. */
    public function open(int $id): bool
    {
        $this->isReadOnly = $this->load($id);

        if ($this->isReadOnly) {
            Purpose::apply($this);
        }

        return $this->isReadOnly;
    }

    public function store($updateNulls = false)
    {
        // This would erase the hidden settings.
        if ($this->isReadOnly) {
            throw new \LogicException('A board from open() cannot be stored.');
        }

        if (!parent::store($updateNulls)) {
            return false;
        }

        Search::boardChanged((int) $this->id);

        return true;
    }

    /** Joomla changes the state from a list without store(). */
    public function publish($pks = null, $state = 1, $userId = 0)
    {
        if (!parent::publish($pks, $state, $userId)) {
            return false;
        }

        array_map(Search::boardChanged(...), array_map('intval', (array) ($pks ?? $this->id)));

        return true;
    }

    public function isWall(): bool
    {
        return \in_array($this->layout, self::WALLS, true);
    }

    /** The topics that an author can choose: one per line in the settings of the board. */
    public function getTopics(): array
    {
        return self::lines($this->topics);
    }

    /** The neighbourhoods, villages or departments that an author can choose, in the same way. */
    public function getRegions(): array
    {
        // The form sends * for all of them.
        return array_values(array_diff(self::lines($this->regions), ['*']));
    }

    /** Which map visitors see: image, osm, or nothing. An image without places says nothing. */
    public function getMapType(): string
    {
        return match ($this->map_type) {
            'osm'   => 'osm',
            'image' => $this->getPlaces() ? 'image' : '',
            default => '',
        };
    }

    /** If notes on this board can have a place. */
    public function usesPlace(): bool
    {
        return Extras::hasDays($this) || $this->getMapType() !== '';
    }

    /** The address of the image, or nothing. Only a file of this site: an image from elsewhere would tell that site who visits. */
    public function getMapImage(): string
    {
        $file = $this->map_type === 'image' ? HTMLHelper::_('cleanImageURL', (string) $this->map)->url : '';

        return $file === '' || preg_match('#\A([a-z][a-z0-9+.-]*:|/|\\\\)#i', $file) ? '' : Uri::root(true) . '/' . $file;
    }

    /**
     * The places that the administrator pinned on the map. The keys are names.
     * The values are [x, y] from 0 to 1000 on an image, and [latitude, longitude] on OpenStreetMap.
     */
    public function getPlaces(): array
    {
        if ($this->map_type === 'osm') {
            return self::readOsm($this->osm)['places'];
        }

        return $this->getMapImage() === '' ? [] : self::readPlaces($this->places);
    }

    /** Where OpenStreetMap starts: [latitude, longitude, zoom]. */
    public function getView(): array
    {
        return self::readOsm($this->osm)['view'];
    }

    /**
     * The marker of an author as this board allows it, or nothing. Without an exact place, it is rounded
     * to about 100 metres, so it does not point to one house.
     */
    public function cleanMarker(string $marker): string
    {
        $exact = (int) $this->own_marker === self::MARKER_EXACT;

        if ($this->map_type !== 'osm' || (!$exact && (int) $this->own_marker !== self::MARKER_ROUNDED)) {
            return '';
        }

        if (!preg_match('/\A(-?\d{1,2}(?:\.\d{1,20})?),(-?\d{1,3}(?:\.\d{1,20})?)\z/', $marker, $part) || abs((float) $part[1]) > self::MAX_LATITUDE || abs((float) $part[2]) > 180) {
            return '';
        }

        // A marker that was rounded before stays recognizable.
        return \sprintf($exact && !self::isRounded($marker) ? '%.5F,%.5F' : '%.3F,%.3F', $part[1], $part[2]);
    }

    /** If a marker shows only roughly where something is. */
    public static function isRounded(string $marker): bool
    {
        return (bool) preg_match('/\.\d{3},-?\d+\.\d{3}\z/', $marker);
    }

    private static function readPlaces(mixed $json): array
    {
        $places = [];

        foreach (self::rows(\is_string($json) ? json_decode($json, true) : null) as $name => $row) {
            $places[$name] = [self::limit($row['x'] ?? 0, 0, 1000), self::limit($row['y'] ?? 0, 0, 1000)];
        }

        return $places;
    }

    private static function readOsm(mixed $json): array
    {
        $data   = \is_string($json) ? json_decode($json, true) : null;
        $view   = \is_array($data['view'] ?? null) && \count($data['view']) === 3 ? array_values($data['view']) : self::DEFAULT_VIEW;
        $places = [];

        foreach (self::rows($data['places'] ?? null) as $name => $row) {
            $places[$name] = [self::limit($row['lat'] ?? 0, -self::MAX_LATITUDE, self::MAX_LATITUDE, 5), self::limit($row['lng'] ?? 0, -180, 180, 5)];
        }

        return [
            'view'   => [self::limit($view[0], -self::MAX_LATITUDE, self::MAX_LATITUDE, 5), self::limit($view[1], -180, 180, 5), (int) self::limit($view[2], 0, 19)],
            'places' => $places,
        ];
    }

    /** The rows with a name, which is their key. The note form cleans the names that it receives in the same way. */
    private static function rows(mixed $rows): array
    {
        $filter = InputFilter::getInstance();
        $named  = [];

        foreach (\is_array($rows) ? $rows : [] as $row) {
            $name = \is_array($row) && \is_string($row['name'] ?? null) ? mb_substr(trim($filter->clean($row['name'], 'string')), 0, NoteTable::MAX_PLACE) : '';

            if ($name !== '' && \count($named) < self::MAX_PLACES) {
                $named[$name] ??= $row;
            }
        }

        return $named;
    }

    private static function limit(mixed $value, float $min, float $max, int $decimals = 0): float|int
    {
        $value = max($min, min($max, is_numeric($value) ? (float) $value : 0));

        return $decimals ? round($value, $decimals) : (int) $value;
    }

    private static function lines(?string $text): array
    {
        $lines = array_map(static fn ($line) => mb_substr(trim($line), 0, 100), explode("\n", (string) $text));

        return array_values(array_unique(array_filter($lines, 'strlen')));
    }

    /** When a note that is on the board from now on disappears, or null. */
    public function getExpiry(): ?string
    {
        return $this->lifetime ? Factory::getDate('+' . (int) $this->lifetime . ' days')->toSql() : null;
    }

    public function check()
    {
        $this->title = trim((string) $this->title);

        if ($this->title === '') {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_TITLE'));
        }

        $this->checkRelays();

        if (!$this->created) {
            $this->created = Factory::getDate()->toSql();
        }

        $places = [];

        foreach (self::readPlaces($this->places) as $name => [$x, $y]) {
            $places[] = ['name' => (string) $name, 'x' => $x, 'y' => $y];
        }

        $osm           = self::readOsm($this->osm);
        $osm['places'] = array_map(
            static fn ($name, array $place) => ['name' => (string) $name, 'lat' => $place[0], 'lng' => $place[1]],
            array_keys($osm['places']),
            $osm['places']
        );

        $this->places       = json_encode($places, JSON_UNESCAPED_UNICODE);
        $this->osm          = json_encode($osm, JSON_UNESCAPED_UNICODE);
        $this->map_type     = \in_array($this->map_type, ['image', 'osm'], true) ? $this->map_type : '';
        $this->region_label = mb_substr(trim((string) $this->region_label), 0, 50);

        $this->per_page = max(4, min(60, (int) $this->per_page ?: 24));

        return parent::check();
    }

    /** Gives new contact people an ID. */
    private function checkRelays(): void
    {
        $params = new Registry($this->params);
        $relays = Contact::relays($this);

        if (!$relays && Purpose::has($this, 'contact') && \in_array(Contact::RELAY, (array) $params->get('contacts', []), true)) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_CONTACT_NAME'));
        }

        $params->set('relays', array_map(static fn ($id, array $relay): array => ['id' => (string) $id] + $relay, array_keys($relays), $relays));
        $params->remove('contact_name');
        $params->remove('contact_user');
        $this->params = $params->toString();
    }

    /** The notes of a board go with it. */
    public function delete($pk = null)
    {
        $id = (int) ($pk ?? $this->id);

        if (!parent::delete($pk)) {
            return false;
        }

        $db     = $this->getDatabase();
        $query  = $db->getQuery(true)
            ->select($db->quoteName(['id', 'photo']))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $deleted = $db->setQuery($query)->loadObjectList();

        $notes = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__corkwall_notes'))->where($db->quoteName('board_id') . ' = ' . $id);
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__corkwall_reports'))->where($db->quoteName('note_id') . ' IN (' . $notes . ')'))->execute();
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__corkwall_responses'))->where($db->quoteName('note_id') . ' IN (' . $notes . ')'))->execute();
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__corkwall_favourites'))->where($db->quoteName('note_id') . ' IN (' . $notes . ')'))->execute();
        (new PrivateInfo($db))->deleteForNotes((string) $notes);

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
        (new Follows($db))->deleteForBoard($id);
        array_map(Photos::delete(...), array_column($deleted, 'photo'));
        Search::notesChanged(array_column($deleted, 'id'));

        return true;
    }

    protected function _getAssetName()
    {
        return 'com_corkwall.board.' . (int) $this->id;
    }

    protected function _getAssetTitle()
    {
        return $this->title;
    }

    protected function _getAssetParentId(?Table $table = null, $id = null)
    {
        $asset = new Asset($this->getDatabase());

        return $asset->loadByName('com_corkwall') ? (int) $asset->id : parent::_getAssetParentId($table, $id);
    }
}
