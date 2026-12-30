<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Notices;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;
use KoelmanLabs\Component\Corkwall\Site\Helper\Placement;
use KoelmanLabs\Component\Corkwall\Site\Helper\Profiles;

\defined('_JEXEC') or die;

class BoardModel extends FormModel
{
    private const REPEAT_SECONDS = 60;

    /** A board that the current user may see, or an exception. */
    public function getBoard(int $id): object
    {
        $table = $this->getMVCFactory()->createTable('Board', 'Administrator');

        if ($id < 1 || !$table->load($id) || (int) $table->state !== 1) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_BOARD_NOT_FOUND'), 404);
        }

        if (!Permissions::view($this->getCurrentUser(), $table)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $table;
    }

    public function getNote(int $id): NoteTable
    {
        $table = $this->getMVCFactory()->createTable('Note', 'Administrator');

        if ($id < 1 || !$table->load($id)) {
            throw new \RuntimeException(Text::_('COM_CORKWALL_ERROR_NOTE_NOT_FOUND'), 404);
        }

        return $table;
    }

    /** One page of notes, the newest first. */
    public function getNotes(object $board, int $start = 0, string $search = '', string $topic = ''): array
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $name  = ComponentHelper::getParams('com_corkwall')->get('author_name') === 'username' ? 'u.username' : 'u.name';
        $query = $this->visibleNotes($board, $search, $topic)
            ->select('a.*')
            ->select($db->quoteName($name, 'user_name'))
            ->select('CASE WHEN ' . $db->quoteName('u.block') . ' = 0 THEN 1 ELSE 0 END AS ' . $db->quoteName('user_active'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.created_by'))
            ->order($db->quoteName('a.created') . ' DESC, ' . $db->quoteName('a.id') . ' DESC');

        $notes = $db->setQuery($query, $start, (int) $board->per_page)->loadObjectList();

        $profiles = new Profiles($board->show_author ? array_column($notes, 'created_by') : []);

        $ids         = array_column($notes, 'id');
        $reports     = new Reports($this->getDatabase());
        $open        = Permissions::moderate($user, $board) ? $reports->getOpen($ids) : [];
        $reported    = (int) $board->reports === 1 ? $reports->getReported($ids, (int) $user->id) : [];

        foreach ($notes as $note) {
            $note->reports    = $open[(int) $note->id] ?? [];
            $note->isReported = \in_array((int) $note->id, $reported, true);
            $note->canReport  = !$note->isReported && Permissions::report($user, $board, $note);
            $note->author    = $board->show_author ? ($note->user_name ?: $note->author_name) : '';
            $note->avatar    = '';
            $note->profile   = '';
            $profiles->complete($note);
            $note->canMove   = Permissions::move($user, $board, $note);
            $note->canRenew  = Permissions::renew($user, $board, $note);
            $note->canDelete = Permissions::delete($user, $board, $note);
        }

        return $notes;
    }

    /** Notes on this board with reports that wait for a moderator, the oldest first. */
    public function getReportedNotes(object $board): array
    {
        if (!Permissions::moderate($this->getCurrentUser(), $board)) {
            return [];
        }

        $db   = $this->getDatabase();
        $open = $db->getQuery(true)
            ->select($db->quoteName('note_id'))
            ->from($db->quoteName('#__corkwall_reports'))
            ->where($db->quoteName('handled') . ' = 0');
        $query = $this->currentNotes((int) $board->id)
            ->select($db->quoteName(['a.id', 'a.board_id', 'a.text']))
            ->where($db->quoteName('a.id') . ' IN (' . $open . ')')
            ->order($db->quoteName('a.id'));

        return $db->setQuery($query, 0, 20)->loadObjectList();
    }

    public function countNotes(object $board, string $search = '', string $topic = ''): int
    {
        return (int) $this->getDatabase()->setQuery($this->visibleNotes($board, $search, $topic)->select('COUNT(*)'))->loadResult();
    }

    /** If the current user can see this note on the board. */
    public function isVisible(object $board, object $note): bool
    {
        $id    = (int) $note->id;
        $query = $this->visibleNotes($board, '', '')->select('COUNT(*)')
            ->where($this->getDatabase()->quoteName('a.id') . ' = :note')
            ->bind(':note', $id, ParameterType::INTEGER);

        return (bool) $this->getDatabase()->setQuery($query)->loadResult();
    }

    /** Where the page with this note starts. */
    public function findStart(object $board, object $note): int
    {
        $db      = $this->getDatabase();
        $id      = (int) $note->id;
        $created = (string) $note->created;
        $query   = $this->visibleNotes($board, '', '')->select('COUNT(*)')
            ->where('(' . $db->quoteName('a.created') . ' > :after OR (' . $db->quoteName('a.created') . ' = :same AND ' . $db->quoteName('a.id') . ' > :note))')
            ->bind(':after', $created)
            ->bind(':same', $created)
            ->bind(':note', $id, ParameterType::INTEGER);
        $newer = (int) $db->setQuery($query)->loadResult();

        return $newer - $newer % (int) $board->per_page;
    }

    /** Why the current user cannot add another note now, as a language key, or nothing. */
    public function getFullMessage(object $board): string
    {
        $db    = $this->getDatabase();
        $query = $this->currentNotes((int) $board->id)->select('COUNT(*)');

        if ((int) $db->setQuery($query)->loadResult() >= (int) $board->max_notes) {
            return 'COM_CORKWALL_ERROR_BOARD_FULL';
        }

        $user   = $this->getCurrentUser();
        $userId = (int) $user->id;

        // Guests share one user ID, so they cannot be told apart.
        if (!(int) $board->max_per_user || !$userId || Permissions::moderate($user, $board)) {
            return '';
        }

        $query->where($db->quoteName('a.created_by') . ' = :user')->bind(':user', $userId, ParameterType::INTEGER);

        return (int) $db->setQuery($query)->loadResult() >= (int) $board->max_per_user ? 'COM_CORKWALL_ERROR_MEMBER_FULL' : '';
    }

    /** Stores a note with checked form data. Returns true if it is visible at once. */
    public function addNote(object $board, array $data, ?array $upload = null): bool
    {
        $user    = $this->getCurrentUser();
        $visible = !$board->approval || Permissions::moderate($user, $board);
        $table   = $this->getMVCFactory()->createTable('Note', 'Administrator');
        $db      = $this->getDatabase();
        $photo   = Permissions::addPhoto($user, $board) ? Photos::add($upload) : '';
        $values  = [
            'topic'        => $data['topic'] ?? '',
            'board_id'     => (int) $board->id,
            'text'         => $data['text'],
            'color'        => $data['color'] ?? 'yellow',
            'author_name'  => $user->id ? '' : $data['author_name'],
            'created_by'   => (int) $user->id,
            // The lifetime of a note that waits starts with the approval.
            'publish_down' => $visible ? $board->getExpiry() : null,
            'state'        => $visible ? 1 : 0,
            'photo'        => $photo,
        ];

        try {
            $db->transactionStart();

            try {
                $this->lockBoard((int) $board->id);
                $table->bind($values);
                $table->check();

                // Somebody who clicks twice, or sends the page again, wants one note.
                if ($this->isRepeated($table)) {
                    $db->transactionRollback();
                    Photos::delete($photo);

                    return $visible;
                }

                // Other requests can have filled the board since the first check.
                $full = $this->getFullMessage($board);

                if ($full) {
                    throw new \UnexpectedValueException(Text::_($full));
                }

                [$table->pos_x, $table->pos_y] = Placement::find($this->newestPlaces($board), (int) $board->per_page);
                $table->store();
                $db->transactionCommit();
            } catch (\Throwable $e) {
                $db->transactionRollback();

                throw $e;
            }
        } catch (\Throwable $e) {
            Photos::delete($photo);

            throw $e;
        }

        if (!$visible) {
            (new Notices($this->getDatabase()))->waiting($board, $table);
        }

        return $visible;
    }

    /** Notes for one board are added one by one, until the end of the transaction. */
    private function lockBoard(int $id): void
    {
        $db = $this->getDatabase();
        $db->setQuery('SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__corkwall_boards') . ' WHERE ' . $db->quoteName('id') . ' = ' . $id . ' FOR UPDATE')->execute();
    }

