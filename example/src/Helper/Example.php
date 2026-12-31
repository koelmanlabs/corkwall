<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Corkwall\Example\Helper;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Filesystem\File;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

/**
 * An example for a new site: the boards of a community centre that does not exist. Its boards and notes have
 * demo = 1, so removing the example leaves everything else alone. The texts are in plg_corkwall_example_texts.ini.
 */
final class Example
{
    private const IMAGES = 'media/plg_corkwall_example/';

    /** Where the pictures were in 1.10.0-beta2 to beta6. */
    private const OLD_IMAGES = 'media/com_corkwall/demo/';

    /** A copy of the map, for boards that stay after the plugin is gone. */
    private const MAP_COPY = 'images/corkwall-map.svg';

    /** Name => where it is on map.svg, from 0 to 1000. */
    private const PLACES = ['CENTRE' => [482, 255], 'LIBRARY' => [200, 255], 'PARK' => [742, 230], 'KITCHEN' => [385, 845], 'FIELD' => [868, 840]];

    /** Text => days from now, time, place, region, topic, author. The picture has the name of the text. */
    private const ACTIVITIES = [
        'COFFEE'   => [2, '10:30', 'CENTRE', 'NORTH', 'MEET', 'Anna'],
        'KNITTING' => [4, '19:30', 'LIBRARY', 'NORTH', 'CREATIVE', 'Johanna'],
        'SOUP'     => [7, '17:30', 'KITCHEN', 'SOUTH', 'FOOD', 'Fatima'],
        'BIRDS'    => [9, '09:30', 'PARK', 'EAST', 'OUTDOORS', 'Sam'],
        'GAMES'    => [13, '20:00', 'CENTRE', 'NORTH', 'MEET', 'Karim'],
        'REPAIR'   => [15, '13:00', 'CENTRE', 'NORTH', 'GREEN', 'Tess'],
        'CRAFTS'   => [19, '14:00', 'LIBRARY', 'NORTH', 'CHILDREN', 'Anna'],
        'FILM'     => [23, '20:00', 'CENTRE', 'NORTH', 'MEET', 'Karim'],
        'RUNNING'  => [27, '10:00', 'FIELD', 'SOUTH', 'OUTDOORS', 'Tess'],
    ];

    /** Text => topic, author, color, shape, x, y, picture. The oldest first. */
    private const NOTES = [
        'CHAIRS'     => ['WANTED', 'Anna', 'yellow', 'torn', 985, 202, ''],
        'FORMS'      => ['HELP', 'Sam', 'blue', 'lined', 665, 190, ''],
        'WOOL'       => ['OFFERED', 'Johanna', 'pink', 'polaroid', 340, 206, 'knitting'],
        'DOG'        => ['HELP', 'Anna', 'orange', 'fold', 20, 196, ''],
        'BABYSITTER' => ['WANTED', 'Fatima', 'green', 'torn', 985, 10, ''],
        'DRILL'      => ['OFFERED', 'Karim', 'yellow', 'sticky', 665, 0, ''],
        'CROCHET'    => ['WANTED', 'Tess', 'pink', 'tape', 340, 14, ''],
        'BIKE'       => ['OFFERED', 'Sam', 'blue', 'polaroid', 20, 4, 'bike'],
    ];

    /** Text => topic, author, contact, fulfilled. The oldest first. */
    private const VACANCIES = [
        'DRIVER'   => ['ONCE', 'Karim', Contact::NAME, 1],
        'LANGUAGE' => ['WEEKLY', 'Samira', Contact::RELAY, 0],
        'GARDEN'   => ['ONCE', 'Tess', Contact::NAME, 0],
        'BUDDY'    => ['WEEKLY', 'Mr. Jansen', Contact::RELAY, 0],
        'HOST'     => ['WEEKLY', 'Anna', Contact::NAME, 0],
    ];

