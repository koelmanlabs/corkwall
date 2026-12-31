<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Finder\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Finder\AfterChangeStateEvent;
use Joomla\CMS\Factory;
use Joomla\Component\Finder\Administrator\Indexer\Adapter;
use Joomla\Component\Finder\Administrator\Indexer\Indexer;
use Joomla\Component\Finder\Administrator\Indexer\Result;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\QueryInterface;
use Joomla\Event\Event;
use Joomla\Event\SubscriberInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;

\defined('_JEXEC') or die;

/** Puts the notes that everybody with access to their board can see in Smart Search, without names and phone numbers. */
final class Corkwall extends Adapter implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const CHUNK = 200;

    protected $context = 'Corkwall';

    protected $extension = 'com_corkwall';

    /** Only makes the address by which Smart Search knows a note. The link of a result goes to the board. */
    protected $layout = 'note';

    protected $type_title = 'Noticeboard';

    protected $table = '#__corkwall_notes';

    protected $autoloadLanguage = true;

    /** @var BoardTable[] */
    private array $boards = [];

    public static function getSubscribedEvents(): array
    {
        return parent::getSubscribedEvents() + [
            'onFinderChangeState'   => 'removeIfDisabled',
            'onCorkwallNotesChange' => 'updateNotes',
            'onCorkwallBoardChange' => 'updateBoard',
        ];
    }

    /** A note that nobody finds on the board any more also leaves the index. */
    public function updateNotes(Event $event): void
    {
        foreach (array_chunk($event->getArgument('ids'), self::CHUNK) as $ids) {
            $this->updateChunk($ids);
        }
    }

    /** The texts stay the same, so this does not index the notes again. */
    public function updateBoard(Event $event): void
    {
        $id = (int) $event->getArgument('id');
        unset($this->boards[$id]);
        $board = $this->getBoard($id);

        if (!$board) {
            return;
        }

        $query = $this->db->getQuery(true)
            ->select($this->db->quoteName(['id', 'fulfilled']))
            ->from($this->db->quoteName($this->table))
            ->where($this->db->quoteName('board_id') . ' = ' . $id);
        $notes = $this->db->setQuery($query)->loadObjectList();
        $shown = array_filter($notes, static fn (object $note): bool => !Extras::isFulfilled($board, $note));

        $this->changeNotes(array_column($shown, 'id'), (int) $board->state === 1 ? 1 : 0, (int) $board->access);
        $this->changeNotes(array_column(array_diff_key($notes, $shown), 'id'), 0, (int) $board->access);
    }

    /** Turned off, the plugin can no longer take notes away that leave the board. */
    public function removeIfDisabled(AfterChangeStateEvent $event): void
    {
        if ($event->getContext() !== 'com_plugins.plugin' || (int) $event->getValue() !== 0) {
            return;
        }

        if (\in_array('corkwall', array_map($this->getPluginType(...), (array) $event->getPks()), true)) {
            $query = $this->db->getQuery(true)->select($this->db->quoteName('id'))->from($this->db->quoteName($this->table));
            $this->removeNotes($this->db->setQuery($query)->loadColumn());
        }
    }

    protected function setup()
    {
        return true;
    }

    protected function index(Result $item)
    {
        $board = ComponentHelper::isEnabled($this->extension) ? $this->getBoard((int) $item->board_id) : null;

        if (!$board) {
            return;
        }

        $item->url      = $this->getUrl($item->id, $this->extension, $this->layout);
        $item->route    = Uddeim::getNoteLink($item);
        $item->language = '*';
        $item->state    = (int) $board->state === 1 && !Extras::isFulfilled($board, $item) ? 1 : 0;
        $item->access   = (int) $board->access;
        $item->title    = self::clean(Labels::summary($item));
        $item->summary  = self::clean($item->text);
        $item->place    = $board->usesPlace() ? $item->place : '';
        $item->text     = '';

        foreach (['topic', 'region', 'place'] as $field) {
            $item->addInstruction(Indexer::META_CONTEXT, $field);
        }

        $item->addTaxonomy('Type', $this->type_title);
        $this->indexer->index($item);
    }

    protected function getListQuery($query = null)
    {
        if ($query instanceof QueryInterface) {
            return $query;
        }

        $db  = $this->db;
        $now = $db->quote(Factory::getDate()->toSql());

        return $db->getQuery(true)
            ->select($db->quoteName(['a.id', 'a.board_id', 'a.title', 'a.text', 'a.topic', 'a.region', 'a.place', 'a.fulfilled']))
            ->select($db->quoteName(['a.posted', 'a.publish_down'], ['start_date', 'publish_end_date']))
            ->from($db->quoteName($this->table, 'a'))
            ->where($db->quoteName('a.state') . ' = 1')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > ' . $now . ')')
            ->order($db->quoteName('a.id'));
    }

    /**
     * Joomla shows the title and text of a result as HTML, and decodes entities in the text first. A note can have
     * any characters, so here it gets none that can become HTML.
     */
    private static function clean(string $text): string
    {
        return preg_replace('/&(?=\S)/', '& ', strtr($text, ['<' => '‹', '>' => '›']));
    }

    private function getBoard(int $id): ?BoardTable
    {
        if (!isset($this->boards[$id])) {
            $board = new BoardTable($this->db);

            if (!$board->open($id)) {
                return null;
            }

            $this->boards[$id] = $board;
        }

        return $this->boards[$id];
    }

    private function updateChunk(array $ids): void
    {
        $query = $this->getListQuery()->whereIn($this->db->quoteName('a.id'), $ids);
        $items = $this->getItems(0, \count($ids), $query);

        $this->removeNotes(array_diff($ids, array_map(static fn (Result $item): int => (int) $item->id, $items)));

        if (!$items) {
            return;
        }

        // Smart Search uses one table for the words of all requests, and members can post at the same time.
        $lock = fopen(Factory::getApplication()->get('tmp_path') . '/corkwall-search.lock', 'c');

        if ($lock) {
            flock($lock, LOCK_EX);
        }

        try {
            $this->setup();
            array_map($this->index(...), $items);
        } finally {
            if ($lock) {
                fclose($lock);
            }
        }
    }

    private function removeNotes(array $ids): void
    {
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            $query = $this->db->getQuery(true)
                ->select($this->db->quoteName('link_id'))
                ->from($this->db->quoteName('#__finder_links'))
                ->where($this->db->quoteName('url') . ' IN (' . $this->urls($chunk) . ')');

            foreach ($this->db->setQuery($query)->loadColumn() as $link) {
                $this->indexer->remove($link, false);
            }
        }
    }

    private function changeNotes(array $ids, int $state, int $access): void
    {
        foreach (array_chunk($ids, self::CHUNK) as $chunk) {
            $query = $this->db->getQuery(true)
                ->update($this->db->quoteName('#__finder_links'))
                ->set([$this->db->quoteName('state') . ' = ' . $state, $this->db->quoteName('access') . ' = ' . $access])
                ->where($this->db->quoteName('url') . ' IN (' . $this->urls($chunk) . ')');
            $this->db->setQuery($query)->execute();
        }
    }

    private function urls(array $ids): string
    {
        return implode(',', array_map(fn ($id): string => $this->db->quote($this->getUrl((int) $id, $this->extension, $this->layout)), $ids));
    }
}
