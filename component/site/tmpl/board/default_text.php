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

$text = $this->note->text;
$rest = '';

// A long text would make a message very high. On a cork board, the text scrolls.
if (!$this->board->isWall() && mb_strlen($text) > 600) {
	$start = mb_substr($text, 0, 400);
	$space = max((int) mb_strrpos($start, ' '), (int) mb_strrpos($start, "\n"));
	$start = $space > 200 ? mb_substr($start, 0, $space) : $start;
	$rest  = mb_substr($text, mb_strlen($start));
	$text  = $start;
}
?>
<?php if ($this->note->isFulfilled) : ?>
	<strong class="corkwall-status corkwall-fulfilled"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_FULFILLED')); ?></strong>
<?php endif; ?>
<?php if ($this->note->title !== '') : ?>
	<h2 class="corkwall-title"><?php echo $this->escape($this->note->title); ?></h2>
<?php endif; ?>
<?php if ($rest === '') : ?>
	<p class="corkwall-text"><?php echo nl2br($this->escape($text)); ?></p>
<?php else : ?>
	<div class="corkwall-text">
		<p><?php echo nl2br($this->escape($text)); ?></p>
		<details class="corkwall-more"<?php echo (int) $this->note->id === $this->target ? ' open' : ''; ?>>
			<summary><?php echo Text::_('COM_CORKWALL_READ_MORE'); ?></summary>
			<p><?php echo nl2br($this->escape(ltrim($rest))); ?></p>
		</details>
	</div>
<?php endif; ?>
