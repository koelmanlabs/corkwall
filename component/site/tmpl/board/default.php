<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Site\Helper\Brand;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

HTMLHelper::_('form.csrf');

$token  = HTMLHelper::_('form.token');
$topics = $this->board->getTopics();
$filter = implode('', $this->filters) !== '';
$select = [];
$member = !$this->getCurrentUser()->guest;
// Without anything to choose, the form appears with the first favourite, see board.js.
$search = $filter || $this->hasFavourites || $this->pagination->pagesTotal > 1;

if ($regions = $this->board->getRegions()) {
	$select['region'] = [Labels::regionName($this->board), ['' => Labels::allRegions($this->board)] + array_combine($regions, $regions)];
}

if ($topics) {
	$select['topic'] = [Text::_('COM_CORKWALL_FIELD_TOPIC'), ['' => Text::_('COM_CORKWALL_ALL_TOPICS')] + array_combine($topics, $topics)];
}

if ($this->board->events) {
	$select['when'] = [Text::_('COM_CORKWALL_WHEN'), ['' => Text::_('COM_CORKWALL_WHEN_ALL')]];

	foreach ($this::PERIODS as $days) {
		$select['when'][1][$days] = Text::sprintf('COM_CORKWALL_WHEN_DAYS', $days);
	}
}

