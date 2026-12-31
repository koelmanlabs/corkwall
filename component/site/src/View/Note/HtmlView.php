<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\View\Note;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use KoelmanLabs\Component\Corkwall\Site\Helper\MessageButton;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Request;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardModel;
use KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView as BoardView;

\defined('_JEXEC') or die;

/** The page of one note, to share. It shows what the board shows, with the templates of the board: tmpl/board/default_note.php. */
class HtmlView extends BoardView
{
    /** The address of this page, to share. */
    protected string $address = '';

    /** The note on its board, or the board itself if the note is gone. */
    protected string $boardUrl = '';

    public function __construct($config = [])
    {
        parent::__construct(['name' => 'board'] + $config);
    }

    public function display($tpl = null): void
    {
        $app   = Factory::getApplication();
        $input = $app->getInput();
        $id    = Request::int($input, 'id');
        $user  = $this->getCurrentUser();

        /** @var BoardModel $model */
        $model = $app->bootComponent('com_corkwall')->getMVCFactory()->createModel('Board', 'Site', ['ignore_request' => true]);

        try {
            $boardId = (int) $model->getNote($id)->board_id;
        } catch (\RuntimeException) {
            // An old link to a deleted note still knows the board.
            $boardId = Request::int($input, 'board_id');
        }

        $this->board         = $model->getBoard($boardId);
        $this->isSingle      = true;
        $this->filters       = array_fill_keys(['search', 'topic', 'region', 'place', 'when', 'mine', 'favourites'], '');
        $this->places        = $this->board->getPlaces();
        $this->mapType       = $this->board->getMapType();
        $this->note          = $model->getVisibleNote($this->board, $id);
        $this->private       = $this->note?->hasPrivate ? $model->getPrivate($this->note) : $this->private;
        $this->pagination    = new Pagination(0, 0, 1);
        $this->messageButton = new MessageButton($user, $this->board);
        $this->canModerate   = Permissions::moderate($user, $this->board);
        $this->action        = Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id);
        $this->boardUrl      = $this->note ? $this->getNoteUrl($id) . '#note-' . $id : $this->action;

        $this->prepareDocument();

        $assets = $this->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle($this->board->isWall() ? 'com_corkwall.shapes' : 'com_corkwall.messages')->useScript('com_corkwall.board');
        Brand::useStyle();

        if ($this->note) {
            $assets->useStyle('com_corkwall.print');
        }

        BaseHtmlView::display('note');
    }

    private function prepareDocument(): void
    {
        $app      = Factory::getApplication();
        $document = $this->getDocument();
        $menu     = $app->getMenu()->getActive();
        $title    = $this->note ? Labels::summary($this->note) : $this->board->title;

        if (!$menu || $menu->component !== 'com_corkwall' || ($menu->query['view'] ?? '') !== 'board') {
            $app->getPathway()->addItem($this->board->title, $this->action);
        }

        $this->setDocumentTitle($title);

        // Expired, waiting, in the trash or never there: the visitor does not hear which.
        if (!$this->note) {
            $app->setHeader('status', 404, true);
            $document->setMetaData('robots', 'noindex');

            return;
        }

        $app->getPathway()->addItem($title);
        $this->address = Route::_(Labels::pageLink($this->note), false, Route::TLS_IGNORE, true);
        $text          = mb_strimwidth(trim(preg_replace('/\s+/u', ' ', $this->note->text)), 0, 200, '…');

        // What a chat or mail program shows with the link. No name of the author: a message stays when the note is gone.
        $document->setDescription($text);
        $document->addHeadLink(htmlspecialchars($this->address, ENT_QUOTES, 'UTF-8'), 'canonical');

        $photo = Photos::getPath($this->note);
        $meta  = [
            'og:type'        => 'article',
            'og:title'       => $title,
            'og:description' => $text,
            'og:url'         => $this->address,
            'og:site_name'   => $app->get('sitename'),
            'og:image'       => $photo === '' ? '' : Uri::root() . $photo,
        ];

        foreach (array_filter($meta) as $name => $value) {
            $document->setMetaData($name, $value, 'property');
        }
    }
}
