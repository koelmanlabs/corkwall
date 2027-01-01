<?php

/** Seeds or checks CorkWall 1.11.0 data in the disposable Joomla site used by check-installation.sh. */

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

if (PHP_SAPI !== 'cli' || $argc !== 3 || !in_array($argv[2], ['seed', 'verify'], true)) {
    fwrite(STDERR, "Usage: php tests/upgrade-fixture.php /path/to/joomla seed|verify\n");
    exit(1);
}

define('_JEXEC', 1);
define('JPATH_BASE', realpath($argv[1]) . '/administrator');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

$db = Factory::getContainer()->get(DatabaseInterface::class);
$componentQuery = $db->getQuery(true)
    ->select($db->quoteName(['extension_id', 'params']))
    ->from($db->quoteName('#__extensions'))
    ->where($db->quoteName('type') . ' = ' . $db->quote('component'))
    ->where($db->quoteName('element') . ' = ' . $db->quote('com_corkwall'));
$component = $db->setQuery($componentQuery)->loadObject();

if (!$component) {
    throw new RuntimeException('CorkWall is not installed.');
}

$title = 'Release check noticeboard';
$text = 'Existing note: coffee on Saturday.';
$params = ['purpose' => 'area', 'follow' => 1];
$options = json_decode($component->params ?: '{}', true, 512, JSON_THROW_ON_ERROR);

if ($argv[2] === 'seed') {
    $now = Factory::getDate()->toSql();
    $board = (object) [
        'title' => $title,
        'params' => json_encode($params, JSON_THROW_ON_ERROR),
        'access' => 2,
        'approval' => 1,
        'created' => $now,
    ];
    $db->insertObject('#__corkwall_boards', $board, 'id');
    $note = (object) [
        'board_id' => $board->id,
        'text' => $text,
        'state' => 0,
        'created' => $now,
    ];
    $db->insertObject('#__corkwall_notes', $note);

    $options['author_name'] = 'name';
    $component->params = json_encode($options, JSON_THROW_ON_ERROR);
    $db->updateObject('#__extensions', $component, 'extension_id');
    exit(0);
}

$query = $db->getQuery(true)
    ->select($db->quoteName(['b.params', 'b.access', 'b.approval', 'n.text', 'n.state']))
    ->from($db->quoteName('#__corkwall_boards', 'b'))
    ->join('INNER', $db->quoteName('#__corkwall_notes', 'n'), $db->quoteName('n.board_id') . ' = ' . $db->quoteName('b.id'))
    ->where($db->quoteName('b.title') . ' = ' . $db->quote($title));
$rows = $db->setQuery($query)->loadObjectList();
$row = $rows[0] ?? null;

if (count($rows) !== 1 || $row->text !== $text || (int) $row->state !== 0
    || (int) $row->access !== 2 || (int) $row->approval !== 1
    || json_decode($row->params, true, 512, JSON_THROW_ON_ERROR) !== $params
    || ($options['author_name'] ?? null) !== 'name') {
    throw new RuntimeException('The upgrade changed the test board, its waiting note or the chosen author display.');
}

echo "Upgrade preserved the board, its waiting note and the chosen author display.\n";
