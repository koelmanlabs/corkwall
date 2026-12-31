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

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Boards\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('multiselect');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&view=boards'); ?>" method="post" name="adminForm" id="adminForm">
	<div id="j-main-container" class="j-main-container">
		<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
		<?php if (!$this->items) : ?>
			<div class="alert alert-info"><?php echo Text::_('COM_CORKWALL_BOARDS_EMPTY'); ?></div>
		<?php else : ?>
			<table class="table">
				<caption class="visually-hidden"><?php echo Text::_('COM_CORKWALL_MENU_BOARDS'); ?></caption>
				<thead>
					<tr>
						<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
						<th scope="col" class="w-1 text-center"><?php echo HTMLHelper::_('searchtools.sort', 'JSTATUS', 'a.state', $listDirn, $listOrder); ?></th>
						<th scope="col"><?php echo HTMLHelper::_('searchtools.sort', 'JGLOBAL_TITLE', 'a.title', $listDirn, $listOrder); ?></th>
						<th scope="col" class="w-15"><?php echo Text::_('COM_CORKWALL_MENU_NOTES'); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo Text::_('JGRID_HEADING_ACCESS'); ?></th>
						<th scope="col" class="w-5 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->items as $i => $item) : ?>
					<?php $asset = 'com_corkwall.board.' . (int) $item->id; ?>
					<tr>
						<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->title); ?></td>
						<td class="text-center"><?php echo HTMLHelper::_('jgrid.published', $item->state, $i, 'boards.', $user->authorise('core.edit.state', $asset)); ?></td>
						<th scope="row">
							<?php if ($user->authorise('core.edit', $asset)) : ?>
								<a href="<?php echo Route::_('index.php?option=com_corkwall&task=board.edit&id=' . (int) $item->id); ?>"><?php echo $this->escape($item->title); ?></a>
							<?php else : ?>
								<?php echo $this->escape($item->title); ?>
							<?php endif; ?>
							<?php if ($item->demo) : ?>
								<span class="badge bg-secondary"><?php echo Text::_('COM_CORKWALL_DEMO_BADGE'); ?></span>
							<?php endif; ?>
						</th>
						<td>
							<a href="<?php echo Route::_('index.php?option=com_corkwall&view=notes&filter[board_id]=' . (int) $item->id . '&filter[state]='); ?>"><?php echo (int) $item->notes; ?></a>
							<?php if ($item->pending) : ?>
								<span class="badge bg-warning text-dark"><?php echo Text::plural('COM_CORKWALL_N_PENDING', (int) $item->pending); ?></span>
							<?php endif; ?>
							<?php if ($item->reported && $user->authorise('core.edit.state', $asset)) : ?>
								<a class="badge bg-danger" href="<?php echo Route::_('index.php?option=com_corkwall&view=reports&filter[board_id]=' . (int) $item->id); ?>"><?php echo Text::plural('COM_CORKWALL_N_REPORTED', (int) $item->reported); ?></a>
							<?php endif; ?>
						</td>
						<td class="d-none d-md-table-cell"><?php echo $this->escape($item->access_title); ?></td>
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
