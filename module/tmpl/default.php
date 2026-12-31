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

/**
 * @var array $activities The notes and events of JEM, the first activity first. An event of JEM has a url.
 * @var array $boards     The boards by ID.
 * @var bool  $showBoard  If the activities can be from more than one board.
 */
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<?php if (!$activities) : ?>
	<p><?php echo Text::_('MOD_CORKWALL_NONE'); ?></p>
<?php else : ?>
	<ul class="corkwall-upcoming">
		<?php foreach ($activities as $note) : ?>
			<li>
				<?php echo Labels::event($note); ?>
				<?php if (isset($note->url)) : ?>
					<?php echo Labels::jemEvent($note); ?>
				<?php else : ?>
				<a href="<?php echo Route::_('index.php?option=com_corkwall&view=board&id=' . (int) $note->board_id . '&noteid=' . (int) $note->id); ?>#note-<?php echo (int) $note->id; ?>"><?php echo $escape(Labels::summary($note)); ?></a>
				<?php if ($showBoard) : ?>
					<small><?php echo $escape($boards[(int) $note->board_id]->title); ?></small>
				<?php endif; ?>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
