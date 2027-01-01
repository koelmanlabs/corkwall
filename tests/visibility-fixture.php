<?php

/** Publishes a module and two sample boards on a disposable site for the HTTP visibility test. */

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

if (PHP_SAPI !== 'cli' || $argc !== 3) {
    fwrite(STDERR, "Usage: php tests/visibility-fixture.php /path/to/joomla http://127.0.0.1:port\n");
    exit(1);
}

$site = realpath($argv[1]);
define('_JEXEC', 1);
define('JPATH_BASE', $site . '/administrator');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

$db = Factory::getContainer()->get(DatabaseInterface::class);
$now = Factory::getDate()->toSql();
$boards = [];

foreach ([
    'public' => [1, 'Buurthuis De Linde', 'Koffie op zaterdag', 'Een open ochtend in het buurthuis.'],
    'members' => [2, 'Prikbord voor leden', 'Rooster van de vrijwilligers', 'De planning voor leden van het buurthuis.'],
] as $key => [$access, $title, $noteTitle, $text]) {
    $board = (object) [
        'title' => $title,
        'layout' => 'cork',
        'access' => $access,
        'params' => '{"purpose":"all","feed":1,"titles":1}',
        'created' => $now,
    ];
    $db->insertObject('#__corkwall_boards', $board, 'id');
    $note = (object) [
        'board_id' => $board->id,
        'title' => $noteTitle,
        'text' => $text,
        'created' => $now,
        'posted' => $now,
    ];
    $db->insertObject('#__corkwall_notes', $note, 'id');
    $boards[$key] = ['id' => (int) $board->id, 'title' => $title, 'note' => $noteTitle, 'noteId' => (int) $note->id];
}

$query = $db->getQuery(true)
    ->select($db->quoteName('id'))
    ->from($db->quoteName('#__modules'))
    ->where($db->quoteName('module') . ' = ' . $db->quote('mod_corkwall'));
$module = (int) $db->setQuery($query)->loadResult();

if (!$module) {
    throw new RuntimeException('CorkWall module is missing.');
}

$data = (object) [
    'id' => $module,
    'title' => 'Van het prikbord',
    'position' => 'sidebar-right',
    'showtitle' => 1,
    'published' => 1,
    'params' => '{"show":"notes","board":0,"count":5}',
];
$db->updateObject('#__modules', $data, 'id');
$query = $db->getQuery(true)
    ->delete($db->quoteName('#__modules_menu'))
    ->where($db->quoteName('moduleid') . ' = ' . $module);
$db->setQuery($query)->execute();
$assignment = (object) ['moduleid' => $module, 'menuid' => 0];
$db->insertObject('#__modules_menu', $assignment);

$query = $db->getQuery(true)
    ->update($db->quoteName('#__extensions'))
    ->set($db->quoteName('enabled') . ' = 1')
    ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
    ->where($db->quoteName('folder') . ' = ' . $db->quote('finder'))
    ->where($db->quoteName('element') . ' = ' . $db->quote('corkwall'));
$db->setQuery($query)->execute();

// Keep route URLs predictable with the PHP development server used in CI.
$configFile = $site . '/configuration.php';
$config = preg_replace_callback(
    '/^(\s*public \$(sef|live_site) = ).*;$/m',
    static fn (array $match): string => $match[1] . ($match[2] === 'sef' ? 'false' : var_export($argv[2], true)) . ';',
    file_get_contents($configFile)
);
file_put_contents($configFile, $config);

echo json_encode($boards, JSON_THROW_ON_ERROR);
