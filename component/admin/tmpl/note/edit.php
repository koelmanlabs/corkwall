<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Note\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')->useStyle('com_corkwall.board');
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="note-form" class="form-validate">
	<div class="row">
		<div class="col-lg-8">
			<div class="main-card p-4">
				<?php echo Photos::render($this->item); ?>
				<?php echo $this->form->renderFieldset('details'); ?>
				<?php if ($this->form->getFieldset('when')) : ?>
					<fieldset class="options-form">
						<legend><?php echo Text::_('COM_CORKWALL_GROUP_WHEN'); ?></legend>
						<?php echo $this->form->renderFieldset('when'); ?>
					</fieldset>
				<?php endif; ?>
			</div>
		</div>
		<div class="col-lg-4">
			<div class="main-card p-4 form-vertical">
				<?php foreach (['status', 'author', 'look'] as $group) : ?>
					<?php echo $this->form->renderFieldset($group); ?>
				<?php endforeach; ?>
			</div>
		</div>
	</div>
	<?php echo $this->form->renderControlFields(); ?>
</form>
