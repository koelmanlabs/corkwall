<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Responses;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$message = $this->messageButton->getAttributes($this->note);
$filters = '';

if ($this->isSingle) {
	$filters = '<input type="hidden" name="single" value="1">';
}

// After the action, the visitor sees the same notes.
foreach ($this->filters as $name => $value) {
	$filters .= '<input type="hidden" name="' . $name . '" value="' . $this->escape($value) . '">';
}
?>
<div class="corkwall-links">
<?php if (!$this->isSingle) : ?>
	<p class="corkwall-write corkwall-extra"><a href="<?php echo Route::_(Labels::pageLink($this->note)); ?>"><?php echo Text::_('COM_CORKWALL_PAGE'); ?><span class="visually-hidden">: <?php echo $this->escape(Labels::summary($this->note)); ?></span></a></p>
<?php endif; ?>
<?php if ($this->note->event_date && Extras::hasDays($this->board)) : ?>
	<p class="corkwall-write corkwall-extra"><a href="<?php echo Route::_('index.php?option=com_corkwall&task=note.calendar&id=' . (int) $this->note->id); ?>" rel="nofollow"><?php echo Text::_('COM_CORKWALL_CALENDAR'); ?><span class="visually-hidden">: <?php echo $this->escape(Labels::summary($this->note)); ?></span></a></p>
<?php endif; ?>
<?php if ($message !== null) : ?>
	<p class="corkwall-write"><a <?php echo $message; ?>><?php echo Text::_('COM_CORKWALL_WRITE'); ?><span class="visually-hidden"> <?php echo Text::sprintf('COM_CORKWALL_WRITE_TO', $this->escape($this->note->showAuthor ? $this->note->author : $this->note->relayName)); ?></span></a></p>
<?php elseif ($this->note->isAnswered) : ?>
	<p class="corkwall-report"><?php echo Text::_('COM_CORKWALL_RESPONDED'); ?></p>
<?php elseif ($this->note->canRespond) : ?>
	<details class="corkwall-report">
		<summary><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_RESPOND')); ?></summary>
		<form action="<?php echo $this->action; ?>" method="post">
			<label for="corkwall-message-<?php echo (int) $this->note->id; ?>"><?php echo Text::_('COM_CORKWALL_RESPOND_MESSAGE'); ?></label>
			<textarea id="corkwall-message-<?php echo (int) $this->note->id; ?>" name="message" rows="4" maxlength="<?php echo Responses::MAX_LENGTH; ?>" required class="form-control form-control-sm"></textarea>
			<span><?php echo $this->note->relayName === '' ? Text::_('COM_CORKWALL_RESPOND_HINT') : $this->escape(Text::sprintf('COM_CORKWALL_RESPOND_HINT_RELAY', $this->note->relayName)); ?></span>
			<button type="submit" name="task" value="note.respond" class="btn btn-secondary btn-sm"><?php echo Text::_('COM_CORKWALL_RESPOND_SEND'); ?></button>
			<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
			<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
			<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
			<?php echo $filters; ?>
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	</details>
<?php endif; ?>
<?php if ($this->note->isReported) : ?>
	<p class="corkwall-report"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_REPORTED')); ?></p>
<?php elseif ($this->note->canReport) : ?>
	<details class="corkwall-report corkwall-extra">
		<summary><?php echo Text::_('COM_CORKWALL_REPORT'); ?></summary>
		<form action="<?php echo $this->action; ?>" method="post">
			<label for="corkwall-reason-<?php echo (int) $this->note->id; ?>"><?php echo Text::_('COM_CORKWALL_REPORT_REASON'); ?></label>
			<input type="text" id="corkwall-reason-<?php echo (int) $this->note->id; ?>" name="reason" maxlength="200" class="form-control form-control-sm">
			<button type="submit" name="task" value="note.report" class="btn btn-secondary btn-sm"><?php echo Text::_('COM_CORKWALL_REPORT_SEND'); ?></button>
			<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
			<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
			<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
			<?php echo $filters; ?>
			<?php echo HTMLHelper::_('form.token'); ?>
		</form>
	</details>
<?php endif; ?>
</div>
<?php if ($this->note->canDelete || $this->note->canRenew || $this->note->canEdit || $this->note->canRepeat || $this->note->canFulfil || $this->note->canFeature || (!$this->note->state && $this->canModerate)) : ?>
	<form action="<?php echo $this->action; ?>" method="post" class="corkwall-actions">
		<?php if (!$this->note->state && $this->canModerate) : ?>
			<button type="submit" name="task" value="note.approve"><?php echo Text::_('COM_CORKWALL_APPROVE'); ?></button>
			<input type="hidden" name="version" value="<?php echo $this->note->version; ?>">
		<?php endif; ?>
		<?php if ($this->note->canRenew) : ?>
			<span><?php echo Text::sprintf('COM_CORKWALL_UNTIL', HTMLHelper::_('date', $this->note->publish_down, Text::_('DATE_FORMAT_LC4'))); ?></span>
			<button type="submit" name="task" value="note.renew"><?php echo Text::_('COM_CORKWALL_RENEW'); ?></button>
		<?php endif; ?>
		<?php if ($this->note->canFulfil) : ?>
			<button type="submit" name="task" value="<?php echo $this->note->isFulfilled ? 'note.reopen' : 'note.fulfil'; ?>"><?php echo Text::_(Labels::key($this->board, $this->note->isFulfilled ? 'COM_CORKWALL_REOPEN' : 'COM_CORKWALL_FULFIL')); ?></button>
		<?php endif; ?>
		<?php if ($this->note->canFeature) : ?>
			<button type="submit" name="task" value="<?php echo $this->note->featured ? 'note.unfeature' : 'note.feature'; ?>" class="corkwall-extra"><?php echo Text::_($this->note->featured ? 'COM_CORKWALL_UNFEATURE' : 'COM_CORKWALL_FEATURE'); ?></button>
		<?php endif; ?>
		<?php if ($this->note->canEdit) : ?>
			<a href="<?php echo Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $this->board->id . '&edit=' . (int) $this->note->id); ?>#corkwall-form"><?php echo Text::_('COM_CORKWALL_EDIT'); ?></a>
		<?php endif; ?>
		<?php if ($this->note->canRepeat) : ?>
			<a href="<?php echo $this->escape($this->getRepeatUrl((int) $this->note->id)); ?>"><?php echo Text::_('COM_CORKWALL_REPEAT'); ?></a>
		<?php endif; ?>
		<?php if ($this->note->canDelete) : ?>
			<button type="submit" name="task" value="note.delete" data-corkwall-confirm="<?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_CONFIRM_DELETE')); ?>"><?php echo Text::_('JACTION_DELETE'); ?></button>
		<?php endif; ?>
		<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
		<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
		<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
		<?php echo $filters; ?>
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
		<button type="submit" name="task" value="note.handle"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_REPORT_HANDLE')); ?></button>
		<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
		<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
		<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
		<?php echo $filters; ?>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
<?php endif; ?>
