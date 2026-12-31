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
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;
use KoelmanLabs\Component\Corkwall\Site\Helper\Style;

/** The page of one note. @var \KoelmanLabs\Component\Corkwall\Site\View\Note\HtmlView $this */

$note   = $this->note;
$isWall = $this->board->isWall();
$style  = new Style($this->board);
$back   = Text::sprintf('COM_CORKWALL_BACK', $this->escape($this->board->title));
?>
<div class="com-corkwall" data-corkwall>
	<?php echo Brand::header(); ?>
	<p class="corkwall-back"><a href="<?php echo $this->escape($this->boardUrl); ?>"><span aria-hidden="true">←</span> <?php echo $back; ?></a></p>
	<?php if (!$note) : ?>
		<h1><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_NOTE_GONE')); ?></h1>
	<?php else : ?>
		<?php $class = ($note->state ? '' : ' is-pending') . ($note->isFulfilled ? ' is-fulfilled' : '') . ($note->featured ? ' is-featured' : ''); ?>
		<?php if ($isWall) : ?>
		<div class="corkwall-wall corkwall-single <?php echo $this->escape($style->wallClass()); ?>" style="<?php echo $this->escape($style->wallStyle()); ?>">
		<article class="corkwall-note is-open corkwall-<?php echo $this->escape($note->color); ?><?php echo $style->noteClass($note) . $class; ?>">
			<span class="corkwall-pin" aria-hidden="true"></span>
		<?php else : ?>
		<article class="corkwall-message corkwall-single<?php echo $class; ?>">
		<?php endif; ?>
			<?php if (!$note->state) : ?>
				<strong class="corkwall-status"><?php echo Text::_('COM_CORKWALL_STATE_PENDING'); ?></strong>
			<?php endif; ?>
			<?php echo Photos::render($note, true); ?>
			<?php if ($note->title === '') : ?>
				<h1 class="visually-hidden"><?php echo $this->escape(Labels::summary($note)); ?></h1>
			<?php endif; ?>
			<?php echo $this->loadTemplate('title'); ?>
			<?php echo Labels::render($note, $this->board, $this->getMapUrl($note)); ?>
			<?php echo $this->loadTemplate('text'); ?>
			<p class="corkwall-meta">
				<?php if ($note->author) : ?><span><?php if ($note->avatar) : ?><img class="corkwall-photo" src="<?php echo $this->escape($note->avatar); ?>" alt="" width="24" height="24"> <?php endif; ?><?php if ($note->profile) : ?><a href="<?php echo $this->escape($note->profile); ?>"><?php echo $this->escape($note->author); ?></a><?php else : ?><?php echo $this->escape($note->author); ?><?php endif; ?><?php if ($note->isHidden && $note->showAuthor) : ?> <small><?php echo Text::_('COM_CORKWALL_HIDDEN'); ?></small><?php endif; ?></span><?php endif; ?>
				<time datetime="<?php echo HTMLHelper::_('date', $note->created, 'c'); ?>"><?php echo HTMLHelper::_('date', $note->created, Text::_('DATE_FORMAT_LC3')); ?></time>
			</p>
			<?php echo $this->loadTemplate('contact'); ?>
			<?php echo $this->loadTemplate('private'); ?>
			<?php echo $this->loadTemplate('actions'); ?>
		</article>
		<?php if ($isWall) : ?>
		</div>
		<?php endif; ?>
		<div class="corkwall-share">
			<?php echo $this->loadTemplate('favourite'); ?>
			<?php if ($note->state) : ?>
				<button type="button" class="btn btn-secondary" data-corkwall-share="<?php echo $this->escape($this->address); ?>" data-title="<?php echo $this->escape(Labels::summary($note)); ?>" data-done="<?php echo Text::_('COM_CORKWALL_SHARED'); ?>" hidden><?php echo Text::_('COM_CORKWALL_SHARE'); ?></button>
			<?php endif; ?>
			<button type="button" class="btn btn-secondary" data-corkwall-print hidden><?php echo Text::_('COM_CORKWALL_PRINT'); ?></button>
			<span role="status" data-corkwall-shared></span>
		</div>
		<?php if ($note->state) : ?>
			<p class="corkwall-address"><?php echo $this->escape($this->board->title); ?><br><?php echo $this->escape($this->address); ?></p>
		<?php endif; ?>
	<?php endif; ?>
	<?php echo Brand::contact(); ?>
</div>
