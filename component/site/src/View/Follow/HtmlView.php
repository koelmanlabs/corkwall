<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Follow;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;

\defined('_JEXEC') or die;

/** The page behind the link to stop in a mail. Programs that check links in mail open it too, so only the button stops the mail. */
class HtmlView extends BaseHtmlView
{
    protected string $boardTitle = '';

    protected int $boardId = 0;

    protected int $userId = 0;

    protected string $key = '';

    public function display($tpl = null): void
    {
        $app           = Factory::getApplication();
        $input         = $app->getInput()->get;
        $this->boardId = Request::int($input, 'id');
        $this->userId  = Request::int($input, 'user');
        $this->key     = Request::string($input, 'key');

        if (!hash_equals(Follows::key($this->boardId, $this->userId), $this->key)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $board = new BoardTable(Factory::getContainer()->get(DatabaseInterface::class));

        if (!$board->open($this->boardId)) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_BOARD_NOT_FOUND'), 404);
        }

        $this->boardTitle = $board->title;
        $this->setDocumentTitle(Text::_('COM_CORKWALL_FOLLOW_STOP'));
        $this->getDocument()->setMetaData('robots', 'noindex, nofollow');
        // The address has a key, so it is not for other sites.
        $app->setHeader('Referrer-Policy', 'no-referrer', true);
        $app->setHeader('Cache-Control', 'private, no-store', true);

        Brand::useStyle();

        parent::display($tpl);
    }
}
