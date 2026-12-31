<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Jem;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */
?>
<section class="corkwall-jem" aria-labelledby="corkwall-jem">
	<h2 id="corkwall-jem"><?php echo Text::_('COM_CORKWALL_JEM'); ?></h2>
	<ul>
		<?php foreach ($this->jemEvents as $event) : ?>
			<li>
				<?php echo Labels::event($event); ?>
				<?php echo Labels::jemEvent($event); ?>
			</li>
		<?php endforeach; ?>
	</ul>
	<p><a href="<?php echo $this->escape(Jem::getListUrl()); ?>"><?php echo Text::_('COM_CORKWALL_JEM_ALL'); ?></a></p>
</section>