    /** Text => topic, author, days from now or null, time, words for when, place, people, fulfilled. The oldest first. */
    private const REQUESTS = [
        'SOFA'      => ['JOBS', 'Sam', null, '', '', '', 2, 1],
        'LADDER'    => ['BORROW', 'Karim', null, '', '', '', 0, 0],
        'HEDGE'     => ['JOBS', 'Johanna', null, '', 'HEDGE_WHEN', '', 1, 0],
        'BADMINTON' => ['SPORTS', 'Tess', null, '', 'BADMINTON_WHEN', 'FIELD', 3, 0],
        'CURRY'     => ['COOKING', 'Fatima', 8, '18:00', '', 'KITCHEN', 4, 0],
    ];

    private const RELAY = 'desk';

    private ?Language $texts = null;

    /** How many notes the current board has. */
    private int $slot = 0;

    public function __construct(private DatabaseInterface $db)
    {
    }

    /** Loading makes boards, and removing deletes them. */
    public static function isAllowed(User $user): bool
    {
        return $user->authorise('core.create', 'com_corkwall') && $user->authorise('core.edit.state', 'com_corkwall') && $user->authorise('core.delete', 'com_corkwall');
    }

    public function isLoaded(): bool
    {
        return $this->ids('boards') || $this->ids('notes');
    }

