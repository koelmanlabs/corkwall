<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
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
	<?php $tag = $this->isSingle ? 'h1' : 'h2'; ?>
	<<?php echo $tag; ?> class="corkwall-title"><?php echo $this->escape($this->note->title); ?></<?php echo $tag; ?>>
<?php endif; ?>
