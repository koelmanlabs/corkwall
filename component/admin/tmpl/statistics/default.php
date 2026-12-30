<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use KoelmanLabs\Component\Corkwall\Administrator\Model\StatisticsModel;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Statistics\HtmlView $this */

$layouts = JPATH_COMPONENT_ADMINISTRATOR . '/layouts';
$bars    = static fn (array $rows, array $axis): string => LayoutHelper::render('corkwall.bars', ['rows' => $rows, 'axis' => $axis], $layouts);
$levels  = static fn (array $rows): string => LayoutHelper::render('corkwall.levels', ['rows' => $rows], $layouts);
$months  = $this->period === '12m';
$placed  = $weekdays = $hours = [];

foreach ($this->placed as $date => $number) {
    $placed[] = [$this->day($date, $months ? 'F Y' : Text::_('COM_CORKWALL_DAY')), $number];
}

foreach ($this->busy['days'] as $day => $number) {
    // 1 January 2024 was a Monday.
    $weekdays[] = [$this->day('2024-01-0' . $day, 'l'), $number];
}

foreach ($this->busy['hours'] as $hour => $number) {
    $hours[] = [sprintf('%02d:00 – %02d:00', $hour, $hour + 1), $number];
}

$perBoard = array_map(fn (int $id, int $number): array => [$this->boards[$id]->title, $number], array_keys($this->perBoard), $this->perBoard);
$list     = static fn (array $items): array => array_map(static fn (object $item): array => [$item->name, (int) $item->number], $items);
?>
<div class="cw-page">
	<?php if (!$this->boards) : ?>
		<div class="alert alert-info"><?php echo Text::_('COM_CORKWALL_TASK_NO_BOARDS_DESC'); ?></div>
	<?php else : ?>
		<form class="cw-card cw-choice" action="index.php" method="get">
			<input type="hidden" name="option" value="com_corkwall">
			<input type="hidden" name="view" value="statistics">
			<div>
				<label for="cw-period"><?php echo Text::_('COM_CORKWALL_STATISTICS_PERIOD'); ?></label>
				<select class="form-select" id="cw-period" name="period">
					<?php foreach (array_keys(StatisticsModel::PERIODS) as $period) : ?>
						<option value="<?php echo $period; ?>"<?php echo (string) $period === $this->period ? ' selected' : ''; ?>><?php echo Text::_('COM_CORKWALL_STATISTICS_PERIOD_' . strtoupper((string) $period)); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label for="cw-board"><?php echo Text::_('COM_CORKWALL_FIELD_BOARD'); ?></label>
				<select class="form-select" id="cw-board" name="board">
					<option value="0"><?php echo Text::_('COM_CORKWALL_STATISTICS_ALL_BOARDS'); ?></option>
					<?php foreach ($this->boards as $id => $board) : ?>
						<option value="<?php echo $id; ?>"<?php echo $id === $this->boardId ? ' selected' : ''; ?>><?php echo $this->escape($board->title); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<button class="btn btn-primary" type="submit"><?php echo Text::_('COM_CORKWALL_STATISTICS_SHOW'); ?></button>
		</form>

		<section class="cw-card" aria-labelledby="cw-placed">
			<h2 id="cw-placed"><?php echo Text::_($months ? 'COM_CORKWALL_STATISTICS_PER_MONTH' : 'COM_CORKWALL_STATISTICS_PER_DAY'); ?></h2>
			<div class="cw-figures">
				<?php foreach ($this->figures as $name => $number) : ?>
					<div><strong><?php echo $number; ?></strong><span><?php echo Text::_('COM_CORKWALL_FIGURE_' . $name); ?></span></div>
				<?php endforeach; ?>
			</div>
			<?php echo $bars($placed, [$placed[0][0], end($placed)[0]]); ?>
			<p class="cw-note"><?php echo Text::_('COM_CORKWALL_STATISTICS_NOTE'); ?></p>
		</section>

		<?php if ($this->figures['PLACED']) : ?>
			<div class="cw-columns cw-equal">
				<section class="cw-card" aria-labelledby="cw-weekdays">
					<h2 id="cw-weekdays"><?php echo Text::_('COM_CORKWALL_STATISTICS_WEEKDAYS'); ?></h2>
					<?php echo $levels($weekdays); ?>
				</section>
				<section class="cw-card" aria-labelledby="cw-hours">
					<h2 id="cw-hours"><?php echo Text::_('COM_CORKWALL_STATISTICS_HOURS'); ?></h2>
					<?php echo $bars($hours, ['0:00', '6:00', '12:00', '18:00', '24:00']); ?>
				</section>
				<?php if (!$this->boardId) : ?>
					<section class="cw-card" aria-labelledby="cw-per-board">
						<h2 id="cw-per-board"><?php echo Text::_('COM_CORKWALL_STATISTICS_PER_BOARD'); ?></h2>
						<?php echo $levels(array_slice($perBoard, 0, 10)); ?>
						<?php if (count($perBoard) > 10) : ?>
							<p class="cw-note"><?php echo Text::sprintf('COM_CORKWALL_DASHBOARD_SOME_BOARDS', 10, count($perBoard)); ?></p>
						<?php endif; ?>
					</section>
				<?php endif; ?>
				<section class="cw-card" aria-labelledby="cw-writers">
					<h2 id="cw-writers"><?php echo Text::_('COM_CORKWALL_STATISTICS_WRITERS'); ?></h2>
					<?php echo $levels($list($this->writers)); ?>
					<?php if ($this->guestNotes) : ?>
						<p class="cw-note"><?php echo Text::plural('COM_CORKWALL_STATISTICS_N_GUEST_NOTES', $this->guestNotes); ?></p>
					<?php endif; ?>
				</section>
				<?php if ($this->topics) : ?>
					<section class="cw-card" aria-labelledby="cw-topics">
						<h2 id="cw-topics"><?php echo Text::_('COM_CORKWALL_STATISTICS_TOPICS'); ?></h2>
						<?php echo $levels($list($this->topics)); ?>
					</section>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	<?php endif; ?>
</div>
