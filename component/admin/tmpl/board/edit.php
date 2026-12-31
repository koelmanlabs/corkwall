<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Board\HtmlView $this */

$this->getDocument()->addScriptOptions('com_corkwall.kinds', Text::_('COM_CORKWALL_REQUEST_KINDS'));
$assets = $this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')->useScript('com_corkwall.purpose')->useStyle('com_corkwall.admin');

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
		<div class="col-lg-5">
			<?php echo $this->form->renderFieldset('settings'); ?>
			<details class="corkwall-limits"<?php echo $this->form->getValue('purpose', 'params') === Purpose::ALL ? ' open' : ''; ?>>
				<summary><?php echo Text::_('COM_CORKWALL_FIELDSET_LIMITS'); ?></summary>
				<?php echo $this->form->renderFieldset('limits'); ?>
			</details>
		</div>
	</div>
	<?php if ($this->form->getField('rules')) : ?>
		<div class="main-card p-4 mt-3">
			<details class="corkwall-limits">
				<summary><?php echo Text::_('COM_CORKWALL_FIELDSET_PERMISSIONS'); ?></summary>
				<p><?php echo Text::_('COM_CORKWALL_FIELDSET_PERMISSIONS_DESC'); ?></p>
				<?php echo $this->form->getInput('rules'); ?>
			</details>
		</div>
	<?php endif; ?>
	<?php echo $this->form->renderControlFields(); ?>
</form>
