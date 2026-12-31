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

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

if (!$this->note->canFavourite) {
	return;
}
?>
<form action="<?php echo $this->action; ?>" method="post" class="corkwall-favourite" data-corkwall-favourite>
	<button type="submit" aria-pressed="<?php echo $this->note->isFavourite ? 'true' : 'false'; ?>"<?php echo $this->isSingle ? ' class="btn btn-secondary"' : ' title="' . Text::_('COM_CORKWALL_FAVOURITE') . '"'; ?>>
		<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M12 20.5C5.5 15 3 12 3 8.5A4.6 4.6 0 0 1 12 6.6a4.6 4.6 0 0 1 9 1.9c0 3.5-2.5 6.5-9 12Z"/></svg>
		<span<?php echo $this->isSingle ? '' : ' class="visually-hidden"'; ?>><?php echo Text::_('COM_CORKWALL_FAVOURITE'); ?><span class="visually-hidden">: <?php echo $this->escape(Labels::summary($this->note)); ?></span></span>
	</button>
	<input type="hidden" name="task" value="<?php echo $this->note->isFavourite ? 'note.unfavourite' : 'note.favourite'; ?>">
	<input type="hidden" name="id" value="<?php echo (int) $this->note->id; ?>">
	<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
	<input type="hidden" name="start" value="<?php echo (int) $this->pagination->limitstart; ?>">
	<?php if ($this->isSingle) : ?>
		<input type="hidden" name="single" value="1">
	<?php endif; ?>
	<?php foreach ($this->filters as $name => $value) : ?>
		<input type="hidden" name="<?php echo $name; ?>" value="<?php echo $this->escape($value); ?>">
	<?php endforeach; ?>
	<?php echo HTMLHelper::_('form.token'); ?>
</form>
