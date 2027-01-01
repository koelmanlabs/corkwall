<?php

/**
 * Run on a disposable Joomla installation with CorkWall and an existing Super User.
 * Usage: php tests/approval.php /path/to/joomla super-user-name
 */

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Session\SessionInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

if (PHP_SAPI !== 'cli' || $argc !== 3 || !is_file($argv[1] . '/administrator/includes/framework.php')) {
    exit("Usage: php tests/approval.php /path/to/joomla super-user-name\n");
}

// Joomla normally gets these values from the administrator web request.
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/administrator/index.php';
$_SERVER['SCRIPT_NAME'] = '/administrator/index.php';

define('_JEXEC', 1);
define('JPATH_BASE', realpath($argv[1]) . '/administrator');
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';

$container = Factory::getContainer();
$container->alias('session.web', 'session.web.administrator')
    ->alias('session', 'session.web.administrator')
    ->alias(SessionInterface::class, 'session.web.administrator');
$app = $container->get(AdministratorApplication::class);
Factory::$application = $app;
$app->createExtensionNamespaceMap();
$user = $container->get(UserFactoryInterface::class)->loadUserByUsername($argv[2]);
$app->loadIdentity($user);

if (!$user->id || !$user->authorise('core.admin')) {
    throw new RuntimeException('An existing Super User is required.');
}

$db = $container->get(DatabaseInterface::class);
$mvc = $app->bootComponent('com_corkwall')->getMVCFactory();
$model = $mvc->createModel('Note', 'Administrator', ['ignore_request' => true]);
$model->setCurrentUser($user);

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$board = $mvc->createTable('Board', 'Administrator');
$board->title = 'Approval regression test';
$board->state = 1;
$board->approval = 1;
$board->lifetime = 7;
$check($board->check() && $board->store(), 'Could not create the test board.');

$read = static function (int $id) use ($mvc, $check): NoteTable {
    $note = $mvc->createTable('Note', 'Administrator');
    $check($note->load($id), "Could not read note $id.");

    return $note;
};

try {
    $notes = [];

    foreach (['changed', 'current', 'missing version'] as $name) {
        $note = (object) [
            'board_id' => (int) $board->id,
            'text'     => $name,
            'created'  => Factory::getDate()->toSql(),
            'state'    => 0,
        ];
        $db->insertObject('#__corkwall_notes', $note, 'id');
        $notes[$name] = $read((int) $note->id);
    }

    $changed = $notes['changed'];
    $current = $notes['current'];
    $missing = $notes['missing version'];
    $oldVersion = NoteTable::getVersion($changed);
    $changed->text = 'Changed after the list was opened';
    $check($changed->store(), 'Could not edit the waiting note.');

    $app->getInput()->post->set('note_version', [
        $changed->id => $oldVersion,
        $current->id => NoteTable::getVersion($current),
    ]);

    $selection = [(int) $changed->id, (int) $current->id, (int) $missing->id];
    $check($model->publish($selection), 'Bulk publication failed.');
    $check($selection === [(int) $current->id], 'Only the reviewed note belongs in the publication count.');
    $check((int) $read((int) $changed->id)->state === 0, 'The changed note was published.');
    $check((int) $read((int) $missing->id)->state === 0, 'The note without a version was published.');

    $published = $read((int) $current->id);
    $check((int) $published->state === 1 && $published->posted && $published->publish_down, 'Approval did not set the publication dates.');

    $app->getInput()->post->set('note_version', [$changed->id => NoteTable::getVersion($read((int) $changed->id))]);
    $selection = [(int) $changed->id];
    $check($model->publish($selection) && (int) $read((int) $changed->id)->state === 1, 'The changed note could not be published after review.');

    fwrite(STDOUT, "Approval regression passed.\n");
} finally {
    $check($board->delete(), 'Could not remove the test board.');
}
