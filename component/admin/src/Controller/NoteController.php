<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

class NoteController extends FormController
{
    protected $text_prefix = 'COM_CORKWALL_NOTE';

    protected function allowEdit($data = [], $key = 'id')
    {
        $note = $this->getModel()->getItem((int) ($data[$key] ?? 0));

        return $note && $this->app->getIdentity()->authorise('core.edit', 'com_corkwall.board.' . (int) $note->board_id);
    }
}
