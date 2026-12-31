<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Plugin\Content\Corkwall\Extension;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** Replaces {corkwall 3} or {corkwall 3,10} in an article with notes of that board, as the module shows them. */
final class Corkwall extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const CODE = '\{corkwall\s+(\d{1,9})(?:\s*,\s*(\d{1,2}))?\s*\}';

    private const COUNT = 5;

    /** The boards that this visitor may see. */
    private ?array $boards = null;

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'addNotes'];
    }

    public function addNotes(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();

        if (!\is_object($item) || !\is_string($item->text ?? null) || stripos($item->text, '{corkwall ') === false) {
            return;
        }

        // Smart Search shows texts to others than who may see the board.
        $canShow = $event->getContext() !== 'com_finder.indexer' && $this->getApplication()->isClient('site') && ComponentHelper::isEnabled('com_corkwall');

        // An editor puts the code in a paragraph, and a list cannot be in one.
        $item->text = preg_replace_callback(
            '#<p[^>]*>(?:\s|&nbsp;)*' . self::CODE . '(?:\s|&nbsp;)*</p>|' . self::CODE . '#i',
            fn (array $part): string => $canShow ? $this->render((int) ($part[1] ?: $part[3]), (int) (($part[2] ?? '') ?: ($part[4] ?? self::COUNT))) : '',
            $item->text
        ) ?? $item->text;
    }

    /** Nothing for visitors who may not see the board. */
    private function render(int $boardId, int $count): string
    {
        $this->boards ??= $this->getApplication()->bootComponent('com_corkwall')->getMVCFactory()
            ->createModel('Boards', 'Site', ['ignore_request' => true])->getBoards();
        $board = $this->boards[$boardId] ?? null;

        if (!$board) {
            return '';
        }

        $module = (object) [
            'id'        => 0,
            'title'     => $board->title,
            'module'    => 'mod_corkwall',
            'name'      => 'corkwall',
            'position'  => '',
            'content'   => '',
            'showtitle' => 0,
            'menuid'    => 0,
            'params'    => json_encode(['board' => $boardId, 'count' => $count, 'show' => (int) $board->events === 1 ? 'activities' : 'notes', 'layout' => '_:default']),
        ];

        return '<div class="corkwall-in-article">' . ModuleHelper::renderModule($module, ['style' => 'none']) . '</div>';
    }
}
