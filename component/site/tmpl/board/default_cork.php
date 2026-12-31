<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Site\Helper\Placement;
use KoelmanLabs\Component\Corkwall\Site\Helper\Style;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$style  = new Style($this->board);
$full   = Placement::wallHeight((int) $this->board->per_page, $this->board->usesPlace());
$height = Placement::visibleHeight($this->notes, (int) $this->board->per_page, $this->board->usesPlace());
?>
<?php if (!$this->notes) : ?>
	<p class="corkwall-wall <?php echo $this->escape($style->wallClass()); ?> corkwall-empty" style="<?php echo $this->escape($style->wallStyle()); ?>"><span><?php echo Text::_(Labels::key($this->board, implode('', $this->filters) === '' ? 'COM_CORKWALL_NO_NOTES' : 'COM_CORKWALL_NONE_FOUND')); ?></span></p>
<?php else : ?>
	<?php if (!$this->inColumns) : ?>
	<p><button type="button" class="btn btn-secondary btn-sm" data-corkwall-columns aria-pressed="false" hidden><?php echo Text::_('COM_CORKWALL_SHOW_COLUMNS'); ?></button></p>
	<?php endif; ?>
	<ul class="corkwall-wall <?php echo $this->escape($style->wallClass()); ?>"<?php echo $style->opensOnHover() ? ' data-corkwall-hover' : ''; ?> style="<?php echo $this->escape($style->wallStyle()); ?>--corkwall-height:<?php echo $height; ?>rem;--corkwall-full:<?php echo $full; ?>rem">
		<?php foreach ($this->notes as $note) : ?>
			<li id="note-<?php echo (int) $note->id; ?>" class="corkwall-note corkwall-<?php echo $this->escape($note->color); ?><?php echo $style->noteClass($note); ?><?php echo $note->state ? '' : ' is-pending'; ?><?php echo $note->isFulfilled ? ' is-fulfilled' : ''; ?><?php echo $note->featured ? ' is-featured' : ''; ?><?php echo (int) $note->id === $this->target ? ' is-target' : ''; ?>"
				style="--x:<?php echo (int) $note->pos_x; ?>;--y:<?php echo (int) $note->pos_y; ?>;--tilt:<?php echo $style->tilt($note); ?>deg;--room:<?php echo Placement::room($note, $this->notes, (int) $this->board->per_page, $this->board->usesPlace()); ?>"
				data-id="<?php echo (int) $note->id; ?>" data-x="<?php echo (int) $note->pos_x; ?>" data-y="<?php echo (int) $note->pos_y; ?>"<?php echo $note->canMove && !$this->inColumns ? ' data-movable' : ''; ?>>
				<?php if ($note->canMove && !$this->inColumns) : ?>
					<button type="button" class="corkwall-pin" data-corkwall-move title="<?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_MOVE_HINT')); ?>"><span class="visually-hidden"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_MOVE_HINT')); ?></span></button>
				<?php else : ?>
					<span class="corkwall-pin" aria-hidden="true"></span>
				<?php endif; ?>
				<?php $this->note = $note; ?>
				<?php echo $this->loadTemplate('favourite'); ?>
				<?php if (!$note->state) : ?>
					<strong class="corkwall-status"><?php echo Text::_('COM_CORKWALL_STATE_PENDING'); ?></strong>
				<?php endif; ?>
				<?php echo Photos::render($note); ?>
				<?php echo $this->loadTemplate('title'); ?>
				<?php echo Labels::render($note, $this->board, $this->getMapUrl($note)); ?>
				<?php echo $this->loadTemplate('text'); ?>
				<p class="corkwall-meta">
					<?php if ($note->author) : ?><span><?php if ($note->avatar) : ?><img class="corkwall-photo" src="<?php echo $this->escape($note->avatar); ?>" alt="" loading="lazy" width="20" height="20"> <?php endif; ?><?php if ($note->profile) : ?><a href="<?php echo $this->escape($note->profile); ?>"><?php echo $this->escape($note->author); ?></a><?php else : ?><?php echo $this->escape($note->author); ?><?php endif; ?><?php if ($note->isHidden && $note->showAuthor) : ?> <small><?php echo Text::_('COM_CORKWALL_HIDDEN'); ?></small><?php endif; ?></span><?php endif; ?>
					<?php if (!$this->board->events || !$note->event_date) : ?>
						<time datetime="<?php echo HTMLHelper::_('date', $note->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $note->created, Text::_('DATE_FORMAT_LC4')); ?></time>
					<?php endif; ?>
					<button type="button" class="corkwall-open" data-corkwall-open="<?php echo Text::_('COM_CORKWALL_CLOSE'); ?>" aria-expanded="false" hidden><span><?php echo Text::_('COM_CORKWALL_MORE'); ?></span><span class="visually-hidden">: <?php echo $this->escape(Labels::summary($note)); ?></span></button>
				</p>
				<?php echo $this->loadTemplate('contact'); ?>
				<?php echo $this->loadTemplate('private'); ?>
				<?php echo $this->loadTemplate('actions'); ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
<p class="visually-hidden" role="status" data-corkwall-status data-saved="<?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_MOVED')); ?>" data-failed="<?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_ERROR_MOVE')); ?>"></p>
