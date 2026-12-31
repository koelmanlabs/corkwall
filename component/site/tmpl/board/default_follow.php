<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Follows;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$days    = (int) ($this->follow->days ?? 7);
$choices = [];

// A new follower probably wants what the page shows now.
if ($regions = $this->board->getRegions()) {
	$choices['region'] = [Labels::regionName($this->board), ['' => Labels::allRegions($this->board)] + array_combine($regions, $regions)];
}

if ($topics = $this->board->getTopics()) {
	$choices['topic'] = [Text::_('COM_CORKWALL_FIELD_TOPIC'), ['' => Text::_('COM_CORKWALL_ALL_TOPICS')] + array_combine($topics, $topics)];
}
?>
<details class="corkwall-follow">
	<summary><?php echo Text::_($this->follow ? 'COM_CORKWALL_FOLLOW_ON_' . $days : 'COM_CORKWALL_FOLLOW'); ?></summary>
	<form action="<?php echo $this->action; ?>" method="post">
		<p class="form-text"><?php echo Text::_(Labels::key($this->board, 'COM_CORKWALL_FOLLOW_HINT')); ?></p>
		<div>
			<label for="corkwall-follow-days"><?php echo Text::_('COM_CORKWALL_FOLLOW_DAYS'); ?></label>
			<select id="corkwall-follow-days" name="days" class="form-select">
				<?php foreach (Follows::PERIODS as $value) : ?>
					<option value="<?php echo $value; ?>"<?php echo $value === $days ? ' selected' : ''; ?>><?php echo Text::_('COM_CORKWALL_FOLLOW_DAYS_' . $value); ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<?php foreach ($choices as $name => [$label, $options]) : ?>
			<div>
				<label for="corkwall-follow-<?php echo $name; ?>"><?php echo $this->escape($label); ?></label>
				<select id="corkwall-follow-<?php echo $name; ?>" name="<?php echo $name; ?>" class="form-select">
					<?php foreach ($options as $value => $text) : ?>
						<option value="<?php echo $this->escape($value); ?>"<?php echo (string) $value === ($this->follow->$name ?? $this->filters[$name]) ? ' selected' : ''; ?>><?php echo $this->escape($text); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endforeach; ?>
		<div>
			<button type="submit" name="task" value="follow.save" class="btn btn-secondary"><?php echo Text::_($this->follow ? 'JSAVE' : 'COM_CORKWALL_FOLLOW_START'); ?></button>
			<?php if ($this->follow) : ?>
				<button type="submit" name="task" value="follow.stop" class="btn btn-secondary"><?php echo Text::_('COM_CORKWALL_FOLLOW_STOP'); ?></button>
			<?php endif; ?>
		</div>
		<input type="hidden" name="board_id" value="<?php echo (int) $this->board->id; ?>">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>
</details>
