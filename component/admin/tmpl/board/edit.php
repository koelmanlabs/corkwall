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

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Board\HtmlView $this */

$this->getDocument()->addScriptOptions('com_corkwall.kinds', Text::_('COM_CORKWALL_REQUEST_KINDS'));
$assets = $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')->useScript('com_corkwall.purpose')->useStyle('com_corkwall.admin');

// After removing a saved row, Joomla can give a new row the name of another one, which is then lost. See lastRowIndex in joomla-field-subform.js.
$assets->addInlineScript(
	"customElements.whenDefined('joomla-field-subform').then(() => document.querySelectorAll('#board-form joomla-field-subform').forEach((field) => { field.lastRowIndex = field.getRows().length; }));",
	[],
	['type' => 'module']
);

if ($this->form->getValue('relays', 'params')) {
	$this->form->removeField('relay_hint', 'params');
}

// The groups on each tab: the name of a fieldset in board.xml, and its heading.
$tabs = [
	'notes'   => ['COM_CORKWALL_TAB_NOTES', ['fill' => 'COM_CORKWALL_GROUP_FILL', 'rules' => 'COM_CORKWALL_GROUP_RULES']],
	'look'    => ['COM_CORKWALL_TAB_LOOK', ['look' => 'COM_CORKWALL_TAB_BOARD', 'look_notes' => 'COM_CORKWALL_TAB_NOTES']],
	'area'    => ['COM_CORKWALL_TAB_AREA', ['area' => 'COM_CORKWALL_TAB_AREA', 'map' => 'COM_CORKWALL_FIELD_MAP_TYPE']],
	'contact' => ['COM_CORKWALL_TAB_CONTACT', ['contact' => 'COM_CORKWALL_TAB_CONTACT', 'respond' => 'COM_CORKWALL_GROUP_RESPOND']],
	'more'    => ['COM_CORKWALL_TAB_MORE', ['follow' => 'COM_CORKWALL_GROUP_FOLLOW', 'limits' => 'COM_CORKWALL_FIELDSET_LIMITS']],
];
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="board-form" class="form-validate">
	<div class="corkwall-title"><?php echo $this->form->renderFieldset('title'); ?></div>
	<div class="main-card">
		<?php echo HTMLHelper::_('uitab.startTabSet', 'board', ['active' => 'board', 'recall' => true, 'breakpoint' => 768]); ?>

		<?php echo HTMLHelper::_('uitab.addTab', 'board', 'board', Text::_('COM_CORKWALL_TAB_BOARD')); ?>
		<div class="row">
			<div class="col-lg-9"><?php echo $this->form->renderFieldset('board'); ?></div>
			<div class="col-lg-3 form-vertical"><?php echo $this->form->renderFieldset('status'); ?></div>
		</div>
		<?php echo HTMLHelper::_('uitab.endTab'); ?>

		<?php foreach ($tabs as $name => [$title, $groups]) : ?>
			<?php echo HTMLHelper::_('uitab.addTab', 'board', $name, Text::_($title)); ?>
			<div class="row">
				<?php foreach ($groups as $group => $heading) : ?>
					<div class="col-xl-6" data-corkwall-group>
						<fieldset class="options-form">
							<legend><?php echo Text::_($heading); ?></legend>
							<?php echo $this->form->renderFieldset($group); ?>
						</fieldset>
					</div>
				<?php endforeach; ?>
			</div>
			<?php echo HTMLHelper::_('uitab.endTab'); ?>
		<?php endforeach; ?>

		<?php if ($this->form->getField('rules')) : ?>
			<?php echo HTMLHelper::_('uitab.addTab', 'board', 'permissions', Text::_('COM_CORKWALL_TAB_PERMISSIONS')); ?>
			<p><?php echo Text::_('COM_CORKWALL_FIELDSET_PERMISSIONS_DESC'); ?></p>
			<?php echo $this->form->getInput('rules'); ?>
			<?php echo HTMLHelper::_('uitab.endTab'); ?>
		<?php endif; ?>

		<?php echo HTMLHelper::_('uitab.endTabSet'); ?>
	</div>
	<?php echo $this->form->renderControlFields(); ?>
</form>
