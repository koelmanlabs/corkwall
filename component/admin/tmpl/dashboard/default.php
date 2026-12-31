<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Dashboard\HtmlView $this */

$figures = ['TODAY' => array_sum(array_slice($this->days, -1)), 'WEEK' => array_sum(array_slice($this->days, -7)), 'MONTH' => array_sum($this->days)];
$rows    = [];

foreach ($this->days as $date => $number) {
    $rows[] = [HTMLHelper::_('date', $date, Text::_('COM_CORKWALL_DAY'), null), $number];
}
?>
<div class="cw-page">
	<header class="cw-card cw-brand">
		<span class="cw-logo fas fa-thumbtack" aria-hidden="true"></span>
		<div><h2>CorkWall</h2><p>Noticeboard for Joomla</p></div>
	</header>

	<div class="cw-columns">
		<section class="cw-card" aria-labelledby="cw-tasks">
			<h2 id="cw-tasks"><?php echo Text::_('COM_CORKWALL_DASHBOARD_TASKS'); ?></h2>
			<ul class="cw-tasks">
				<?php foreach ($this->tasks as $task) : ?>
					<li>
						<span class="cw-round cw-<?php echo $task['type']; ?>"><?php if ($task['number']) : ?><?php echo $task['number']; ?><?php else : ?><span class="icon-<?php echo $task['icon']; ?>" aria-hidden="true"></span><?php endif; ?></span>
						<div><strong><?php echo $this->escape($task['title']); ?></strong><small><?php echo $this->escape($task['text']); ?></small></div>
						<?php if ($task['link'] !== '') : ?>
							<a class="btn btn-secondary" href="<?php echo Route::_($task['link']); ?>"><?php echo Text::_('COM_CORKWALL_DASHBOARD_OPEN'); ?><span class="visually-hidden">: <?php echo $this->escape($task['title']); ?></span></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>

		<section class="cw-card" aria-labelledby="cw-chart">
			<h2 id="cw-chart"><?php echo Text::_('COM_CORKWALL_DASHBOARD_CHART'); ?></h2>
			<div class="cw-figures">
				<?php foreach ($figures as $name => $number) : ?>
					<div><strong><?php echo $number; ?></strong><span><?php echo Text::_('COM_CORKWALL_DASHBOARD_' . $name); ?></span></div>
				<?php endforeach; ?>
			</div>
			<?php echo LayoutHelper::render('corkwall.bars', ['rows' => $rows, 'axis' => [$rows[0][0], Text::_('COM_CORKWALL_DASHBOARD_TODAY')]], JPATH_COMPONENT_ADMINISTRATOR . '/layouts'); ?>
			<p class="cw-note"><?php echo Text::_('COM_CORKWALL_STATISTICS_NOTE'); ?></p>
		</section>
	</div>

	<?php if ($this->boards) : ?>
		<section class="cw-card" aria-labelledby="cw-boards">
			<h2 id="cw-boards"><?php echo Text::_('COM_CORKWALL_DASHBOARD_ACTIVE'); ?></h2>
			<table class="table">
				<thead>
					<tr>
						<th scope="col"><?php echo Text::_('COM_CORKWALL_FIELD_BOARD'); ?></th>
						<th scope="col" class="cw-number"><?php echo Text::_('COM_CORKWALL_DASHBOARD_NEW'); ?></th>
						<th scope="col" class="cw-number"><?php echo Text::_('COM_CORKWALL_DASHBOARD_VISIBLE'); ?></th>
						<th scope="col" class="cw-number d-none d-md-table-cell"><?php echo Text::_('COM_CORKWALL_DASHBOARD_LAST'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($this->boards as $board) : ?>
						<tr>
							<th scope="row">
								<a href="<?php echo Route::_('index.php?option=com_corkwall&view=statistics&board=' . (int) $board->id); ?>"><?php echo $this->escape($board->title); ?></a>
								<?php if (!(int) $board->state) : ?>
									<span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
								<?php endif; ?>
							</th>
							<td class="cw-number"><?php echo $board->placed; ?></td>
							<td class="cw-number"><?php echo $board->visible; ?></td>
							<td class="cw-number d-none d-md-table-cell"><?php echo $board->last_created ? HTMLHelper::_('date', $board->last_created, Text::_('DATE_FORMAT_LC4')) : '–'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ($this->boardCount > count($this->boards)) : ?>
				<p class="cw-note"><?php echo Text::sprintf('COM_CORKWALL_DASHBOARD_SOME_BOARDS', count($this->boards), $this->boardCount); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ($this->canDemo) : ?>
		<section class="cw-card" aria-labelledby="cw-demo">
			<h2 id="cw-demo"><?php echo Text::_('COM_CORKWALL_DEMO'); ?></h2>
			<p class="cw-note"><?php echo Text::_($this->hasDemo ? 'COM_CORKWALL_DEMO_LOADED_DESC' : 'COM_CORKWALL_DEMO_DESC'); ?></p>
			<?php if ($this->demoBoards) : ?>
				<ul class="cw-demo">
					<?php foreach ($this->demoBoards as $board) : ?>
						<li><a href="<?php echo Route::link('site', 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id); ?>" target="_blank"><?php echo $this->escape($board->title); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<form action="<?php echo Route::_('index.php?option=com_corkwall'); ?>" method="post">
				<?php if ($this->hasDemo) : ?>
					<details class="cw-table">
						<summary><?php echo Text::_('COM_CORKWALL_DEMO_REMOVE'); ?></summary>
						<p><?php echo Text::_('COM_CORKWALL_DEMO_REMOVE_DESC'); ?></p>
						<button type="submit" class="btn btn-danger" name="task" value="demo.remove"><?php echo Text::_('COM_CORKWALL_DEMO_REMOVE'); ?></button>
					</details>
				<?php else : ?>
					<button type="submit" class="btn btn-secondary mt-3" name="task" value="demo.load"><?php echo Text::_('COM_CORKWALL_DEMO_LOAD'); ?></button>
				<?php endif; ?>
				<?php echo HTMLHelper::_('form.token'); ?>
			</form>
		</section>
	<?php endif; ?>

	<nav class="cw-pages" aria-label="CorkWall">
		<?php foreach ($this->pages as $page) : ?>
			<a class="cw-card" href="<?php echo Route::_($page['link']); ?>">
				<span class="<?php echo $page['icon']; ?>" aria-hidden="true"></span>
				<span><strong><?php echo $this->escape($page['title']); ?></strong><small><?php echo $this->escape($page['text']); ?></small></span>
			</a>
		<?php endforeach; ?>
	</nav>
</div>
