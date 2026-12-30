<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */
?>
<div class="corkwall-map" id="corkwall-map">
	<img src="<?php echo $this->escape($this->board->getMap()); ?>" alt="<?php echo $this->escape(Text::_('COM_CORKWALL_MAP')); ?>">
	<ul>
		<?php foreach ($this->places as $name => [$x, $y]) : ?>
			<?php $name = (string) $name; ?>
			<?php $number = $this->numbers[$name] ?? 0; ?>
			<?php $isCurrent = $name === $this->filters['place']; ?>
			<li<?php echo $x < 150 ? ' class="is-left"' : ($x > 850 ? ' class="is-right"' : ''); ?> style="left:<?php echo $x / 10; ?>%;top:<?php echo $y / 10; ?>%">
				<?php if ($number || $isCurrent) : ?>
					<a class="corkwall-spot" href="<?php echo $this->escape($this->getPlaceUrl($name)); ?>"<?php echo $isCurrent ? ' aria-current="true"' : ''; ?>>
						<b aria-hidden="true"><?php echo $number; ?></b><span><?php echo $this->escape($name); ?></span>
						<span class="visually-hidden"><?php echo Text::plural('COM_CORKWALL_N_ACTIVITIES', $number); ?></span>
					</a>
				<?php else : ?>
					<div class="corkwall-spot is-empty"><span><?php echo $this->escape($name); ?></span></div>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
