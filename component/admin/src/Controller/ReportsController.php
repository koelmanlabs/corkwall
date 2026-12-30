<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Controller;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;

\defined('_JEXEC') or die;

/** Reported notes. Deleting one is the same as in the list of notes. */
class ReportsController extends NotesController
{
    protected $text_prefix = 'COM_CORKWALL_NOTES';

    /** The selected notes stay on the board. */
    public function handle(): void
    {
        $this->checkToken();

        $user    = $this->app->getIdentity();
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $reports = new Reports($db);
        $notices = new Notices($db);
        $count   = 0;

        foreach (array_unique(array_map('intval', (array) $this->input->post->get('cid', [], 'array'))) as $id) {
            $note = $this->getModel()->getTable();

            if (!$note->load($id) || !$user->authorise('core.edit.state', 'com_corkwall.board.' . (int) $note->board_id)) {
                continue;
            }

            $reports->handle($id);
            $notices->handled($note);
            $count++;
        }

        $this->setMessage(
            $count ? Text::plural('COM_CORKWALL_REPORTS_N_ITEMS_HANDLED', $count) : Text::_('COM_CORKWALL_NOTES_NO_ITEM_SELECTED'),
            $count ? 'message' : 'warning'
        );
        $this->setRedirect(Route::_('index.php?option=com_corkwall&view=reports', false));
    }
}
