<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Columns, with the same numbers in a table that anyone can open.
 *
 * @var array $displayData  rows: [name, number][], axis: the names below the columns, from left to right
 */
$rows    = $displayData['rows'];
$highest = max(0, ...array_column($rows, 1));
$escape  = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
?>
<div class="cw-plot" aria-hidden="true">
	<span class="cw-highest"><?php echo $highest; ?></span>
	<div class="cw-bars">
		<?php foreach ($rows as $i => [$name, $number]) : ?>
			<span<?php echo $i < count($rows) / 2 ? '' : ' class="cw-late"'; ?> data-tip="<?php echo $escape($number . ' · ' . $name); ?>"><i style="height: <?php echo round($number / max(1, $highest) * 100, 1); ?>%"></i></span>
		<?php endforeach; ?>
	</div>
	<div class="cw-axis"><span><?php echo implode('</span><span>', array_map($escape, $displayData['axis'])); ?></span></div>
</div>
<details class="cw-table">
	<summary><?php echo Text::_('COM_CORKWALL_STATISTICS_TABLE'); ?></summary>
	<table class="table table-sm">
		<tbody>
			<?php foreach ($rows as [$name, $number]) : ?>
				<tr><th scope="row"><?php echo $escape($name); ?></th><td class="cw-number"><?php echo (int) $number; ?></td></tr>
			<?php endforeach; ?>
		</tbody>
	</table>
</details>
