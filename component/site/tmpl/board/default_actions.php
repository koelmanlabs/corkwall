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
