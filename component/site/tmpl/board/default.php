<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

HTMLHelper::_('form.csrf');

$token  = HTMLHelper::_('form.token');
$height = max(36, 4 * count($this->notes));
?>
<div class="com-corkwall" data-corkwall>
	<h1><?php echo $this->escape($this->board->title); ?></h1>
	<?php if ($this->board->description) : ?>
		<p><?php echo nl2br($this->escape($this->board->description)); ?></p>
	<?php endif; ?>

	<?php if ($this->form) : ?>
		<details class="corkwall-new"<?php echo $this->form->getValue('text') ? ' open' : ''; ?>>
			<summary class="btn btn-primary"><?php echo Text::_('COM_CORKWALL_NEW_NOTE'); ?></summary>
			<form action="<?php echo $this->action; ?>" method="post" class="form-validate">
				<?php echo $this->form->renderFieldset('note'); ?>
				<button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CORKWALL_POST_NOTE'); ?></button>
				<?php if ($this->board->approval && !$this->canModerate) : ?>
					<p class="form-text"><?php echo Text::_('COM_CORKWALL_APPROVAL_HINT'); ?></p>
				<?php endif; ?>
				<input type="hidden" name="task" value="note.add">
				<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
				<?php echo $token; ?>
			</form>
		</details>
	<?php elseif ($this->isFull) : ?>
		<p class="alert alert-info"><?php echo Text::_('COM_CORKWALL_ERROR_BOARD_FULL'); ?></p>
	<?php elseif ($this->getCurrentUser()->guest) : ?>
		<p><?php echo Text::_('COM_CORKWALL_LOGIN_HINT'); ?></p>
	<?php endif; ?>

	<?php if (!$this->notes) : ?>
		<p class="corkwall-wall corkwall-bg-<?php echo $this->escape($this->board->background); ?> corkwall-empty"><span><?php echo Text::_('COM_CORKWALL_NO_NOTES'); ?></span></p>
	<?php else : ?>
		<p><button type="button" class="btn btn-secondary btn-sm" data-corkwall-list aria-pressed="false" hidden><?php echo Text::_('COM_CORKWALL_SHOW_LIST'); ?></button></p>
		<ul class="corkwall-wall corkwall-bg-<?php echo $this->escape($this->board->background); ?>" style="--corkwall-height:<?php echo $height; ?>rem">
			<?php foreach ($this->notes as $note) : ?>
				<li class="corkwall-note corkwall-<?php echo $this->escape($note->color); ?><?php echo $note->state ? '' : ' is-pending'; ?>"
					style="--x:<?php echo (int) $note->pos_x; ?>;--y:<?php echo (int) $note->pos_y; ?>;--tilt:<?php echo ($note->id * 7) % 7 - 3 + ($note->id % 5) - 2; ?>deg"
					data-id="<?php echo (int) $note->id; ?>" data-x="<?php echo (int) $note->pos_x; ?>" data-y="<?php echo (int) $note->pos_y; ?>"<?php echo $note->canMove ? ' data-movable' : ''; ?>>
					<?php if ($note->canMove) : ?>
						<button type="button" class="corkwall-pin" data-corkwall-move title="<?php echo Text::_('COM_CORKWALL_MOVE_HINT'); ?>"><span class="visually-hidden"><?php echo Text::_('COM_CORKWALL_MOVE_HINT'); ?></span></button>
					<?php else : ?>
						<span class="corkwall-pin" aria-hidden="true"></span>
					<?php endif; ?>
					<?php if (!$note->state) : ?>
						<strong class="corkwall-status"><?php echo Text::_('COM_CORKWALL_STATE_PENDING'); ?></strong>
					<?php endif; ?>
					<p class="corkwall-text"><?php echo nl2br($this->escape($note->text)); ?></p>
					<p class="corkwall-meta">
						<?php if ($note->author) : ?><span><?php echo $this->escape($note->author); ?></span><?php endif; ?>
						<time datetime="<?php echo HTMLHelper::_('date', $note->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $note->created, Text::_('DATE_FORMAT_LC4')); ?></time>
					</p>
					<?php if ($note->canDelete || (!$note->state && $this->canModerate)) : ?>
						<form action="<?php echo $this->action; ?>" method="post" class="corkwall-actions">
							<?php if (!$note->state && $this->canModerate) : ?>
								<button type="submit" name="task" value="note.approve"><?php echo Text::_('COM_CORKWALL_APPROVE'); ?></button>
							<?php endif; ?>
							<?php if ($note->canDelete) : ?>
								<button type="submit" name="task" value="note.delete" data-corkwall-confirm="<?php echo Text::_('COM_CORKWALL_CONFIRM_DELETE'); ?>"><?php echo Text::_('JACTION_DELETE'); ?></button>
							<?php endif; ?>
							<input type="hidden" name="id" value="<?php echo (int) $note->id; ?>">
							<?php echo $token; ?>
						</form>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<p class="visually-hidden" role="status" data-corkwall-status data-saved="<?php echo Text::_('COM_CORKWALL_MOVED'); ?>" data-failed="<?php echo Text::_('COM_CORKWALL_ERROR_MOVE'); ?>"></p>
</div>
