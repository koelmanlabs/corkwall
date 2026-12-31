<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Uri\Uri;

/** @var array $displayData With name, logo and alt. Each of them can be empty. */

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$logo   = $displayData['logo'];
?>
<div class="corkwall-brand">
	<?php if ($logo !== '') : ?>
		<img src="<?php echo $escape(preg_match('#\A(https?:)?/#i', $logo) ? $logo : Uri::root(true) . '/' . $logo); ?>" alt="<?php echo $escape($displayData['alt']); ?>">
	<?php endif; ?>
	<?php if ($displayData['name'] !== '') : ?>
		<strong><?php echo $escape($displayData['name']); ?></strong>
	<?php endif; ?>
</div>
