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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Uddeim;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

HTMLHelper::_('form.csrf');

$token  = HTMLHelper::_('form.token');
$topics = $this->board->getTopics();
$filter = $this->search !== '' || $this->topic !== '';
?>
<div class="com-corkwall<?php echo $this->inColumns ? ' is-columns' : ''; ?>" data-corkwall>
	<h1><?php echo $this->escape($this->board->title); ?></h1>
	<?php if ($this->board->description) : ?>
		<p><?php echo nl2br($this->escape($this->board->description)); ?></p>
	<?php endif; ?>

	<?php if ($this->form) : ?>
		<details class="corkwall-new"<?php echo $this->form->getValue('text') ? ' open' : ''; ?>>
			<summary class="btn btn-primary"><?php echo Text::_('COM_CORKWALL_NEW_NOTE'); ?></summary>
			<form action="<?php echo $this->action; ?>" method="post" enctype="multipart/form-data" class="form-validate">
				<?php echo $this->form->renderFieldset('note'); ?>
				<button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CORKWALL_POST_NOTE'); ?></button>
				<?php if ($this->board->approval && !$this->canModerate) : ?>
					<p class="form-text"><?php echo Text::_('COM_CORKWALL_APPROVAL_HINT'); ?></p>
				<?php endif; ?>
				<input type="hidden" name="task" value="note.add">
				<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
				<?php echo $token; ?>
			</form>
		</details>
	<?php elseif ($this->fullMessage) : ?>
		<p class="alert alert-info"><?php echo Text::_($this->fullMessage); ?></p>
	<?php elseif ($this->getCurrentUser()->guest) : ?>
		<p><?php echo Text::_('COM_CORKWALL_LOGIN_HINT'); ?></p>
	<?php endif; ?>

	<?php if ($this->reportedNotes) : ?>
		<div class="alert alert-warning corkwall-reported">
			<p><?php echo Text::_('COM_CORKWALL_REPORTED_NOTES'); ?></p>
			<ul>
				<?php foreach ($this->reportedNotes as $note) : ?>
					<li><a href="<?php echo Route::_(Uddeim::getNoteLink($note)); ?>"><?php echo $this->escape(Uddeim::title($note->text)); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<?php if ($filter || $topics || $this->pagination->pagesTotal > 1) : ?>
		<form action="<?php echo $this->action; ?>" method="get" class="corkwall-search" role="search">
			<?php if (!\Joomla\CMS\Factory::getApplication()->get('sef')) : ?>
				<input type="hidden" name="option" value="com_corkwall">
				<input type="hidden" name="view" value="board">
			<?php endif; ?>
			<input type="hidden" name="id" value="<?php echo (int) $this->board->id; ?>">
			<div>
				<label for="corkwall-search"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
				<input type="search" id="corkwall-search" name="search" class="form-control" maxlength="100" value="<?php echo $this->escape($this->search); ?>">
			</div>
			<?php if ($topics) : ?>
				<div>
					<label for="corkwall-topic"><?php echo Text::_('COM_CORKWALL_FIELD_TOPIC'); ?></label>
					<select id="corkwall-topic" name="topic" class="form-select">
						<option value=""><?php echo Text::_('COM_CORKWALL_ALL_TOPICS'); ?></option>
						<?php foreach ($topics as $topic) : ?>
							<option value="<?php echo $this->escape($topic); ?>"<?php echo $topic === $this->topic ? ' selected' : ''; ?>><?php echo $this->escape($topic); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endif; ?>
			<button type="submit" class="btn btn-secondary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
			<?php if ($filter) : ?>
				<a href="<?php echo $this->action; ?>"><?php echo Text::_('COM_CORKWALL_SHOW_ALL'); ?></a>
				<p role="status"><?php echo Text::plural('COM_CORKWALL_N_FOUND', (int) $this->pagination->total); ?></p>
			<?php endif; ?>
		</form>
	<?php endif; ?>

	<?php echo $this->loadTemplate($this->board->layout === 'cork' ? 'cork' : 'messages'); ?>
	<?php if ($this->pagination->pagesTotal > 1) : ?>
		<div class="corkwall-pages"><?php echo $this->pagination->getPagesLinks(); ?></div>
	<?php endif; ?>
</div>
