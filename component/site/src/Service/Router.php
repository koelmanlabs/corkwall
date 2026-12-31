<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
namespace KoelmanLabs\Component\Corkwall\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

\defined('_JEXEC') or die;

/** Every link to a board goes to its menu item, or else to the one of the list of boards, so visitors keep the menu, breadcrumbs and modules of that page. */
class Router extends RouterView
{
    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $boards = new RouterViewConfiguration('boards');
        $this->registerView($boards);
        $board = (new RouterViewConfiguration('board'))->setKey('id')->setParent($boards);
        $this->registerView($board);
        $this->registerView((new RouterViewConfiguration('note'))->setKey('id')->setParent($board, 'board_id'));

        $this->registerView(new RouterViewConfiguration('follow'));

        parent::__construct($app, $menu);

        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }

    /** The address of a board without a menu item. */
    public function getBoardSegment($id, $query): array
    {
        return [(int) $id => (string) (int) $id];
    }

    public function getBoardId($segment, $query): int
    {
        return ctype_digit((string) $segment) ? (int) $segment : 0;
    }

    /** Only a number: words of the note would stay in the address after it changed or left the board. */
    public function getNoteSegment($id, $query): array
    {
        return $this->getBoardSegment($id, $query);
    }

    public function getNoteId($segment, $query): int
    {
        return $this->getBoardId($segment, $query);
    }
}
