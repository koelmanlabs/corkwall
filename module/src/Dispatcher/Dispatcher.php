<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Module\Corkwall\Site\Dispatcher;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use KoelmanLabs\Component\Corkwall\Site\Model\BoardsModel;

\defined('_JEXEC') or die;

/** The next activities or the newest notes on the boards that the visitor may see. */
class Dispatcher extends AbstractModuleDispatcher
{
    private const MAX = 20;

    protected function getLayoutData(): array|false
    {
        $app = $this->getApplication();

        if (!ComponentHelper::isEnabled('com_corkwall')) {
            return false;
        }

        $data = parent::getLayoutData();

        /** @var BoardsModel $model */
        $model  = $app->bootComponent('com_corkwall')->getMVCFactory()->createModel('Boards', 'Site', ['ignore_request' => true]);
        $boards = $model->getBoards();
        $chosen = (int) $data['params']->get('board', 0);

        if ($chosen) {
            $boards = array_intersect_key($boards, [$chosen => true]);
        }

        $newest = $data['params']->get('show', 'activities') === 'notes';
        $count  = max(1, min(self::MAX, (int) $data['params']->get('count', 5)));

        // The day and time look the same as on the board.
        $app->getLanguage()->load('com_corkwall', JPATH_SITE . '/components/com_corkwall');
        $assets = $app->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.board');
        Brand::useStyle();

        return $data + [
            'boards'     => $boards,
            'showBoard'  => !$chosen,
            'newest'     => $newest,
            'activities' => $newest ? $model->getNewest($boards, $count) : $model->getUpcoming($boards, $count),
        ];
    }
}
