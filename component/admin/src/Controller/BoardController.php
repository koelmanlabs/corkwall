<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

class BoardController extends FormController
{
    protected $text_prefix = 'COM_CORKWALL_BOARD';

    public function menuItem(): void
    {
        $this->checkToken();

        $id    = $this->input->post->getInt('board_id');
        $user  = $this->app->getIdentity();
        $board = $this->getModel()->getTable();
        $menu  = $this->getModel('Dashboard', 'Administrator', ['ignore_request' => true])->getMenuForNewItem();

        if (!$menu || !$id || !$user->authorise('core.edit.state', 'com_corkwall.board.' . $id)
            || !$board->load($id) || (int) $board->state !== 1) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $link = 'index.php?option=com_corkwall&view=board&id=' . $id;

        // Use the same session state as Joomla's menu item type picker. Joomla saves the item after review.
        $this->app->setUserState('com_menus.edit.item.type', 'component');
        $this->app->setUserState('com_menus.edit.item.link', $link);
        $this->app->setUserState('com_menus.edit.item.data', [
            'id'        => 0,
            'title'     => $board->title,
            'parent_id' => 1,
            'access'    => (int) $board->access,
            'language'  => '*',
            'published' => 1,
        ]);
        $this->setRedirect(Route::_('index.php?option=com_menus&view=item&layout=edit&client_id=0&menutype=' . rawurlencode($menu), false));
    }

    protected function allowEdit($data = [], $key = 'id')
    {
        $id = (int) ($data[$key] ?? 0);

        return $this->app->getIdentity()->authorise('core.edit', $id ? 'com_corkwall.board.' . $id : 'com_corkwall');
    }
}
