<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Boards\HtmlView $this */
?>
<div class="com-corkwall">
	<?php echo Brand::header(); ?>
	<h1><?php echo $this->escape($this->heading); ?></h1>
	<?php if (!$this->boards) : ?>
		<p class="alert alert-info"><?php echo Text::_('COM_CORKWALL_NO_BOARDS'); ?></p>
	<?php else : ?>
		<ul class="corkwall-messages">
			<?php foreach ($this->boards as $id => $board) : ?>
				<li class="corkwall-message">
					<h2 class="corkwall-title"><a href="<?php echo Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $id); ?>"><?php echo $this->escape($board->title); ?></a></h2>
					<?php if ($board->description) : ?>
						<p class="corkwall-text"><?php echo nl2br($this->escape($board->description)); ?></p>
					<?php endif; ?>
					<p class="corkwall-number"><?php echo Text::plural(Extras::needsDay($board) ? 'COM_CORKWALL_N_ACTIVITIES' : 'COM_CORKWALL_N_NOTES', $this->numbers[$id] ?? 0); ?></p>
					<?php if ($this->favourites[$id] ?? 0) : ?>
						<p class="corkwall-number"><a href="<?php echo Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $id . '&favourites=1'); ?>"><?php echo Text::plural('COM_CORKWALL_N_FAVOURITES', $this->favourites[$id]); ?></a></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<?php echo Brand::contact(); ?>
</div>
