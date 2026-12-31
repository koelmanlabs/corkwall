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
use Joomla\CMS\Uri\Uri;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Labels;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;

/** The details that only some members see. The board only has a link: they are on the page of the note. @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */

$note = $this->note;

if (!$note->hasPrivate) {
	return;
}

$name = '<span class="visually-hidden">: ' . $this->escape(Labels::summary($note)) . '</span>';

if (!$this->isSingle) {
	$text = match (true) {
		$note->privateRequests > 0 => Text::plural('COM_CORKWALL_PRIVATE_N_REQUESTS', $note->privateRequests),
		$note->canReadPrivate      => Text::_('COM_CORKWALL_PRIVATE_VIEW'),
		$note->canAskPrivate       => Text::_('COM_CORKWALL_PRIVATE_ASK'),
		default                    => Text::_('COM_CORKWALL_PRIVATE'),
	};
	// Whoever has to answer sees that without opening the note.
	echo '<p class="corkwall-write corkwall-lock' . ($note->privateRequests ? '' : ' corkwall-extra') . '"><a href="' . Route::_(Labels::pageLink($note)) . '#corkwall-private">' . $text . $name . '</a></p>';

	return;
}

$hidden = '<input type="hidden" name="single" value="1">'
	. '<input type="hidden" name="id" value="' . (int) $note->id . '">'
	. '<input type="hidden" name="board_id" value="' . (int) $this->board->id . '">'
	. HTMLHelper::_('form.token');
$groups = [];

foreach ($this->private['people'] as $person) {
	$groups[(int) $person->state][] = $person;
}
?>
<section class="corkwall-private" id="corkwall-private" aria-labelledby="corkwall-private-title">
	<h2 id="corkwall-private-title" class="corkwall-lock"><?php echo Text::_('COM_CORKWALL_PRIVATE'); ?></h2>

	<?php if ($note->canReadPrivate) : ?>
		<p class="corkwall-private-text"><?php echo nl2br($this->escape($this->private['text'])); ?></p>
		<?php if ($note->isPrivateReview) : ?>
			<p class="corkwall-private-hint"><?php echo Text::_('COM_CORKWALL_PRIVATE_REVIEW'); ?></p>
		<?php elseif (!$note->canDecidePrivate) : ?>
			<p class="corkwall-private-hint"><?php echo Text::_('COM_CORKWALL_PRIVATE_KEEP'); ?></p>
		<?php endif; ?>
	<?php elseif ($this->getCurrentUser()->guest) : ?>
		<p><a href="<?php echo $this->escape(Route::_('index.php?option=com_users&view=login&return=' . urlencode(base64_encode(Uri::getInstance()->toString() . '#corkwall-private')), false)); ?>" rel="nofollow"><?php echo Text::_('COM_CORKWALL_PRIVATE_LOGIN'); ?></a></p>
	<?php elseif ($note->privateState === PrivateInfo::ASKED) : ?>
		<p><?php echo Text::_('COM_CORKWALL_PRIVATE_WAITS'); ?></p>
	<?php elseif ($note->privateState === PrivateInfo::REFUSED) : ?>
		<p><?php echo Text::_('COM_CORKWALL_PRIVATE_NO'); ?></p>
	<?php elseif (!$note->canAskPrivate && !$note->canUnlockPrivate) : ?>
		<p><?php echo Text::_('COM_CORKWALL_PRIVATE_CLOSED'); ?></p>
	<?php endif; ?>

	<?php if ($note->canAskPrivate) : ?>
		<form action="<?php echo $this->action; ?>" method="post">
			<label for="corkwall-ask"><?php echo Text::_('COM_CORKWALL_PRIVATE_MESSAGE'); ?></label>
			<textarea id="corkwall-ask" name="message" rows="3" maxlength="<?php echo PrivateInfo::MAX_MESSAGE; ?>" class="form-control" aria-describedby="corkwall-ask-hint"></textarea>
			<p class="corkwall-private-hint" id="corkwall-ask-hint"><?php echo $note->relayName === '' ? Text::_('COM_CORKWALL_PRIVATE_HINT') : $this->escape(Text::sprintf('COM_CORKWALL_PRIVATE_HINT_RELAY', $note->relayName)); ?></p>
			<button type="submit" name="task" value="note.ask" class="btn btn-primary btn-sm"><?php echo Text::_('COM_CORKWALL_PRIVATE_ASK'); ?></button>
			<?php echo $hidden; ?>
		</form>
	<?php endif; ?>

	<?php if ($note->canUnlockPrivate) : ?>
		<form action="<?php echo $this->action; ?>" method="post">
			<label for="corkwall-password"><?php echo Text::_('COM_CORKWALL_PRIVATE_PASSWORD'); ?></label>
			<input type="password" id="corkwall-password" name="password" maxlength="<?php echo PrivateInfo::MAX_PASSWORD; ?>" required autocomplete="off" class="form-control" aria-describedby="corkwall-password-hint">
			<p class="corkwall-private-hint" id="corkwall-password-hint"><?php echo Text::_('COM_CORKWALL_PRIVATE_PASSWORD_HINT'); ?></p>
			<button type="submit" name="task" value="note.unlock" class="btn btn-secondary btn-sm"><?php echo Text::_('COM_CORKWALL_PRIVATE_OPEN'); ?></button>
			<?php echo $hidden; ?>
		</form>
	<?php endif; ?>

	<?php if ($note->canDecidePrivate && !$groups) : ?>
		<p class="corkwall-private-hint"><?php echo Text::_('COM_CORKWALL_PRIVATE_NOBODY'); ?></p>
	<?php endif; ?>
	<?php foreach ($groups as $state => $people) : ?>
		<h3><?php echo Text::_(['COM_CORKWALL_PRIVATE_REQUESTS', 'COM_CORKWALL_PRIVATE_PEOPLE', 'COM_CORKWALL_PRIVATE_OTHERS'][$state]); ?></h3>
		<ul>
			<?php foreach ($people as $person) : ?>
				<li>
					<strong><?php echo $this->escape($person->name); ?></strong>
					<small><?php echo HTMLHelper::_('date', $person->created, Text::_('DATE_FORMAT_LC4')); ?><?php echo $person->by_password ? ', ' . Text::_('COM_CORKWALL_PRIVATE_BY_PASSWORD') : ''; ?></small>
					<?php if ($person->message !== '') : ?>
						<p><?php echo nl2br($this->escape($person->message)); ?></p>
					<?php endif; ?>
					<form action="<?php echo $this->action; ?>" method="post">
						<?php if ($state !== PrivateInfo::GRANTED) : ?>
							<button type="submit" name="task" value="note.grant" class="btn btn-primary btn-sm"><?php echo Text::_('COM_CORKWALL_PRIVATE_GRANT'); ?><span class="visually-hidden">: <?php echo $this->escape($person->name); ?></span></button>
						<?php endif; ?>
						<?php if ($state !== PrivateInfo::REFUSED) : ?>
							<button type="submit" name="task" value="note.refuse" class="btn btn-secondary btn-sm"><?php echo Text::_($state === PrivateInfo::ASKED ? 'COM_CORKWALL_PRIVATE_REFUSE' : 'COM_CORKWALL_PRIVATE_REVOKE'); ?><span class="visually-hidden">: <?php echo $this->escape($person->name); ?></span></button>
						<?php endif; ?>
						<input type="hidden" name="user" value="<?php echo (int) $person->user_id; ?>">
						<?php echo $hidden; ?>
					</form>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endforeach; ?>
</section>