    /** If the same author put the same note on the board a moment ago. */
    private function isRepeated(NoteTable $new): bool
    {
        $db    = $this->getDatabase();
        $since = Factory::getDate('-' . self::REPEAT_SECONDS . ' seconds')->toSql();
        $query = $this->currentNotes((int) $new->board_id)
            ->select($db->quoteName(['a.text', 'a.topic', 'a.color', 'a.author_name', 'a.photo']))
            ->where($db->quoteName('a.created_by') . ' = :author')
            ->where($db->quoteName('a.created') . ' >= :since')
            ->bind(':author', $new->created_by, ParameterType::INTEGER)
            ->bind(':since', $since);

        foreach ($db->setQuery($query)->loadObjectList() as $note) {
            if (
                [$note->text, $note->topic, $note->color, $note->author_name] === [$new->text, $new->topic, $new->color, $new->author_name]
                && Photos::isSame($note->photo, (string) $new->photo)
            ) {
                return true;
            }
        }

        return false;
    }

    /** The form for a new note on a board. */
    public function getNoteForm(object $board, bool $loadData = true)
    {
        $form   = $this->getForm([], $loadData);
        $topics = $board->getTopics();

        if ($board->layout !== 'cork') {
            $form->removeField('color');
        }

        if (!Permissions::addPhoto($this->getCurrentUser(), $board)) {
            $form->removeField('photo');
        }

        if (!$topics) {
            $form->removeField('topic');
        }

        foreach ($topics as $topic) {
            $form->getField('topic')->addOption($topic, ['value' => $topic]);
        }

        return $form;
    }

    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm('com_corkwall.sitenote', 'note', ['control' => 'jform', 'load_data' => $loadData]);

