<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/**
 * @var bool     $isLoaded
 * @var object[] $boards   The boards of the example that visitors can open, with id and title
 */
?>
<section class="cw-card" aria-labelledby="cw-example">
	<h2 id="cw-example"><?php echo Text::_('PLG_CORKWALL_EXAMPLE_HEADING'); ?></h2>
	<p class="cw-note"><?php echo Text::_($isLoaded ? 'PLG_CORKWALL_EXAMPLE_LOADED_DESC' : 'PLG_CORKWALL_EXAMPLE_DESC'); ?></p>
	<?php if ($boards) : ?>
		<ul class="list-inline mt-2 mb-0">
			<?php foreach ($boards as $board) : ?>
				<li class="list-inline-item me-4"><a href="<?php echo Route::link('site', 'index.php?option=com_corkwall&view=board&id=' . (int) $board->id); ?>" target="_blank"><?php echo htmlspecialchars($board->title, ENT_QUOTES, 'UTF-8'); ?></a></li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>
	<form action="<?php echo Route::_('index.php?option=com_ajax&group=corkwall&plugin=example&format=raw'); ?>" method="post">
		<?php if ($isLoaded) : ?>
			<details class="cw-table">
				<summary><?php echo Text::_('PLG_CORKWALL_EXAMPLE_REMOVE'); ?></summary>
				<p><?php echo Text::_('PLG_CORKWALL_EXAMPLE_REMOVE_DESC'); ?></p>
				<button type="submit" class="btn btn-danger" name="do" value="remove"><?php echo Text::_('PLG_CORKWALL_EXAMPLE_REMOVE'); ?></button>
			</details>
		<?php else : ?>
			<button type="submit" class="btn btn-secondary mt-3" name="do" value="load"><?php echo Text::_('PLG_CORKWALL_EXAMPLE_LOAD'); ?></button>
		<?php endif; ?>
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</section>
