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
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Mailer;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\MailTexts;

/** @var \KoelmanLabs\Component\Corkwall\Administrator\View\Mails\HtmlView $this */

$key     = 'COM_CORKWALL_MAILS_' . strtoupper($this->type);
$options = 'index.php?option=com_config&view=component&component=com_corkwall';
$isHtml  = $this->example['html'] !== '';
?>
<div class="cw-page">
	<nav class="cw-card cw-kinds" aria-label="<?php echo Text::_('COM_CORKWALL_MENU_MAILS'); ?>">
		<?php foreach (array_keys(MailTexts::TYPES) as $type) : ?>
			<a href="<?php echo Route::_($this->link($type)); ?>"<?php echo $type === $this->type ? ' aria-current="page"' : ''; ?>>
				<?php echo Text::_('COM_CORKWALL_MAILS_' . strtoupper($type)); ?>
				<?php if (isset($this->changed[$type])) : ?>
					<span class="badge bg-info"><?php echo Text::_('COM_CORKWALL_MAILS_CHANGED'); ?></span>
				<?php endif; ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<div class="cw-columns cw-equal">
	<form action="<?php echo Route::_('index.php?option=com_corkwall'); ?>" method="post" name="adminForm" id="adminForm" class="cw-card" data-corkwall-mail>
		<h2><?php echo Text::_($key); ?></h2>
		<p class="cw-note"><?php echo Text::_($key . '_DESC'); ?></p>
		<?php if ($this->hasUddeim && in_array($this->type, ['access', 'granted', 'relay', 'waiting', 'reported'], true)) : ?>
			<p class="cw-note"><?php echo Text::_('COM_CORKWALL_MAILS_UDDEIM'); ?></p>
		<?php endif; ?>

		<?php if (count($this->languages) > 1) : ?>
			<div class="cw-field">
				<label for="cw-language"><?php echo Text::_('JFIELD_LANGUAGE_LABEL'); ?></label>
				<select id="cw-language" class="form-select" data-corkwall-language>
					<?php foreach ($this->languages as $tag => $name) : ?>
						<option value="<?php echo $this->escape($tag); ?>"<?php echo $tag === $this->language ? ' selected' : ''; ?>><?php echo $this->escape($name); ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		<?php endif; ?>

		<?php foreach (MailTexts::fields($this->type) as $field) : ?>
			<div class="cw-field">
				<label for="cw-<?php echo $field; ?>"><?php echo Text::_('COM_CORKWALL_MAILS_FIELD_' . strtoupper($field)); ?></label>
				<?php if (in_array($field, MailTexts::ONE_LINE, true)) : ?>
					<input type="text" class="form-control" id="cw-<?php echo $field; ?>" name="mail[<?php echo $field; ?>]" maxlength="<?php echo MailTexts::FIELDS[$field]; ?>" value="<?php echo $this->escape($this->texts[$field]); ?>">
				<?php else : ?>
					<textarea class="form-control" id="cw-<?php echo $field; ?>" name="mail[<?php echo $field; ?>]" rows="4" maxlength="<?php echo MailTexts::FIELDS[$field]; ?>"><?php echo $this->escape($this->texts[$field]); ?></textarea>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

		<fieldset class="cw-words">
			<legend><?php echo Text::_('COM_CORKWALL_MAILS_WORDS'); ?></legend>
			<?php foreach (MailTexts::TYPES[$this->type] as $word) : ?>
				<button type="button" class="btn btn-sm btn-secondary" data-corkwall-word="%<?php echo $word; ?>%"><?php echo Text::_('COM_CORKWALL_MAILS_WORD_' . strtoupper($word)); ?></button>
			<?php endforeach; ?>
		</fieldset>

		<input type="hidden" name="type" value="<?php echo $this->type; ?>">
		<input type="hidden" name="lang" value="<?php echo $this->escape($this->language); ?>">
		<input type="hidden" name="task" value="">
		<?php echo HTMLHelper::_('form.token'); ?>
	</form>

	<section class="cw-card cw-example" aria-labelledby="cw-example">
		<h2 id="cw-example"><?php echo Text::_('COM_CORKWALL_MAILS_EXAMPLE'); ?></h2>
		<p class="cw-subject" data-corkwall-subject><?php echo $this->escape($this->example['subject']); ?></p>
		<?php if ($isHtml) : ?>
			<iframe data-corkwall-html sandbox title="<?php echo Text::_('COM_CORKWALL_MAILS_EXAMPLE'); ?>" srcdoc="<?php echo htmlspecialchars(Mailer::forPage($this->example), ENT_QUOTES, 'UTF-8'); ?>"></iframe>
		<?php endif; ?>
		<details<?php echo $isHtml ? '' : ' open'; ?>>
			<summary><?php echo Text::_('COM_CORKWALL_MAILS_PLAIN'); ?></summary>
			<pre data-corkwall-text><?php echo $this->escape($this->example['text']); ?></pre>
		</details>
		<p class="cw-note">
			<?php echo Text::_($this->hasBrand ? 'COM_CORKWALL_MAILS_BRAND_ON' : 'COM_CORKWALL_MAILS_BRAND_OFF'); ?>
			<a href="<?php echo Route::_($options); ?>"><?php echo Text::_('COM_CORKWALL_MAILS_BRAND_LINK'); ?></a>
		</p>
	</section>
	</div>
</div>
