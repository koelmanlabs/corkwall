<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */


\defined('_JEXEC') or die;

/**
 * A mail. Mail programs do not know style sheets well, so the styles are on the elements, in tables.
 *
 * @var array $displayData
 *  - subject, intro, outro, button: texts
 *  - link: address for the button, or empty
 *  - message: what a member wrote, or empty
 *  - boards: list of boards, each with title, url, notes (list of [text, url]) and more ([text, url] or null)
 *  - stopText and stop: how to get no more mail, a list of [title of the board, url]
 *  - brand: name, showName, main, onMain, font, card, button, and contact (text, phone, email, url)
 *  - logo: url, width and height, or null
 *  - language, direction, root (address of the site)
 */
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
$lines  = static fn (string $text): string => str_replace("\n", '<br>', $escape($text));
$short  = static fn (string $url): string => rtrim(preg_replace('#\Ahttps?://(www\.)?#i', '', $url), '/');
$link   = static fn (string $url, string $text): string => '<a href="' . $escape($url) . '" style="color:inherit;text-decoration:underline;">' . $escape($text) . '</a>';

['brand' => $brand, 'logo' => $logo, 'boards' => $boards, 'stop' => $stop] = $displayData;

$start    = $displayData['direction'] === 'rtl' ? 'right' : 'left';
$font     = 'font-family:' . $escape($brand['font']) . ';';
$text     = $font . 'font-size:16px;line-height:1.5;color:#222222;';
$small    = $font . 'font-size:13px;line-height:1.5;color:#595959;';
$showName = !$logo || $brand['showName'];
$contact  = $brand['contact'] + ['text' => '', 'phone' => '', 'email' => '', 'url' => ''];
$ways     = array_filter([
	$contact['phone'] === '' ? '' : $link('tel:' . preg_replace('/[^0-9+]/', '', str_replace('(0)', '', $contact['phone'])), $contact['phone']),
	$contact['email'] === '' ? '' : $link('mailto:' . $contact['email'], $contact['email']),
	$link($contact['url'] ?: $displayData['root'], $short($contact['url'] ?: $displayData['root'])),
]);
?>
<!DOCTYPE html>
<html lang="<?php echo $escape($displayData['language']); ?>" dir="<?php echo $displayData['direction']; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo $escape($displayData['subject']); ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f1f2f4;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f2f4;">
<tr><td align="center" style="padding:24px 12px;">
<!--[if mso]><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;border-collapse:separate;background-color:#ffffff;border-top:6px solid <?php echo $brand['main']; ?>;border-radius:<?php echo $brand['card']; ?>;">
<tr><td align="<?php echo $start; ?>" style="padding:24px 28px 0;">
<?php if ($logo) : ?>
<img src="<?php echo $escape($logo['url']); ?>" width="<?php echo $logo['width']; ?>" height="<?php echo $logo['height']; ?>" alt="<?php echo $showName ? '' : $escape($brand['name']); ?>" style="display:block;border:0;">
<?php endif; ?>
<?php if ($showName) : ?>
<div style="<?php echo $font; ?>font-size:18px;line-height:1.4;font-weight:bold;color:#222222;<?php echo $logo ? 'padding-top:10px;' : ''; ?>"><?php echo $escape($brand['name']); ?></div>
<?php endif; ?>
</td></tr>
<tr><td align="<?php echo $start; ?>" style="padding:20px 28px 28px;<?php echo $text; ?>overflow-wrap:anywhere;">
<?php if ($displayData['intro'] !== '') : ?>
<div><?php echo $lines($displayData['intro']); ?></div>
<?php endif; ?>
<?php if ($displayData['message'] !== '') : ?>
<div style="margin:18px 0 0;padding:12px 18px;background-color:#f6f7f8;border-<?php echo $start; ?>:4px solid <?php echo $brand['main']; ?>;"><?php echo $lines($displayData['message']); ?></div>
<?php endif; ?>
<?php foreach ($boards as $board) : ?>
<h2 style="margin:24px 0 4px;<?php echo $font; ?>font-size:18px;line-height:1.4;font-weight:bold;color:#222222;"><?php echo $escape($board['title']); ?></h2>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
<?php foreach ($board['notes'] as [$title, $url]) : ?>
<tr><td align="<?php echo $start; ?>" style="padding:10px 0;border-bottom:1px solid #dddddd;<?php echo $text; ?>"><?php echo $link($url, $title); ?></td></tr>
<?php endforeach; ?>
</table>
<?php if ($board['more']) : ?>
<div style="padding-top:10px;"><?php echo $escape($board['more'][0]); ?> <?php echo $link($board['more'][1], $board['title']); ?></div>
<?php endif; ?>
<?php endforeach; ?>
<?php if ($displayData['outro'] !== '') : ?>
<div style="padding-top:16px;"><?php echo $lines($displayData['outro']); ?></div>
<?php endif; ?>
<?php if ($displayData['link'] !== '') : ?>
<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:22px;border-collapse:separate;"><tr>
<td bgcolor="<?php echo $brand['main']; ?>" style="background-color:<?php echo $brand['main']; ?>;border-radius:<?php echo $brand['button']; ?>;"><a href="<?php echo $escape($displayData['link']); ?>" style="display:inline-block;padding:12px 22px;<?php echo $font; ?>font-size:16px;line-height:1.3;font-weight:bold;color:<?php echo $brand['onMain']; ?>;text-decoration:none;"><?php echo $escape($displayData['button']); ?></a></td>
</tr></table>
<?php endif; ?>
</td></tr>
</table>
<!--[if mso]></td></tr></table><table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:600px;">
<tr><td align="<?php echo $start; ?>" style="padding:18px 28px;<?php echo $small; ?>overflow-wrap:anywhere;">
<?php if ($stop) : ?>
<div style="padding-bottom:14px;"><?php echo $escape($displayData['stopText']); ?> <?php echo implode(', ', array_map(static fn (array $item): string => $link($item[1], $item[0]), $stop)); ?></div>
<?php endif; ?>
<div><strong><?php echo $escape($brand['name']); ?></strong></div>
<?php if ($contact['text'] !== '') : ?>
<div><?php echo $lines(str_replace(["\r\n", "\r"], "\n", $contact['text'])); ?></div>
<?php endif; ?>
<div><?php echo implode(' &middot; ', $ways); ?></div>
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr>
</table>
</body>
</html>
