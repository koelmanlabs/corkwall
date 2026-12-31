<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;

/** @var \KoelmanLabs\Component\Corkwall\Site\View\Board\HtmlView $this */
?>
<?php if ($this->note->isFulfilled) : ?>
	<?php // Nobody has to respond any more. ?>
<?php elseif ($this->note->relayName !== '') : ?>
	<p class="corkwall-contact"><?php echo $this->escape(Text::sprintf('COM_CORKWALL_ANSWER_VIA', $this->note->relayName)); ?></p>
<?php elseif ($this->note->phone !== '') : ?>
	<p class="corkwall-contact"><?php echo Text::_('COM_CORKWALL_PHONE'); ?> <a href="<?php echo $this->escape(Contact::phoneLink($this->note->phone)); ?>"><?php echo $this->escape($this->note->phone); ?></a></p>
<?php elseif ($this->note->isPhoneSecret) : ?>
	<p class="corkwall-contact"><?php echo Text::_('COM_CORKWALL_PHONE_LOGIN'); ?></p>
<?php endif; ?>
