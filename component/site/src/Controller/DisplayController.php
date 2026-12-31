<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
    protected $default_view = 'board';

    public function display($cachable = false, $urlparams = [])
    {
        // PHP throws a whole form away if it is larger than post_max_size, so the task of the form is gone too.
        $server = $this->input->server;

        if ($this->input->getMethod() === 'POST' && !$_POST && !$_FILES && $server->getInt('CONTENT_LENGTH') > 0) {
            $this->app->enqueueMessage(Text::_('COM_CORKWALL_ERROR_PHOTO_SIZE'), 'warning');
        }

        $address = $this->getOtherAddress();

        if ($address !== null) {
            $this->setRedirect($address);

            return $this;
        }

        return parent::display($cachable, $urlparams);
    }

    /**
     * Where the visitor should go instead, or null. Links in messages do not know the menu of the site:
     * they go to the menu item of the board, also for the page of one note. Guests who may not see the board can log in first.
     */
    private function getOtherAddress(): ?string
    {
        $isPage = $this->input->getMethod() === 'GET' && $this->app->getDocument()->getType() === 'html';
        $view   = $this->input->getCmd('view', $this->default_view);
        $noteId = $view === 'note' ? Request::int($this->input, 'id') : 0;

        if (!$isPage || !\in_array($view, ['board', 'note'], true)) {
            return null;
        }

        $id = $noteId ? $this->findBoard($noteId) : Request::int($this->input, 'id');

        if ($id < 1) {
            return null;
        }

        if ($this->app->getIdentity()->guest) {
            try {
                $this->getModel('Board', 'Site', ['ignore_request' => true])->getBoard($id);
            } catch (\RuntimeException $e) {
                if ($e->getCode() !== 403) {
                    return null;
                }

                $this->app->enqueueMessage(Text::_('JGLOBAL_YOU_MUST_LOGIN_FIRST'), 'info');

                return Route::_('index.php?option=com_users&view=login&return=' . base64_encode(Uri::getInstance()->toString()), false);
            }
        }

        $menu   = $this->app->getMenu();
        $isItem = static fn (?object $item): bool => $item && $item->component === 'com_corkwall'
            && ($item->query['view'] ?? '') === 'board' && (int) ($item->query['id'] ?? 0) === $id;

        if ($isItem($menu->getActive())) {
            return null;
        }

        // Only the items that this visitor may see, in the current language.
        $items = array_filter((array) $menu->getItems('component', 'com_corkwall'), $isItem);

        if (!$items) {
            return null;
        }

        $extra = array_diff_key(Uri::getInstance()->getQuery(true), array_flip(['option', 'view', 'id', 'board_id', 'Itemid', 'lang']));
        $extra = array_filter($extra, 'is_scalar');

        $page = $noteId ? ['view' => 'note', 'id' => $noteId, 'board_id' => $id] : ['view' => 'board', 'id' => $id];

        return Route::_('index.php?' . http_build_query(['option' => 'com_corkwall', 'Itemid' => (int) reset($items)->id] + $page + $extra), false);
    }

    /** The board of a note. After the note is deleted, only its address still knows. */
    private function findBoard(int $noteId): int
    {
        try {
            return (int) $this->getModel('Board', 'Site', ['ignore_request' => true])->getNote($noteId)->board_id;
        } catch (\RuntimeException) {
            return Request::int($this->input, 'board_id');
        }
    }
}
