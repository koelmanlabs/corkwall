<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\View\Dashboard;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Event\Event;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\MailTexts;

\defined('_JEXEC') or die;

/** The start page: what waits for the user, the notes of the last 30 days, the boards and the other pages. */
class HtmlView extends BaseHtmlView
{
    private const MAX_BOARDS = 10;

    /** @var array<int, array{number: int, icon: string, type: string, title: string, text: string, link: string, action: string}> */
    protected $tasks = [];

    /** @var array<string, int> Date (Y-m-d) => number of notes */
    protected $days = [];

    /** @var object[] The boards with the most new notes */
    protected $boards = [];

    protected $boardCount = 0;

    protected bool $mayCreateMenuItem = false;

    protected array $boardsWithMenuItem = [];

    /** @var array<int, array{icon: string, title: string, text: string, link: string}> */
    protected $pages = [];

    /** @var string[] What plugins add, as HTML */
    protected $sections = [];

    public function display($tpl = null): void
    {
        $model  = $this->getModel();
        $boards = $model->getBoards();

        $this->boardCount = \count($boards);
        $this->days       = $model->getPlaced();
        $this->mayCreateMenuItem = $boards && $model->getMenuForNewItem() !== null;
        $this->boardsWithMenuItem = $this->mayCreateMenuItem ? $model->getBoardsWithMenuItem() : [];

        foreach (\array_slice($model->getPerBoard(), 0, self::MAX_BOARDS, true) as $id => $number) {
            $boards[$id]->placed = $number;
            $this->boards[]      = $boards[$id];
        }

        $this->addTasks($boards);
        $this->addPages();

        $this->sections = $this->getSections();

        $this->getDocument()->getWebAssetManager()->useStyle('com_corkwall.admin');
        ToolbarHelper::title('CorkWall: ' . Text::_('COM_CORKWALL_MENU_DASHBOARD'), 'thumbtack');

        if ($this->mayConfigure()) {
            $this->getDocument()->getToolbar()->preferences('com_corkwall');
        }

        parent::display($tpl);
    }

    /** Plugins of the group corkwall can add a section to this page. */
    private function getSections(): array
    {
        try {
            $dispatcher = Factory::getApplication()->getDispatcher();
            PluginHelper::importPlugin('corkwall', null, true, $dispatcher);
            $event = $dispatcher->dispatch('onCorkwallDashboard', new Event('onCorkwallDashboard', ['result' => []]));

            return array_filter((array) $event->getArgument('result', []), 'is_string');
        } catch (\Throwable $e) {
            // A fault in a plugin must not close this page.
            Log::add('CorkWall: ' . $e->getMessage(), Log::ERROR, 'com_corkwall');

            return [];
        }
    }

