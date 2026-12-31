<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Board;

use Joomla\CMS\Document\Feed\FeedItem;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\AbstractView;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardsModel;

\defined('_JEXEC') or die;

/**
 * The newest notes of a board as RSS or Atom. Other sites and programs keep copies, so everybody receives what a guest
 * may see, without names, phone numbers and photos.
 */
class FeedView extends AbstractView
{
    private const MAX = 50;

    public function display($tpl = null): void
    {
        $app     = Factory::getApplication();
        $factory = $app->bootComponent('com_corkwall')->getMVCFactory();
        $id      = Request::int($app->getInput(), 'id');

        /** @var BoardTable $board */
        $board = $factory->createTable('Board', 'Administrator');

        // Whoever asks does not hear if there is a board that is not public.
        if ($id < 1 || !$board->open($id) || !Permissions::feed($board)) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_BOARD_NOT_FOUND'), 404);
        }

        /** @var BoardsModel $model */
        $model    = $factory->createModel('Boards', 'Site', ['ignore_request' => true]);
        $limit    = min(self::MAX, (int) $app->get('feed_limit', 10) ?: self::MAX);
        $document = $this->getDocument();
        $document->setTitle(self::clean($board->title));
        $document->setDescription(self::escape((string) $board->description));
        $document->link = Route::_('index.php?option=com_corkwall&view=board&id=' . $id);

        foreach ($model->getNewest([$id => $board], $limit) as $note) {
            $item              = new FeedItem();
            // Joomla takes what looks like a tag out of a title, and "I <3 tea" has none.
            $item->title       = str_replace('<', '< ', self::clean(self::getDay($note, $board) . Labels::summary($note)));
            $item->link        = Route::_(Labels::pageLink($note));
            // Stays the same if the menu of the site changes. Otherwise all notes would be new again.
            $item->guid        = Uri::root() . Labels::pageLink($note);
            $item->date        = $note->posted;
            $item->category    = array_filter([$note->topic, $note->region], 'strlen');
            $item->description = self::describe($note, $board);
            $document->addItem($item);
        }
    }

    /** The day of an activity, for programs that only show titles. */
    private static function getDay(object $note, object $board): string
    {
        if (!$note->event_date || !Extras::hasDays($board)) {
            return '';
        }

        return HTMLHelper::_('date', $note->event_date, Text::_('DATE_FORMAT_LC3'), null) . ($note->event_time === '' ? '' : ' ' . $note->event_time) . ': ';
    }

    private static function describe(object $note, object $board): string
    {
        $moment = Extras::hasDetails($board) ? $note->moment : '';
        $place  = $board->usesPlace() ? $note->place : '';
        $facts  = array_filter([$moment, $place], 'strlen');

        return ($facts ? '<p>' . self::escape(implode(', ', $facts)) . '</p>' : '') . '<p>' . nl2br(self::escape($note->text)) . '</p>';
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars(self::clean($text), ENT_QUOTES, 'UTF-8');
    }

    /** Without characters that XML does not allow. One of them would make the whole feed unreadable. */
    private static function clean(string $text): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '';
    }
}