    /** The boards of the example that are published, with id and title. */
    public function getBoards(): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'title']))
            ->from($this->db->quoteName('#__corkwall_boards'))
            ->where([$this->db->quoteName('demo') . ' = 1', $this->db->quoteName('state') . ' = 1'])
            ->order($this->db->quoteName('id'));

        return $this->db->setQuery($query)->loadObjectList();
    }

    /** Returns false if the example is there already. After an error, nothing of it is left. */
    public function load(): bool
    {
        if ($this->isLoaded()) {
            return false;
        }

        // Joomla locks tables while it stores the permissions of a board, which would end a transaction.
        $activities = $this->addActivityBoard();

        // Somebody who clicks twice wants one example. The first request goes on.
        if (min($this->ids('boards')) < (int) $activities->id) {
            $activities->delete();

            return false;
        }

        try {
            $this->addActivities($activities);
            $this->addNotes($this->addNoticeboard());
            $this->addRequests($this->addRequestBoard());
            $this->addVacancies($this->addVolunteerBoard());
        } catch (\Throwable $e) {
            $this->remove();

            throw $e;
        }

        return true;
    }

    /** Deletes the example. Returns the titles of its boards that stay, because they have other notes too. */
    public function remove(): array
    {
        foreach ($this->ids('notes') as $id) {
            (new NoteTable($this->db))->delete($id);
        }

        $kept = [];

        foreach ($this->ids('boards') as $id) {
            $board = new BoardTable($this->db);

            if (!$board->load($id)) {
                continue;
            }

            $query = $this->db->getQuery(true)
                ->select('COUNT(*)')
                ->from($this->db->quoteName('#__corkwall_notes'))
                ->where($this->db->quoteName('board_id') . ' = ' . $id);

            if (!(int) $this->db->setQuery($query)->loadResult()) {
                $board->delete();
                continue;
            }

            // From now on it is a board like any other.
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__corkwall_boards'))
                ->set($this->db->quoteName('demo') . ' = 0')
                ->where($this->db->quoteName('id') . ' = ' . $id);
            $this->db->setQuery($query)->execute();
            $kept[] = $board->title;
        }

        return $kept;
    }

    /** An example from a beta of CorkWall itself keeps its map. */
    public function adopt(): void
    {
        $this->changeMap(self::OLD_IMAGES . 'map.svg', self::IMAGES . 'map.svg');
    }

    /** Boards that stay on the site keep the map when the files of this plugin go. */
    public function keepMap(): void
    {
        $map   = self::IMAGES . 'map.svg';
        $query = $this->db->getQuery(true)
            ->select('COUNT(*)')
            ->from($this->db->quoteName('#__corkwall_boards'))
            ->where($this->db->quoteName('map') . ' = ' . $this->db->quote($map));

        if (!(int) $this->db->setQuery($query)->loadResult()) {
            return;
        }

        // A file that is there already stays as it is.
        if (is_file(JPATH_ROOT . '/' . self::MAP_COPY) || File::copy(JPATH_ROOT . '/' . $map, JPATH_ROOT . '/' . self::MAP_COPY)) {
            $this->changeMap($map, self::MAP_COPY);
        }
    }

    private function changeMap(string $from, string $to): void
    {
        $query = $this->db->getQuery(true)
            ->update($this->db->quoteName('#__corkwall_boards'))
            ->set($this->db->quoteName('map') . ' = ' . $this->db->quote($to))
            ->where($this->db->quoteName('map') . ' = ' . $this->db->quote($from));
        $this->db->setQuery($query)->execute();
    }

    private function addActivityBoard(): BoardTable
    {
        $places = [];

        foreach (self::PLACES as $key => [$x, $y]) {
            $places[] = ['name' => $this->text($key), 'x' => $x, 'y' => $y];
        }

        return $this->addBoard('ACTIVITIES', [
            'events'   => 1,
            'photos'   => 1,
            'regions'  => $this->lines(['NORTH', 'EAST', 'SOUTH']),
            'topics'   => $this->lines(['MEET', 'CREATIVE', 'FOOD', 'CHILDREN', 'OUTDOORS', 'GREEN']),
            'map_type' => 'image',
            'map'      => self::IMAGES . 'map.svg',
            'places'   => json_encode($places),
        ], ['purpose' => Purpose::ALL, 'titles' => 1]);
    }

    private function addNoticeboard(): BoardTable
    {
        return $this->addBoard('NOTICEBOARD', [
            'layout' => 'cork',
            'photos' => 1,
            'topics' => $this->lines(['OFFERED', 'WANTED', 'HELP']),
        ], ['purpose' => Purpose::AREA]);
    }

    private function addRequestBoard(): BoardTable
    {
        return $this->addBoard('REQUESTS', ['topics' => $this->lines(['COOKING', 'SPORTS', 'JOBS', 'BORROW'])], [
            'purpose' => Purpose::REQUESTS,
            'details' => 1,
            'respond' => 1,
            'titles'  => 1,
            'fulfil'  => 1,
        ]);
    }

    private function addVolunteerBoard(): BoardTable
    {
        return $this->addBoard('VOLUNTEERS', ['topics' => $this->lines(['ONCE', 'WEEKLY'])], [
            'purpose'      => Purpose::BANK,
            'titles'       => 1,
            'fulfil'       => 1,
            'max_text'     => 1000,
            'contacts'     => [Contact::NAME, Contact::ANONYMOUS, Contact::RELAY],
            'relays'       => [['id' => self::RELAY, 'name' => $this->text('DESK'), 'user' => 0]],
            'relay_notice' => 0,
        ]);
    }

    private function addActivities(BoardTable $board): void
    {
        $today = Factory::getDate('now', Factory::getApplication()->get('offset', 'UTC'));
        $age   = 0;

        foreach (self::ACTIVITIES as $key => [$days, $time, $place, $region, $topic, $author]) {
            $this->addNote($board, $key, ++$age, [
                'title'       => $this->text($key . '_TITLE'),
                'event_date'  => (clone $today)->modify('+' . $days . ' days')->format('Y-m-d', true),
                'event_time'  => $time,
                'place'       => $this->text($place),
                'region'      => $this->text($region),
                'topic'       => $this->text($topic),
                'author_name' => $author,
            ], strtolower($key));
        }
    }

    private function addNotes(BoardTable $board): void
    {
        $age = \count(self::NOTES);

        foreach (self::NOTES as $key => [$topic, $author, $color, $shape, $x, $y, $picture]) {
            $this->addNote($board, $key, $age--, [
                'topic'       => $this->text($topic),
                'author_name' => $author,
                'color'       => $color,
                'shape'       => $shape,
                'pos_x'       => $x,
                'pos_y'       => $y,
            ], $picture);
        }
    }

    private function addRequests(BoardTable $board): void
    {
        $today = Factory::getDate('now', Factory::getApplication()->get('offset', 'UTC'));
        $age   = \count(self::REQUESTS);

        foreach (self::REQUESTS as $key => [$topic, $author, $days, $time, $moment, $place, $people, $fulfilled]) {
            $this->addNote($board, $key, $age--, [
                'title'       => $this->text($key . '_TITLE'),
                'topic'       => $this->text($topic),
                'author_name' => $author,
                'event_date'  => $days === null ? null : (clone $today)->modify('+' . $days . ' days')->format('Y-m-d', true),
                'event_time'  => $time,
                'moment'      => $moment === '' ? '' : $this->text($moment),
                'place'       => $place === '' ? '' : $this->text($place),
                'people'      => $people,
                'fulfilled'   => $fulfilled,
            ]);
        }
    }

    private function addVacancies(BoardTable $board): void
    {
        $age = 2 * \count(self::VACANCIES);

        foreach (self::VACANCIES as $key => [$topic, $author, $contact, $fulfilled]) {
            $this->addNote($board, $key, $age, [
                'title'       => $this->text($key . '_TITLE'),
                'topic'       => $this->text($topic),
                'author_name' => $author,
                'contact'     => $contact,
                'relay'       => $contact === Contact::RELAY ? self::RELAY : '',
                'fulfilled'   => $fulfilled,
            ]);
            $age -= 2;
        }
    }

    private function addBoard(string $key, array $values, array $params): BoardTable
    {
        $board = new BoardTable($this->db);
        $board->bind($values + [
            'title'        => $this->text($key),
            'description'  => $this->text($key . '_DESC'),
            'access'       => (int) Factory::getApplication()->get('access', 1),
            'max_per_user' => 25,
            'params'       => $params + ['shape' => 'mix', 'author_shape' => 1],
            'demo'         => 1,
        ]);
        $board->check();
        $board->store();
        $this->slot = 0;

        return $board;
    }

    /** @param int $age How many days ago the note was made. */
    private function addNote(BoardTable $board, string $key, int $age, array $values, string $picture = ''): void
    {
        $created = Factory::getDate('-' . $age . ' days')->toSql();
        $note    = new NoteTable($this->db);
        $note->bind($values + [
            'board_id' => (int) $board->id,
            'text'     => $this->text($key),
            'photo'    => $picture !== '' && Photos::isAvailable() ? Photos::copy(JPATH_ROOT . '/' . self::IMAGES . $picture . '.png') : '',
            'created'  => $created,
            // Not now: members who follow a board receive no mail about the example.
            'posted'   => $created,
            'state'    => 1,
            'demo'     => 1,
            // Next to each other, if the administrator makes it a cork board: four in each of the six rows of a page.
            'pos_x'    => intdiv(1000 * ($this->slot % 4), 3),
            'pos_y'    => 200 * intdiv($this->slot, 4),
        ]);
        $this->slot++;

        try {
            $note->check();
            $note->publish_down = $note->getExpiry($board);
            $note->store();
        } catch (\Throwable $e) {
            Photos::delete($note->photo);

            throw $e;
        }
    }

    /** The IDs of what belongs to the example, also in the trash. */
    private function ids(string $table): array
    {
        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName('id'))
            ->from($this->db->quoteName('#__corkwall_' . $table))
            ->where($this->db->quoteName('demo') . ' = 1');

        return array_map('intval', $this->db->setQuery($query)->loadColumn());
    }

    private function lines(array $keys): string
    {
        return implode("\n", array_map($this->text(...), $keys));
    }

    /** Visitors read these texts, so they are in the language of the site, or else in English. */
    private function text(string $key): string
    {
        if (!$this->texts) {
            $tag         = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
            $this->texts = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
            $this->texts->load('plg_corkwall_example_texts', JPATH_PLUGINS . '/corkwall/example');
        }

        return $this->texts->_('PLG_CORKWALL_EXAMPLE_' . $key);
    }
}
