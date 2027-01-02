<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\AdminModel;
use KoelmanLabs\Component\Corkwall\Administrator\Field\MarkerField;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Extras;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\PrivateInfo;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;

\defined('_JEXEC') or die;

class NoteModel extends AdminModel
{
    public $typeAlias = 'com_corkwall.note';

    protected $text_prefix = 'COM_CORKWALL';

    /** Only a user who may approve notes on the board decides about these. */
    private const MODERATOR_FIELDS = ['state', 'featured', 'publish_down', 'created_by', 'author_name', 'contact', 'relay', 'phone'];

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_corkwall.note', 'note', ['control' => 'jform', 'load_data' => $loadData]);

        if (!$form) {
            return false;
        }

        if ($loadData && !$this->getItem()->photo) {
            $form->removeField('remove_photo');
        }

        $current = $this->getTable();
        $current->load((int) ($data['id'] ?? $form->getValue('id')));
        $boardId = (int) $current->board_id;
        $form->setFieldAttribute('board_id', 'query', $this->getBoardQuery($boardId));

        $target  = (int) ($data['board_id'] ?? $boardId);

        $board   = $this->getTable('Board');
        $hasPin  = false;

        // For a new note the board is not known yet.
        if ($target && $board->open($target)) {
            $hidden = array_merge(
                $board->getRegions() ? [] : ['region'],
                Extras::hasDays($board) ? [] : ['event_date', 'event_time'],
                Extras::hasDetails($board) ? [] : ['moment', 'people'],
                $board->usesPlace() ? [] : ['place'],
                // Messages have no color and no shape.
                $board->isWall() ? [] : ['color', 'shape']
            );
            array_map([$form, 'removeField'], $hidden);

            // A note with another choice keeps the fields, also if the board no longer offers it.
            if (Contact::offered($board) === [Contact::NAME] && \in_array((string) $current->contact, ['', Contact::NAME], true)) {
                array_map([$form, 'removeField'], ['contact', 'relay', 'phone']);
            } else {
                Contact::addRelays($form, $board);
                $form->setFieldAttribute('marker', 'showon', Contact::SHOW_MARKER);
            }

            if (!Extras::hasTitles($board) && (string) $current->title === '') {
                $form->removeField('title');
            }

            $hasPin = MarkerField::prepare($form, $board);
        }

        if (!$hasPin) {
            $form->removeField('marker');
        }

        if ($form->getField('people') && !(int) $form->getValue('people')) {
            $form->setValue('people', null, '');
        }

        // The same rule as in save(), which has the last word.
        if (($boardId && !$this->allowed('core.edit.state', $boardId)) || !$this->allowed('core.edit.state', $target)) {
            foreach (self::MODERATOR_FIELDS as $field) {
                $form->setFieldAttribute($field, 'disabled', 'true');
                $form->setFieldAttribute($field, 'filter', 'unset');
            }
        }

