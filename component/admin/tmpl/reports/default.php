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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Reports\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('multiselect')->useStyle('com_corkwall.board');

$user      = $this->getCurrentUser();
$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn  = $this->escape($this->state->get('list.direction'));
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&view=reports'); ?>" method="post" name="adminForm" id="adminForm">
	<div id="j-main-container" class="j-main-container">
		<?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
		<?php if (!$this->items) : ?>
			<div class="alert alert-info"><?php echo Text::_('COM_CORKWALL_REPORTS_EMPTY'); ?></div>
		<?php else : ?>
			<table class="table">
				<caption class="visually-hidden"><?php echo Text::_('COM_CORKWALL_MENU_REPORTS'); ?></caption>
				<thead>
					<tr>
						<td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
						<th scope="col"><?php echo Text::_('COM_CORKWALL_FIELD_TEXT'); ?></th>
						<th scope="col" class="w-30"><?php echo Text::_('COM_CORKWALL_REPORTED_BY'); ?></th>
						<th scope="col" class="w-15"><?php echo HTMLHelper::_('searchtools.sort', 'COM_CORKWALL_FIELD_BOARD', 'b.title', $listDirn, $listOrder); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo Text::_('JAUTHOR'); ?></th>
						<th scope="col" class="w-15 d-none d-md-table-cell"><?php echo HTMLHelper::_('searchtools.sort', 'JDATE', 'a.created', $listDirn, $listOrder); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ($this->items as $i => $item) : ?>
					<?php $asset = 'com_corkwall.board.' . (int) $item->board_id; ?>
					<tr>
						<td class="text-center"><?php echo HTMLHelper::_('grid.id', $i, $item->id, false, 'cid', 'cb', $item->id); ?></td>
						<th scope="row">
							<?php echo Photos::render($item); ?>
							<?php $text = $this->escape(mb_strimwidth(($item->title === '' ? '' : $item->title . ': ') . $item->text, 0, 100, '…', 'UTF-8')); ?>
							<?php if ($user->authorise('core.edit', $asset)) : ?>
								<a href="<?php echo Route::_('index.php?option=com_corkwall&task=note.edit&id=' . (int) $item->id); ?>"><?php echo $text; ?></a>
							<?php else : ?>
								<?php echo $text; ?>
							<?php endif; ?>
							<div class="small">
								<a href="<?php echo Route::link('site', Uddeim::getNoteLink($item)); ?>" target="_blank"><?php echo Text::_('COM_CORKWALL_SHOW_ON_BOARD'); ?></a>
							</div>
						</th>
						<td>
							<ul class="list-unstyled mb-0">
								<?php foreach (array_slice($item->reports, 0, 10) as $report) : ?>
									<li><strong><?php echo $this->escape($report->name); ?></strong><?php echo $report->reason === '' ? '' : ': ' . $this->escape($report->reason); ?></li>
								<?php endforeach; ?>
							</ul>
							<?php if (count($item->reports) > 1) : ?>
								<span class="badge bg-danger"><?php echo Text::plural('COM_CORKWALL_N_REPORTS', count($item->reports)); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo $this->escape($item->board_title); ?></td>
						<td class="d-none d-md-table-cell"><?php echo $this->escape($item->author); ?></td>
						<td class="d-none d-md-table-cell"><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC5')); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php echo $this->pagination->getListFooter(); ?>
		<?php endif; ?>
		<?php echo $this->filterForm->renderControlFields(); ?>
	</div>
</form>
