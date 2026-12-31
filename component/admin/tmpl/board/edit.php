<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Board\HtmlView $this */

$assets = $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');

// After removing a saved row, Joomla can give a new row the name of another one, which is then lost. See lastRowIndex in joomla-field-subform.js.
$assets->addInlineScript(
	"customElements.whenDefined('joomla-field-subform').then(() => document.querySelectorAll('#board-form joomla-field-subform').forEach((field) => { field.lastRowIndex = field.getRows().length; }));",
	[],
	['type' => 'module']
);
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="board-form" class="form-validate">
	<div class="row main-card p-4">
		<div class="col-lg-7"><?php echo $this->form->renderFieldset('details'); ?></div>
		<div class="col-lg-5"><?php echo $this->form->renderFieldset('settings'); ?></div>
	</div>
	<?php if ($this->form->getField('rules')) : ?>
		<div class="main-card p-4 mt-3"><?php echo $this->form->getInput('rules'); ?></div>
	<?php endif; ?>
	<?php echo $this->form->renderControlFields(); ?>
</form>
