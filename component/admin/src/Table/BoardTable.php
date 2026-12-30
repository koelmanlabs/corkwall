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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;

\defined('_JEXEC') or die;

class BoardTable extends Table
{
    /** Layouts on which notes have a color and a place, see default_cork.php. */
    private const WALLS = ['cork', 'custom'];

    private const MAX_PLACES = 100;

    protected $_jsonEncode = ['params'];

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

    /** The address of the map, or nothing. Only a file of this site: a map from elsewhere would tell that site who visits. */
    public function getMap(): string
    {
        $file = (int) $this->events === 1 ? HTMLHelper::_('cleanImageURL', (string) $this->map)->url : '';

        return $file === '' || preg_match('#\A([a-z][a-z0-9+.-]*:|/|\\\\)#i', $file) ? '' : Uri::root(true) . '/' . $file;
    }

    /** The places that the administrator pinned on the map. The keys are names, the values [x, y] from 0 to 1000. */
    public function getPlaces(): array
    {
        return $this->getMap() === '' ? [] : self::readPlaces($this->places);
    }

    private static function readPlaces(mixed $json): array
    {
        $rows   = \is_string($json) ? json_decode($json, true) : null;
        $places = [];
        $filter = InputFilter::getInstance();

        // The note form cleans the names that it receives in the same way.
        foreach (\is_array($rows) ? $rows : [] as $row) {
            $name = \is_array($row) && \is_string($row['name'] ?? null) ? mb_substr(trim($filter->clean($row['name'], 'string')), 0, NoteTable::MAX_PLACE) : '';

            if ($name !== '' && \count($places) < self::MAX_PLACES) {
                $places[$name] ??= array_map(static fn ($value) => max(0, min(1000, is_numeric($value) ? (int) $value : 0)), [$row['x'] ?? 0, $row['y'] ?? 0]);
            }
        }

        return $places;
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

        if (Contact::relayName($this) === '' && \in_array(Contact::RELAY, (array) (new Registry((string) $this->params))->get('contacts', []), true)) {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_CONTACT_NAME'));
        }

        if (!$this->created) {
            $this->created = Factory::getDate()->toSql();
        }

        $places = [];

        foreach (self::readPlaces($this->places) as $name => [$x, $y]) {
            $places[] = ['name' => (string) $name, 'x' => $x, 'y' => $y];
        }

        $this->places       = json_encode($places, JSON_UNESCAPED_UNICODE);
        $this->region_label = mb_substr(trim((string) $this->region_label), 0, 50);

        $this->per_page = max(4, min(60, (int) $this->per_page ?: 24));

        return parent::check();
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
            ->select($db->quoteName('photo'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $photos = $db->setQuery($query)->loadColumn();

        $notes = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__corkwall_notes'))->where($db->quoteName('board_id') . ' = ' . $id);
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__corkwall_reports'))->where($db->quoteName('note_id') . ' IN (' . $notes . ')'))->execute();

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('board_id') . ' = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $db->setQuery($query)->execute();
        array_map(Photos::delete(...), $photos);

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
