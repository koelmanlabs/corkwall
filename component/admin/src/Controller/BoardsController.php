<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;

\defined('_JEXEC') or die;

class BoardsController extends AdminController
{
    protected $text_prefix = 'COM_CORKWALL_BOARDS';

    public function getModel($name = 'Board', $prefix = 'Administrator', $config = ['ignore_request' => true])
    {
        return parent::getModel($name, $prefix, $config);
    }
}
