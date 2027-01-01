<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */
?>
<?php if (!$this->notes) : ?>
	<p class="alert alert-info"><?php echo Text::_(Labels::key($this->board, implode('', $this->filters) === '' ? 'COM_CORKWALL_NO_NOTES' : 'COM_CORKWALL_NONE_FOUND')); ?></p>
<?php else : ?>
	<ul class="corkwall-messages">
		<?php foreach ($this->notes as $note) : ?>
			<li id="note-<?php echo (int) $note->id; ?>" class="corkwall-message<?php echo $note->state ? '' : ' is-pending'; ?><?php echo $note->isFulfilled ? ' is-fulfilled' : ''; ?><?php echo $note->featured ? ' is-featured' : ''; ?><?php echo (int) $note->id === $this->target ? ' is-target' : ''; ?>">
				<?php $this->note = $note; ?>
				<div class="corkwall-message-head">
					<?php if ($note->author) : ?>
						<?php if ($note->avatar) : ?>
							<img class="corkwall-photo" src="<?php echo $this->escape($note->avatar); ?>" alt="" loading="lazy" width="32" height="32">
						<?php else : ?>
						<span class="corkwall-initial" aria-hidden="true"><?php echo $this->escape(mb_strtoupper(mb_substr($note->author, 0, 1))); ?></span>
						<?php endif; ?>
						<strong><?php if ($note->profile) : ?><a href="<?php echo $this->escape($note->profile); ?>"><?php echo $this->escape($note->author); ?></a><?php else : ?><?php echo $this->escape($note->author); ?><?php endif; ?></strong>
						<?php if ($note->isHidden && $note->showAuthor) : ?><small><?php echo Text::_('COM_CORKWALL_HIDDEN'); ?></small><?php endif; ?>
					<?php endif; ?>
					<?php // The day of an activity is below. A second date looks like that day. ?>
					<?php if (!$note->event_date || !Extras::hasDays($this->board)) : ?>
						<time datetime="<?php echo HTMLHelper::_('date', $note->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $note->created, Text::_('DATE_FORMAT_LC4')); ?></time>
					<?php endif; ?>
					<?php echo $this->loadTemplate('favourite'); ?>
				</div>
				<?php if (!$note->state) : ?>
					<strong class="corkwall-status"><?php echo Text::_('COM_CORKWALL_STATE_PENDING'); ?></strong>
				<?php endif; ?>
				<?php echo Labels::render($note, $this->board, $this->getMapUrl($note)); ?>
				<?php echo Photos::render($note); ?>
				<?php echo $this->loadTemplate('title'); ?>
				<?php echo $this->loadTemplate('text'); ?>
				<?php echo $this->loadTemplate('contact'); ?>
				<?php echo $this->loadTemplate('private'); ?>
				<?php echo $this->loadTemplate('actions'); ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
