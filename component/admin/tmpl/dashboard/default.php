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
		<h2><?php foreach (['light' => 'logo.svg', 'dark' => 'logo-dark.svg'] as $theme => $logo) : ?><?php echo HTMLHelper::_('image', 'com_corkwall/' . $logo, 'CorkWall', ['class' => 'cw-logo cw-logo-' . $theme, 'width' => 231, 'height' => 65], true); ?><?php endforeach; ?></h2>
		<p>Noticeboard for Joomla</p>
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
		<?php $viewLevels = $this->getCurrentUser()->getAuthorisedViewLevels(); ?>
		<section class="cw-card" aria-labelledby="cw-boards">
			<h2 id="cw-boards"><?php echo Text::_('COM_CORKWALL_DASHBOARD_ACTIVE'); ?></h2>
			<table class="table">
				<thead>
					<tr>
						<th scope="col"><?php echo Text::_('COM_CORKWALL_FIELD_BOARD'); ?></th>
						<th scope="col" class="cw-number"><?php echo Text::_('COM_CORKWALL_DASHBOARD_NEW'); ?></th>
						<th scope="col" class="cw-number"><?php echo Text::_('COM_CORKWALL_DASHBOARD_VISIBLE'); ?></th>
						<th scope="col" class="cw-number d-none d-md-table-cell"><?php echo Text::_('COM_CORKWALL_DASHBOARD_LAST'); ?></th>
						<th scope="col"><?php echo Text::_('COM_CORKWALL_DASHBOARD_BOARD_ON_SITE'); ?></th>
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
								<?php if ($board->access_title) : ?>
									<small class="d-block fw-normal"><?php echo $this->escape($board->access_title); ?></small>
								<?php endif; ?>
							</th>
							<td class="cw-number"><?php echo $board->placed; ?></td>
							<td class="cw-number"><?php echo $board->visible; ?></td>
							<td class="cw-number d-none d-md-table-cell"><?php echo $board->last_created ? HTMLHelper::_('date', $board->last_created, Text::_('DATE_FORMAT_LC4')) : '–'; ?></td>
							<td>
								<?php if ((int) $board->state === 1) : ?>
									<div class="d-flex flex-wrap gap-2">
										<?php if (\in_array((int) $board->access, $viewLevels, true)) : ?>
											<a class="btn btn-sm btn-secondary" href="<?php echo Route::link('site', 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id); ?>" target="_blank" rel="noopener"><?php echo Text::_('COM_CORKWALL_DASHBOARD_VIEW_BOARD'); ?><span class="visually-hidden">: <?php echo $this->escape($board->title); ?></span></a>
										<?php endif; ?>
										<?php if ($this->mayCreateMenuItem && empty($this->boardsWithMenuItem[(int) $board->id])) : ?>
											<form action="<?php echo Route::_('index.php?option=com_corkwall&task=board.menuItem'); ?>" method="post">
												<input type="hidden" name="board_id" value="<?php echo (int) $board->id; ?>">
												<button type="submit" class="btn btn-sm btn-secondary"><?php echo Text::_('COM_CORKWALL_DASHBOARD_CREATE_MENU_ITEM'); ?><span class="visually-hidden">: <?php echo $this->escape($board->title); ?></span></button>
												<?php echo HTMLHelper::_('form.token'); ?>
											</form>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php if ($this->boardCount > count($this->boards)) : ?>
				<p class="cw-note"><?php echo Text::sprintf('COM_CORKWALL_DASHBOARD_SOME_BOARDS', count($this->boards), $this->boardCount); ?></p>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php echo implode('', $this->sections); ?>

	<nav class="cw-pages" aria-label="CorkWall">
		<?php foreach ($this->pages as $page) : ?>
			<a class="cw-card" href="<?php echo Route::_($page['link']); ?>">
				<span class="<?php echo $page['icon']; ?>" aria-hidden="true"></span>
				<span><strong><?php echo $this->escape($page['title']); ?></strong><small><?php echo $this->escape($page['text']); ?></small></span>
			</a>
		<?php endforeach; ?>
	</nav>
</div>
