<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

/**
 * Bars with a name and a number.
 *
 * @var array $displayData  rows: [name, number][]
 */
$highest = max(1, 0, ...array_column($displayData['rows'], 1));
?>
<dl class="cw-levels">
	<?php foreach ($displayData['rows'] as [$name, $number]) : ?>
		<div>
			<dt><?php echo htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8'); ?></dt>
			<dd><?php echo (int) $number; ?></dd>
			<span aria-hidden="true"><i style="width: <?php echo round($number / $highest * 100, 1); ?>%"></i></span>
		</div>
	<?php endforeach; ?>
</dl>
