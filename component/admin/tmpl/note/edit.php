<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Note\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')->useStyle('com_corkwall.board');
?>
<form action="<?php echo Route::_('index.php?option=com_corkwall&layout=edit&id=' . (int) $this->item->id); ?>" method="post" name="adminForm" id="note-form" class="form-validate">
	<div class="main-card p-4">
		<?php echo Photos::render($this->item); ?>
		<?php echo $this->form->renderFieldset('details'); ?>
	</div>
	<?php echo $this->form->renderControlFields(); ?>
</form>