        return $form;
    }

    /** A date that is left out by the form still has to be valid, so fields of moderators go before the check. */
    public function validate($form, $data, $group = null)
    {
        foreach (self::MODERATOR_FIELDS as $field) {
            if ($form->getFieldAttribute($field, 'filter') === 'unset') {
                unset($data[$field]);
            }
        }

        return parent::validate($form, $data, $group);
    }

    protected function loadFormData()
    {
        $data = Factory::getApplication()->getUserState('com_corkwall.edit.note.data', []);

        return $data ?: $this->getItem();
    }

    public function save($data)
    {
        $id      = (int) ($data['id'] ?? 0);
        $waited  = $this->getWaiting([$id]);
        $shown   = $this->getCurrent([$id]);
        $current = $this->getTable();

        if ($id && !$current->load($id)) {
            $this->setError(Text::_('JLIB_APPLICATION_ERROR_RECORD'));

            return false;
        }

        $data = $this->checkPermissions($data, $current);

        if ($data === null) {
            return false;
        }

        if (!empty($data['remove_photo'])) {
            $data['photo'] = '';
        }

        if (!parent::save($data)) {
            return false;
        }

        if (!empty($data['remove_photo'])) {
            Photos::delete($current->photo);
        }

        $this->protectPrivate((int) $this->getState($this->getName() . '.id'), $current);

        // A date that the administrator chose in the form stays.
        $keepDate = \array_key_exists('publish_down', $data) && (string) $current->publish_down !== (string) $data['publish_down'];
        $this->notifyApproved($this->completeApproval($waited, $keepDate));
        $this->tellRemoved($shown);
        $this->tellRelay((int) $this->getState($this->getName() . '.id'), $current);

        return true;
    }

    /** The author wrote the private details for themselves and one contact person. Whoever comes in their place must not see them. */
    private function protectPrivate(int $id, NoteTable $before): void
    {
        $note    = $this->getTable();
        $private = new PrivateInfo($this->getDatabase());

        if (!$before->id || !$note->load($id) || !$private->find([$id])) {
            return;
        }

        $isNewRelay = $note->relay !== '' && [$note->relay, (int) $note->board_id] !== [$before->relay, (int) $before->board_id];

        if ($isNewRelay || (int) $note->created_by !== (int) $before->created_by) {
            $private->deleteForNote($id);
            Factory::getApplication()->enqueueMessage(Text::_('COM_CORKWALL_PRIVATE_DELETED'), 'warning');
        }
    }

    /** A contact person hears about a note that is new to them. approve() already told about a note that waited. */
    private function tellRelay(int $id, NoteTable $before): void
    {
        $note  = $this->getTable();
        $board = $this->getTable('Board');

        if (!$note->load($id) || (int) $note->state !== 1 || !$board->open((int) $note->board_id)) {
            return;
        }

        if (!$before->id || ((int) $before->state === 1 && [$before->relay, (int) $before->board_id] !== [$note->relay, (int) $note->board_id])) {
            (new Notices($this->getDatabase()))->relayed($board, $note);
        }
    }

    /** The data that the current user may store, or null. The form can be changed in the browser. */
    private function checkPermissions(array $data, NoteTable $current): ?array
    {
        $from  = (int) $current->board_id;
        $to    = (int) ($data['board_id'] ?? $from);
        $board = $this->getTable('Board');

        if (!$board->open($to)) {
            $this->setError(Text::_('COM_CORKWALL_ERROR_BOARD_NOT_FOUND'));

            return null;
        }

        if (($current->id && !$this->allowed('core.edit', $from)) || ($to !== $from && !$this->allowed('core.create', $to))) {
            $this->setError(Text::_('COM_CORKWALL_ERROR_BOARD_PERMISSION'));

            return null;
        }

        $data['board_id'] = $to;

        $moderator = $this->allowed('core.edit.state', $to) && (!$current->id || $this->allowed('core.edit.state', $from));

        if (!$moderator) {
            $data = array_diff_key($data, array_flip(self::MODERATOR_FIELDS));
        }

        if (!$current->id) {
            // The same as for a note from the site.
            $visible = $moderator || !$board->approval;
            $data   += ['state' => $visible ? 1 : 0, 'publish_down' => $visible ? $board->getExpiry() : null];
        } elseif (!$moderator && $to !== $from && $board->approval) {
            $data['state'] = min(0, (int) $current->state);
        }

        $place          = $data['place'] ?? $current->place;
        $marker         = $data['marker'] ?? $current->marker;
        $data['marker'] = \is_string($place) && \is_string($marker) && !isset($board->getPlaces()[$place]) ? $board->cleanMarker($marker) : '';

        // The marker comes back when the board has a map again.
        if ($to === $from && !Purpose::has($board, 'map')) {
            unset($data['marker']);
        }

        // Another board has other contact people.
        if (!\is_string($data['relay'] ?? $current->relay) || !isset(Contact::relays($board)[$data['relay'] ?? $current->relay])) {
            $data['relay'] = '';
        }

        return $this->followEvent($data, $current, $board);
    }

    /** A note with a day disappears after it, also when the day changes, unless a moderator chooses another moment. */
    private function followEvent(array $data, NoteTable $current, BoardTable $board): array
    {
        $day = \is_string($data['event_date'] ?? null) ? $data['event_date'] : (string) $current->event_date;

        if (!Extras::hasDays($board) || !NoteTable::isDate($day)) {
            return $data;
        }

        $before = (string) $current->publish_down;
        $now    = (string) ($data['publish_down'] ?? $before);

        if ($now === '' || ($now === $before && ($day !== (string) $current->event_date || (int) $board->id !== (int) $current->board_id))) {
            $data['publish_down'] = NoteTable::endOfDay($day);
        }

        return $data;
    }

    private function allowed(string $action, int $boardId): bool
    {
        return (bool) $this->getCurrentUser()->authorise($action, $boardId ? 'com_corkwall.board.' . $boardId : 'com_corkwall');
    }

    /** The boards that the current user can choose in the form. */
    private function getBoardQuery(int $current): string
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__corkwall_boards'));
        $ids   = array_map('intval', $db->setQuery($query)->loadColumn());
        $ids   = array_filter($ids, fn (int $id) => $id === $current || $this->allowed('core.create', $id));

        return (string) $db->getQuery(true)
            ->select([$db->quoteName('id', 'value'), $db->quoteName('title', 'text')])
            ->from($db->quoteName('#__corkwall_boards'))
            ->where($db->quoteName('id') . ' IN (' . implode(',', $ids ?: [0]) . ')')
            ->where('(' . $db->quoteName('state') . ' <> -2 OR ' . $db->quoteName('id') . ' = ' . $current . ')')
            ->order($db->quoteName('title'));
    }

    public function publish(&$pks, $value = 1)
    {
        if ((int) $value === 1 && $pks) {
            return $this->publishReviewed($pks);
        }

        $shown = $value === -2 ? $this->getCurrent((array) $pks) : [];

        if (!parent::publish($pks, $value)) {
            return false;
        }

        $this->tellRemoved($shown);

        return true;
    }

    private function publishReviewed(&$pks): bool
    {
        $app      = Factory::getApplication();
        $versions = $app->getInput()->post->get('note_version', [], 'array');
        $ids      = array_values(array_unique(array_map('intval', (array) $pks)));
        $skipped  = [];

        $approved = NoteTable::withLockedRows($this->getDatabase(), $ids, function (array $notes) use ($ids, $versions, &$pks, &$skipped) {
            $pks    = [];
            $waited = [];

            foreach ($ids as $id) {
                $note    = $notes[$id] ?? null;
                $version = $versions[$id] ?? null;

                if (!$note || ((int) $note->state === 0 && $version !== NoteTable::getVersion($note))
                    || ($version !== null && !\in_array((int) $note->state, [0, 1], true))) {
                    $skipped[] = $id;
                    continue;
                }

                $pks[] = $id;

                if ((int) $note->state === 0) {
                    $waited[] = $id;
                }
            }

            if ($pks && !parent::publish($pks, 1)) {
                return false;
            }

            return $this->completeApproval(array_intersect($waited, $pks));
        });

        if ($skipped) {
            $app->enqueueMessage(Text::sprintf('COM_CORKWALL_NOTES_REVIEW_AGAIN', implode(', ', $skipped)), 'warning');
        }

        if ($approved === false) {
            $pks = [];

            return false;
        }

        $this->notifyApproved($approved);

        return true;
    }

    /** The authors of the deleted notes hear about it. */
    public function delete(&$pks)
    {
        $removed = [];

        foreach ($this->getCurrent((array) $pks) as $id) {
            $note  = $this->getTable();
            $board = $this->getTable('Board');

            if ($note->load($id) && $board->open((int) $note->board_id)) {
                $removed[] = [$board, $note];
            }
        }

        $result = parent::delete($pks);

        // Some of them can be still there, for example without the permission.
        (new Notices($this->getDatabase()))->removed(array_values(array_filter($removed, fn (array $item): bool => !$this->getTable()->load($item[1]->id))));

        return $result;
    }

    /** The IDs of the notes that are on a board, or wait for it. */
    private function getCurrent(array $ids): array
    {
        $db    = $this->getDatabase();
        $now   = Factory::getDate()->toSql();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('state') . ' >= 0')
            ->where('(' . $db->quoteName('publish_down') . ' IS NULL OR ' . $db->quoteName('publish_down') . ' > :now)')
            ->whereIn($db->quoteName('id'), array_map('intval', $ids) ?: [0])
            ->bind(':now', $now);

        return $db->setQuery($query)->loadColumn();
    }

    /** The authors of notes that are in the trash now hear about it. */
    private function tellRemoved(array $ids): void
    {
        $removed = [];

        foreach ($ids as $id) {
            $note  = $this->getTable();
            $board = $this->getTable('Board');

            if ($note->load($id) && (int) $note->state === -2 && $board->open((int) $note->board_id)) {
                $removed[] = [$board, $note];
            }
        }

        (new Notices($this->getDatabase()))->removed($removed);
    }

    /** The IDs of the notes that wait for approval. */
    private function getWaiting(array $ids): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__corkwall_notes'))
            ->where($db->quoteName('state') . ' = 0')
            ->whereIn($db->quoteName('id'), array_map('intval', $ids) ?: [0]);

        return $db->setQuery($query)->loadColumn();
    }

    /** The lifetime of notes that waited and are published now starts. */
    private function completeApproval(array $ids, bool $keepDate = false): array
    {
        $approved = [];

        foreach ($ids as $id) {
            $note  = $this->getTable();
            $board = $this->getTable('Board');

            if (!$note->load($id) || (int) $note->state !== 1 || !$board->open((int) $note->board_id)) {
                continue;
            }

            if (!$keepDate) {
                $note->approve($board);
            }

            // With a date in the past, the note is not on the board.
            if (!$note->publish_down || $note->publish_down > Factory::getDate()->toSql()) {
                $approved[] = [$board, $note];
            }
        }

        return $approved;
    }

    private function notifyApproved(array $approved): void
    {
        $notices = new Notices($this->getDatabase());

        foreach ($approved as [$board, $note]) {
            $notices->approved($board, $note);
        }
    }

    protected function prepareTable($table)
    {
        if (!$table->id && !$table->created_by) {
            $table->created_by = (int) $this->getCurrentUser()->id;
        }
    }

    protected function canDelete($record)
    {
        return $this->getCurrentUser()->authorise('core.delete', 'com_corkwall.board.' . (int) $record->board_id);
    }

    protected function canEditState($record)
    {
        return $this->getCurrentUser()->authorise('core.edit.state', 'com_corkwall.board.' . (int) $record->board_id);
    }
}
