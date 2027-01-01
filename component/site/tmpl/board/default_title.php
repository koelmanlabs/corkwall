<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */
?>
<?php if ($this->note->featured) : ?>
	<strong class="corkwall-status corkwall-featured"><span aria-hidden="true">★</span> <span><?php echo Text::_('COM_CORKWALL_FEATURED'); ?></span></strong>
<?php endif; ?>
<?php if ($this->note->isFulfilled) : ?>
	<strong class="corkwall-status corkwall-fulfilled"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_FULFILLED')); ?></strong>
<?php endif; ?>
<?php if ($this->note->title !== '') : ?>
	<?php $tag   = $this->isSingle ? 'h1' : 'h2'; ?>
	<?php $title = $this->escape($this->note->title); ?>
	<?php // A note on a wall opens on the wall. ?>
	<?php if (!$this->isSingle && !$this->board->isWall()) : ?>
		<?php $title = '<a href="' . Route::_(Labels::pageLink($this->note)) . '">' . $title . '</a>'; ?>
	<?php endif; ?>
	<<?php echo $tag; ?> class="corkwall-title"><?php echo $title; ?></<?php echo $tag; ?>>
<?php endif; ?>
