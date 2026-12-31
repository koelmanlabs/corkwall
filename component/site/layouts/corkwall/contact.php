<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

/** @var array $displayData With name, text, phone, email and url. Each of them can be empty. */

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
['name' => $name, 'text' => $text, 'phone' => $phone, 'email' => $email, 'url' => $url] = $displayData;
?>
<section class="corkwall-organisation" aria-labelledby="corkwall-organisation">
	<h2 id="corkwall-organisation"><?php echo $escape($name !== '' ? $name : Text::_('COM_CORKWALL_BRAND_CONTACT')); ?></h2>
	<?php if ($text !== '') : ?>
		<p><?php echo nl2br($escape($text)); ?></p>
	<?php endif; ?>
	<?php if ($phone . $email . $url !== '') : ?>
		<ul>
			<?php if ($phone !== '') : ?>
				<li><a href="tel:<?php echo $escape(preg_replace('/[^0-9+]/', '', str_replace('(0)', '', $phone))); ?>"><?php echo $escape($phone); ?></a></li>
			<?php endif; ?>
			<?php if ($email !== '') : ?>
				<li><?php echo HTMLHelper::_('email.cloak', $email); ?></li>
			<?php endif; ?>
			<?php if ($url !== '') : ?>
				<li><a href="<?php echo $escape($url); ?>"><?php echo $escape(rtrim(preg_replace('#\Ahttps?://(www\.)?#i', '', $url), '/')); ?></a></li>
			<?php endif; ?>
		</ul>
	<?php endif; ?>
</section>
