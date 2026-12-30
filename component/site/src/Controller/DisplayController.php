<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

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

        return parent::display($cachable, $urlparams);
    }
}
