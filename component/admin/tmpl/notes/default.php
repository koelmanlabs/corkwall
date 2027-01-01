<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Notes\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('multiselect')->useStyle('com_corkwall.board');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&view=notes'); ?>" method="post" name="adminForm" id="adminForm">
	<div id="j-main-container" class="j-main-container">
		<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
		<?php if (!$this->items) : ?>
			<div class="alert alert-info"><?php echo Text::_('COM_CORKWALL_NOTES_EMPTY'); ?></div>
		<?php else : ?>
			<table class="table">
				<caption class="visually-hidden"><?php echo Text::_('COM_CORKWALL_MENU_NOTES'); ?></caption>
				<thead>
					<tr>
						<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
						<th scope="col" class="w-1 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?></th>
						<th scope="col"><?php echo Text::_('COM_CORKWALL_FIELD_TEXT'); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CORKWALL_FIELD_BOARD', 'b.title', $listDirn, $listOrder); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo Text::_('JAUTHOR'); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.created', $listDirn, $listOrder); ?></th>
						<th scope="col" class="w-5 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->items as $i => $item) : ?>
					<?php $asset = 'com_corkwall.board.' . (int) $item->board_id; ?>
					<tr>
						<td class="text-center">
							<?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->id); ?>
							<?php if ((int) $item->state === 0 && $user->authorise('core.edit.state', $asset)) : ?>
								<input type="hidden" name="note_version[<?php echo (int) $item->id; ?>]" value="<?php echo NoteTable::getVersion($item); ?>">
							<?php endif; ?>
						</td>
						<td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'notes.', $user->authorise('core.edit.state', $asset)); ?></td>
						<th scope="row">
							<div class="corkwall-row">
								<?php echo Photos::render($item); ?>
								<div>
									<?php $text = $this->escape(mb_strimwidth($item->title === '' ? $item->text : $item->title, 0, 100, '…', 'UTF-8')); ?>
									<?php if ($user->authorise('core.edit', $asset)) : ?>
										<a href="<?php echo Route::_('index.php?option=com_corkwall&task=note.edit&id=' . (int) $item->id); ?>"><?php echo $text; ?></a>
									<?php else : ?>
										<?php echo $text; ?>
									<?php endif; ?>
									<?php if ($item->featured) : ?>
										<span class="badge bg-warning text-dark"><?php echo Text::_('COM_CORKWALL_FEATURED'); ?></span>
									<?php endif; ?>
									<?php if ($item->title !== '') : ?>
										<div class="corkwall-line"><?php echo $this->escape(mb_strimwidth($item->text, 0, 160, '…', 'UTF-8')); ?></div>
									<?php endif; ?>
									<div class="small fw-normal d-md-none"><?php echo $this->escape($item->board_title); ?></div>
									<?php echo $item->board_title === null ? '' : Labels::render($item, $item); ?>
								</div>
							</div>
						</th>
						<td class="d-none d-md-table-cell"><?php echo $this->escape($item->board_title); ?></td>
						<td class="d-none d-md-table-cell">
							<?php echo $this->escape($item->author); ?>
							<?php if ($item->contact !== Contact::NAME) : ?>
								<div class="small"><?php echo Text::_('COM_CORKWALL_CONTACT_' . strtoupper($item->contact)); ?></div>
							<?php endif; ?>
						</td>
						<td class="d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?></td>
						<td class="d-none d-md-table-cell"><?php echo (int) $item->id; ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php echo $this->pagination->getListFooter(); ?>
		<?php endif; ?>
		<?php echo $this->filterForm->renderControlFields(); ?>
	</div>
</form>
