<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class BoardController extends FormController
{
    protected $text_prefix = 'COM_CORKWALL_BOARD';

    protected function allowEdit($data = [], $key = 'id')
    {
        $id = (int) ($data[$key] ?? 0);

        return $this->app->getIdentity()->authorise('core.edit', $id ? 'com_corkwall.board.' . $id : 'com_corkwall');
    }
}
