<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

class DisplayController extends BaseController
{
    protected $default_view = 'dashboard';

    /** The task "edit" checks the permission. Without it, a form does not open. */
    public function display($cachable = false, $urlparams = [])
    {
        $view = $this->input->getCmd('view');
        $id   = (int) $this->input->getInt('id');

        if ($id && \in_array($view, ['board', 'note'], true) && !$this->checkEditId('com_corkwall.edit.' . $view, $id)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }
}
