<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Tiles;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$question = Tiles::question();
?>
<div id="corkwall-map" data-corkwall-map data-view="<?php echo $this->escape(json_encode($this->board->getView())); ?>" data-pins="<?php echo $this->escape(json_encode($this->pins)); ?>" data-target="<?php echo $this->target; ?>"<?php echo Tiles::attributes(); ?>>
	<?php echo $question; ?>
	<div data-area>
		<div class="corkwall-osm" data-map role="region" aria-label="<?php echo $this->escape(Text::_('COM_CORKWALL_MAP')); ?>"></div>
		<?php if ($question) : ?>
			<button type="button" class="btn btn-link btn-sm" data-forget><?php echo Text::_('COM_CORKWALL_MAP_FORGET'); ?></button>
		<?php endif; ?>
	</div>
</div>
