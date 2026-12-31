<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;

\defined('_JEXEC') or die;

/** Members choose if they receive mail about new notes. */
class FollowController extends BaseController
{
    public function save(): void
    {
        $this->checkToken();
        $board  = $this->getModel('Board', 'Site', ['ignore_request' => true])->getBoard(Request::int($this->input->post, 'board_id'));
        $user   = $this->app->getIdentity();
        $follow = $this->follows();

        if (!Permissions::follow($user, $board)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $follow->save(
            $board,
            (int) $user->id,
            Request::int($this->input->post, 'days'),
            Request::string($this->input->post, 'topic'),
            Request::string($this->input->post, 'region')
        );
        $this->back($board, 'COM_CORKWALL_FOLLOW_SAVED');
    }

    public function stop(): void
    {
        $this->checkToken();
        $board = $this->getModel('Board', 'Site', ['ignore_request' => true])->getBoard(Request::int($this->input->post, 'board_id'));
        $this->follows()->stop((int) $board->id, (int) $this->app->getIdentity()->id);
        $this->back($board, 'COM_CORKWALL_FOLLOW_STOPPED');
    }

    /** The button on the page that the link in a mail opens. The key takes the place of logging in. */
    public function leave(): void
    {
        $this->checkToken();
        $boardId = Request::int($this->input->post, 'id');
        $userId  = Request::int($this->input->post, 'user');

        if (!hash_equals(Follows::key($boardId, $userId), Request::string($this->input->post, 'key'))) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $this->follows()->stop($boardId, $userId);
        $this->setRedirect(Uri::root(), Text::_('COM_CORKWALL_FOLLOW_STOPPED'));
    }

    private function follows(): Follows
    {
        return new Follows(Factory::getContainer()->get(DatabaseInterface::class));
    }

    private function back(object $board, string $message): void
    {
        $itemId = Request::int($this->input, 'Itemid');
        $url    = 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id . ($itemId ? '&Itemid=' . $itemId : '');
        $this->setRedirect(Route::_($url, false), Text::_(Labels::key($board, $message)));
    }
}
