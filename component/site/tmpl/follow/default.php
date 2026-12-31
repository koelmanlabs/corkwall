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

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Follow\HtmlView $this */
?>
<div class="com-corkwall">
	<h1><?php echo Text::_('COM_CORKWALL_FOLLOW_STOP'); ?></h1>
	<p><?php echo $this->escape(Text::sprintf('COM_CORKWALL_FOLLOW_STOP_ASK', $this->boardTitle)); ?></p>
	<form action="<?php echo Route::_('index.php?option=com_corkwall'); ?>" method="post">
		<button type="submit" name="task" value="follow.leave" class="btn btn-primary"><?php echo Text::_('COM_CORKWALL_FOLLOW_STOP'); ?></button>
		<input type="hidden" name="id" value="<?php echo $this->boardId; ?>">
		<input type="hidden" name="user" value="<?php echo $this->userId; ?>">
		<input type="hidden" name="key" value="<?php echo $this->escape($this->key); ?>">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</div>