    /** What the user can do now, the notes of others first. */
    private function addTasks(array $boards): void
    {
        $user     = $this->getCurrentUser();
        $pending  = array_filter($boards, static fn (object $board): bool => $board->pending > 0);
        $reported = array_filter($boards, static fn (object $board): bool => $board->reported > 0);

        if ($pending) {
            $oldest = min(array_column($pending, 'oldest_pending'));
            $this->addTask(
                'PENDING',
                HTMLHelper::_('date', $oldest, Text::_('DATE_FORMAT_LC2')),
                'view=notes&filter[state]=0' . $this->boardFilter($pending),
                array_sum(array_column($pending, 'pending'))
            );
        }

        if ($reported) {
            $this->addTask('REPORTED', '', 'view=reports' . $this->boardFilter($reported), array_sum(array_column($reported, 'reported')));
        }

        foreach ($boards as $board) {
            if ((int) $board->state === 1 && $board->stored >= (int) $board->max_notes) {
                $mayEdit = $user->authorise('core.edit', 'com_corkwall.board.' . (int) $board->id);
                $this->addTask('FULL', $board->title, $mayEdit ? 'task=board.edit&id=' . (int) $board->id : 'view=notes&filter[state]=&filter[board_id]=' . (int) $board->id, 0, 'exclamation-triangle');
            }
        }

        if (
            array_filter($boards, static fn (object $board): bool => (int) $board->state === 1)
            && $this->mayCreateMenuItem && !$this->getModel()->isReachable()
        ) {
            $this->addTask('NO_MENU', '', 'index.php?option=com_corkwall&view=dashboard#cw-boards', 0, 'link');
        }

        // Only somebody who may change the options and the tasks can do something about this.
        if ($user->authorise('core.admin') && $this->getModel()->isCleanupStopped()) {
            $this->addTask('CLEANUP', '', 'index.php?option=com_scheduler&view=tasks', 0, 'clock');
        }

        if (!$boards && $user->authorise('core.create', 'com_corkwall') && $user->authorise('core.edit.state', 'com_corkwall')) {
            $return = rawurlencode(base64_encode('index.php?option=com_corkwall&view=dashboard#cw-boards'));
            $this->addTask('FIRST', '', 'task=board.add&return=' . $return, 0, 'plus', action: 'COM_CORKWALL_BOARD_NEW');
        } elseif (!$boards) {
            $this->addTask('NO_BOARDS', '', '', 0, 'info-circle');
        } elseif (!$this->tasks) {
            $this->addTask('NONE', '', '', 0, 'check', 'fine');
        }
    }

    /** The lists remember their filters, so the link always sets the board. */
    private function boardFilter(array $boards): string
    {
        return '&filter[search]=&filter[board_id]=' . (\count($boards) === 1 ? (int) reset($boards)->id : '');
    }

    /** @param  string  $name  COM_CORKWALL_TASK_<NAME> and _DESC, where %s is the value */
    private function addTask(
        string $name,
        string $value,
        string $link,
        int $number,
        string $icon = '',
        string $type = 'alert',
        string $action = 'COM_CORKWALL_DASHBOARD_OPEN'
    ): void
    {
        $key = 'COM_CORKWALL_TASK_' . $name;

        $this->tasks[] = [
            'number' => $number,
            'icon'   => $icon,
            'type'   => $type,
            'title'  => Text::_($number === 1 ? $key . '_1' : $key),
            'text'   => Text::sprintf($key . '_DESC', $value),
            'link'   => $link === '' || str_starts_with($link, 'index.php') ? $link : 'index.php?option=com_corkwall&' . $link,
            'action' => $action,
        ];
    }

    private function addPages(): void
    {
        foreach (['boards' => 'fas fa-thumbtack', 'notes' => 'icon-file-alt', 'reports' => 'icon-flag', 'statistics' => 'fas fa-chart-bar'] as $view => $icon) {
            $this->pages[] = [
                'icon'  => $icon,
                'title' => Text::_('COM_CORKWALL_MENU_' . strtoupper($view)),
                'text'  => Text::_('COM_CORKWALL_DASHBOARD_' . strtoupper($view) . '_DESC'),
                'link'  => 'index.php?option=com_corkwall&view=' . $view,
            ];
        }

        if ($this->mayConfigure()) {
            $this->pages[] = [
                'icon'  => 'icon-envelope',
                'title' => Text::_('COM_CORKWALL_MENU_MAILS'),
                'text'  => Text::_('COM_CORKWALL_DASHBOARD_MAILS_DESC'),
                'link'  => 'index.php?option=com_corkwall&view=mails',
            ];
            $this->pages[] = [
                'icon'  => 'icon-cog',
                'title' => Text::_('JOPTIONS'),
                'text'  => Text::_('COM_CORKWALL_DASHBOARD_OPTIONS_DESC'),
                'link'  => 'index.php?option=com_config&view=component&component=com_corkwall',
            ];
        }
    }

    private function mayConfigure(): bool
    {
        return MailTexts::mayEdit($this->getCurrentUser());
    }
}
