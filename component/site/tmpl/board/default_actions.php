<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$message = $this->messageButton->getAttributes($this->note);
?>
<?php if ($message !== null) : ?>
	<p class="corkwall-write"><a <?php echo $message; ?>><?php echo Text::_('COM_CORKWALL_WRITE'); ?><span class="visually-hidden"> <?php echo Text::sprintf('COM_CORKWALL_WRITE_TO', $this->escape($this->note->author)); ?></span></a></p>
<?php endif; ?>
<?php if ($this->note->canDelete || $this->note->canRenew || (!$this->note->state && $this->canModerate)) : ?>
	<form action="<?php echo $this->action; ?>" method="post" class="corkwall-actions">
		<?php if (!$this->note->state && $this->canModerate) : ?>
			<button type="submit" name="task" value="note.approve"><?php echo Text::_('COM_CORKWALL_APPROVE'); ?></button>
		<?php endif; ?>
		<?php if ($this->note->canRenew) : ?>
			<span><?php echo Text::sprintf('COM_CORKWALL_UNTIL', HTMLHelper::_('date', $this->note->publish_down, Text::_('DATE_FORMAT_LC4'))); ?></span>
			<button type="submit" name="task" value="note.renew"><?php echo Text::_('COM_CORKWALL_RENEW'); ?></button>
		<?php endif; ?>
		<?php if ($this->note->canDelete) : ?>
			<button type="submit" name="task" value="note.delete" data-corkwall-confirm="<?php echo Text::_('COM_CORKWALL_CONFIRM_DELETE'); ?>"><?php echo Text::_('JACTION_DELETE'); ?></button>
		<?php endif; ?>
		<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
		<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
		<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
		<input type="hidden" name="search" value="<?php echo $this->escape($this->search); ?>">
		<input type="hidden" name="topic" value="<?php echo $this->escape($this->topic); ?>">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
<?php endif; ?>
<?php if ($this->note->reports) : ?>
	<form action="<?php echo $this->action; ?>" method="post" class="corkwall-actions corkwall-reports">
		<strong><?php echo Text::plural('COM_CORKWALL_N_REPORTS', count($this->note->reports)); ?></strong>
		<ul>
			<?php foreach (array_slice($this->note->reports, 0, 10) as $report) : ?>
				<li><?php echo $this->escape($report->name . ($report->reason === '' ? '' : ': ' . $report->reason)); ?></li>
			<?php endforeach; ?>
		</ul>
		<button type="submit" name="task" value="note.handle"><?php echo Text::_('COM_CORKWALL_REPORT_HANDLE'); ?></button>
		<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
		<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
		<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
		<input type="hidden" name="search" value="<?php echo $this->escape($this->search); ?>">
		<input type="hidden" name="topic" value="<?php echo $this->escape($this->topic); ?>">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
<?php endif; ?>
<?php if ($this->note->isReported) : ?>
	<p class="corkwall-report"><?php echo Text::_('COM_CORKWALL_REPORTED'); ?></p>
<?php elseif ($this->note->canReport) : ?>
	<details class="corkwall-report">
		<summary><?php echo Text::_('COM_CORKWALL_REPORT'); ?></summary>
		<form action="<?php echo $this->action; ?>" method="post">
			<label for="corkwall-reason-<?php echo (int) $this->note->id; ?>"><?php echo Text::_('COM_CORKWALL_REPORT_REASON'); ?></label>
			<input type="text" id="corkwall-reason-<?php echo (int) $this->note->id; ?>" name="reason" maxlength="200" class="form-control form-control-sm">
			<button type="submit" name="task" value="note.report" class="btn btn-secondary btn-sm"><?php echo Text::_('COM_CORKWALL_REPORT_SEND'); ?></button>
			<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
			<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
			<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
			<input type="hidden" name="search" value="<?php echo $this->escape($this->search); ?>">
			<input type="hidden" name="topic" value="<?php echo $this->escape($this->topic); ?>">
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	</details>
<?php endif; ?>