if ($this->places) {
	$names = array_map('strval', array_keys($this->places));
	$select['place'] = [Text::_('COM_CORKWALL_PLACE'), ['' => Text::_('COM_CORKWALL_ALL_PLACES')] + array_combine($names, $names)];
}
?>
<div class="com-corkwall<?php echo $this->inColumns ? ' is-columns' : ''; ?>" data-corkwall>
	<?php echo Brand::header(); ?>
	<h1><?php echo $this->escape($this->board->title); ?></h1>
	<?php if ($this->board->description) : ?>
		<p><?php echo nl2br($this->escape($this->board->description)); ?></p>
	<?php endif; ?>

	<?php if ($this->form) : ?>
		<details class="corkwall-new" id="corkwall-form"<?php echo $this->form->getValue('text') ? ' open' : ''; ?>>
			<summary class="btn btn-primary"><?php echo Text::_(Labels::key($this->board, $this->edited ? 'COM_CORKWALL_EDIT_NOTE' : 'COM_CORKWALL_NEW_NOTE')); ?></summary>
			<?php if ($this->repeated) : ?>
				<p class="form-text"><?php echo Text::_('COM_CORKWALL_REPEAT_HINT'); ?></p>
			<?php elseif ($this->past) : ?>
				<details class="corkwall-past">
					<summary><?php echo Text::_('COM_CORKWALL_PAST'); ?></summary>
					<ul>
						<?php foreach ($this->past as $note) : ?>
							<li><a href="<?php echo $this->escape($this->getRepeatUrl((int) $note->id)); ?>"><?php echo $this->escape(Labels::summary($note)); ?></a> (<?php echo HTMLHelper::_('date', $note->event_date, Text::_('DATE_FORMAT_LC4'), null); ?>)</li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php endif; ?>
			<form action="<?php echo $this->action; ?>" method="post" enctype="multipart/form-data" class="form-validate">
				<?php echo $this->form->renderFieldset('note'); ?>
				<button type="submit" class="btn btn-primary"><?php echo Text::_($this->edited ? 'JSAVE' : 'COM_CORKWALL_POST_NOTE'); ?></button>
				<?php if ($this->edited) : ?>
					<a class="btn btn-secondary" href="<?php echo $this->action; ?>"><?php echo Text::_('JCANCEL'); ?></a>
					<input type="hidden" name="id" value="<?php echo (int) $this->edited->id; ?>">
				<?php endif; ?>
				<?php if ($this->board->approval && !$this->canModerate) : ?>
					<p class="form-text"><?php echo Text::_(Labels::key($this->board, $this->edited ? 'COM_CORKWALL_EDIT_APPROVAL_HINT' : 'COM_CORKWALL_APPROVAL_HINT')); ?></p>
				<?php endif; ?>
				<input type="hidden" name="task" value="<?php echo $this->edited ? 'note.save' : 'note.add'; ?>">
				<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
				<?php echo $token; ?>
			</form>
		</details>
	<?php elseif ($this->fullMessage) : ?>
		<p class="alert alert-info"><?php echo Text::_(Labels::key($this->board, $this->fullMessage)); ?></p>
	<?php elseif ($this->getCurrentUser()->guest) : ?>
		<p id="corkwall-form"><a href="<?php echo $this->escape($this->getLoginUrl()); ?>" rel="nofollow"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_LOGIN_HINT')); ?></a></p>
	<?php endif; ?>

	<?php echo $this->canFollow ? $this->loadTemplate('follow') : ''; ?>

	<?php if ($search || $select || $member) : ?>
		<form action="<?php echo $this->action; ?>" method="get" class="corkwall-search" role="search"<?php echo $search || $select ? '' : ' hidden'; ?>>
			<?php if (!\Joomla\CMS\Factory::getApplication()->get('sef')) : ?>
				<input type="hidden" name="option" value="com_corkwall">
				<input type="hidden" name="view" value="board">
			<?php endif; ?>
			<input type="hidden" name="id" value="<?php echo (int) $this->board->id; ?>">
			<div>
				<label for="corkwall-search"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
				<input type="search" id="corkwall-search" name="search" class="form-control" maxlength="100" value="<?php echo $this->escape($this->filters['search']); ?>">
			</div>
			<button type="submit" class="btn btn-secondary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
			<?php if ($select || $member) : ?>
				<details class="corkwall-filters" open data-corkwall-filters<?php echo implode('', array_diff_key($this->filters, ['search' => ''])) !== '' ? '="used"' : ''; ?>>
					<summary class="btn btn-secondary"><?php echo Text::_('COM_CORKWALL_FILTERS'); ?></summary>
					<div class="corkwall-filter-fields">
						<?php foreach ($select as $name => [$label, $options]) : ?>
							<div>
								<label for="corkwall-<?php echo $name; ?>"><?php echo $this->escape($label); ?></label>
								<select id="corkwall-<?php echo $name; ?>" name="<?php echo $name; ?>" class="form-select">
									<?php foreach ($options as $value => $text) : ?>
										<option value="<?php echo $this->escape($value); ?>"<?php echo (string) $value === $this->filters[$name] ? ' selected' : ''; ?>><?php echo $this->escape($text); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						<?php endforeach; ?>
						<?php if ($member) : ?>
							<label class="corkwall-mine"><input type="checkbox" name="mine" value="1" class="form-check-input"<?php echo $this->filters['mine'] ? ' checked' : ''; ?>> <?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_MINE')); ?></label>
							<label class="corkwall-mine"><input type="checkbox" name="favourites" value="1" class="form-check-input"<?php echo $this->filters['favourites'] ? ' checked' : ''; ?>> <?php echo Text::_('COM_CORKWALL_FAVOURITES'); ?></label>
						<?php endif; ?>
					</div>
				</details>
			<?php endif; ?>
			<?php if ($filter) : ?>
				<a href="<?php echo $this->action; ?>"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_SHOW_ALL')); ?></a>
				<p role="status"><?php echo Text::plural(Labels::key($this->board, 'COM_CORKWALL_N_FOUND'), (int) $this->pagination->total); ?></p>
			<?php endif; ?>
		</form>
	<?php endif; ?>

	<?php echo $this->mapType ? $this->loadTemplate('map' . $this->mapType) : ''; ?>
	<?php echo $this->jemEvents ? $this->loadTemplate('jem') : ''; ?>
	<?php echo $this->loadTemplate($this->board->isWall() ? 'cork' : 'messages'); ?>
	<?php if ($this->pagination->pagesTotal > 1) : ?>
		<div class="corkwall-pages"><?php echo $this->pagination->getPagesLinks(); ?></div>
	<?php endif; ?>
	<?php if ($this->feedUrl !== '') : ?>
		<p class="corkwall-feed"><a href="<?php echo $this->escape($this->feedUrl); ?>" type="application/rss+xml"><?php echo Text::_('COM_CORKWALL_FEED'); ?></a></p>
	<?php endif; ?>
	<?php echo Brand::contact(); ?>
</div>