        if ($this->getCurrentUser()->id) {
            $form->removeField('author_name');
            $form->removeField('captcha');

            return $form;
        }

        $captcha = (string) ComponentHelper::getParams('com_corkwall')->get('captcha', '');

        if ($captcha === '') {
            $captcha = (string) Factory::getApplication()->get('captcha', '');
        }

        if ($captcha === '' || $captcha === '0') {
            $form->removeField('captcha');
        } else {
            $form->setFieldAttribute('captcha', 'plugin', $captcha);
        }

        return $form;
    }

    protected function loadFormData()
    {
        return Factory::getApplication()->getUserState('com_corkwall.note.data', []);
    }

    /** The notes that share a page with the next note. */
    private function newestPlaces(object $board): array
    {
        $db    = $this->getDatabase();
        $query = $this->currentNotes((int) $board->id)
            ->select($db->quoteName(['a.pos_x', 'a.pos_y']))
            ->order($db->quoteName('a.created') . ' DESC, ' . $db->quoteName('a.id') . ' DESC');

        return $db->setQuery($query, 0, (int) $board->per_page - 1)->loadObjectList();
    }

    /** Moderators also see the notes that wait for approval, and authors their own. */
    private function visibleNotes(object $board, string $search, string $topic): DatabaseQuery
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $query = $this->currentNotes((int) $board->id);

        if (!Permissions::moderate($user, $board)) {
            $userId = (int) $user->id;

            if ($userId) {
                $query->where('(' . $db->quoteName('a.state') . ' = 1 OR ' . $db->quoteName('a.created_by') . ' = :user)')
                    ->bind(':user', $userId, ParameterType::INTEGER);
            } else {
                $query->where($db->quoteName('a.state') . ' = 1');
            }
        }

        if ($search !== '') {
            $like = '%' . addcslashes(mb_strtolower($search), '\\%_') . '%';
            $query->where('LOWER(' . $db->quoteName('a.text') . ') LIKE :search')->bind(':search', $like);
        }

        if ($topic !== '') {
            $query->where($db->quoteName('a.topic') . ' = :topic')->bind(':topic', $topic);
        }

        return $query;
    }

    private function currentNotes(int $boardId): DatabaseQuery
    {
        $db  = $this->getDatabase();
        $now = Factory::getDate()->toSql();

        return $db->getQuery(true)
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->where($db->quoteName('a.board_id') . ' = :board')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > :now)')
            ->bind(':board', $boardId, ParameterType::INTEGER)
            ->bind(':now', $now);
    }
}
