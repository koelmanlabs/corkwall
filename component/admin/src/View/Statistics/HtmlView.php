<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\View\Statistics;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use KoelmanLabs\Component\Corkwall\Administrator\Model\StatisticsModel;

\defined('_JEXEC') or die;

/** Figures about the boards that the user moderates, for a period and for one or all boards. */
class HtmlView extends BaseHtmlView
{
    /** @var string One of StatisticsModel::PERIODS */
    protected $period = '';

    /** @var int 0 = all boards */
    protected $boardId = 0;

    /** @var array<int, object> All boards of the user, also those outside the choice */
    protected $boards = [];

    /** @var array<string, int> Name in the language file => number */
    protected $figures = [];

    /** @var array<string, int> First day (Y-m-d) => number */
    protected $placed = [];

    protected $busy = [];

    protected $perBoard = [];

    protected $writers = [];

    protected $guestNotes = 0;

    protected $topics = [];

    public function display($tpl = null): void
    {
        /** @var StatisticsModel $model */
        $model = $this->getModel();
        $input = Factory::getApplication()->getInput()->get;
        $text  = static fn (string $name): string => \is_string($value = $input->get($name, '', 'raw')) ? $value : '';
        $model->choose($text('period'), (int) $text('board'));

        $this->period     = $model->getPeriod();
        $this->boardId    = $model->getBoardId();
        $this->boards     = $model->getBoards();
        $this->placed     = $model->getPlaced();
        $this->busy       = $model->getBusy();
        $this->perBoard   = $model->getPerBoard();
        $this->writers    = $model->getTopWriters();
        $this->topics     = $model->getTopTopics();
        $writers          = $model->getWriters();
        $chosen           = $model->getChosenBoards();
        $this->guestNotes = $writers['guest_notes'];
        $this->figures    = [
            'PLACED'  => array_sum($this->placed),
            'WRITERS' => $writers['members'],
            'REPORTS' => $model->getReportCount(),
            'VISIBLE' => array_sum(array_column($chosen, 'visible')),
            'PENDING' => array_sum(array_column($chosen, 'pending')),
        ];

        $this->getDocument()->getWebAssetManager()->useStyle('com_corkwall.admin');
        ToolbarHelper::title('CorkWall: ' . Text::_('COM_CORKWALL_MENU_STATISTICS'), 'thumbtack');

        parent::display($tpl);
    }

    /** A date that is already in the time zone of the user. */
    protected function day(string $date, string $format): string
    {
        return HTMLHelper::_('date', $date, $format, null);
    }
}
