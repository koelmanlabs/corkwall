<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\FormModel;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Table\NoteTable;
use KoelmanLabs\Component\Corkwall\Site\Helper\Permissions;

\defined('_JEXEC') or die;

class BoardModel extends FormModel
{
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

    /** Notes that are not expired. Moderators also see the ones that wait for approval, and authors their own. */
    public function getNotes(object $board): array
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $query = $this->currentNotes((int) $board->id)
            ->select('a.*')
            ->select($db->quoteName('u.name', 'user_name'))
            ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.created_by'))
            ->order($db->quoteName('a.created') . ' ASC, ' . $db->quoteName('a.id') . ' ASC');

        if (!Permissions::moderate($user, $board)) {
            $userId = (int) $user->id;

            if ($userId) {
                $query->where('(' . $db->quoteName('a.state') . ' = 1 OR ' . $db->quoteName('a.created_by') . ' = :user)')
                    ->bind(':user', $userId, ParameterType::INTEGER);
            } else {
                $query->where($db->quoteName('a.state') . ' = 1');
            }
        }

        $notes = $db->setQuery($query)->loadObjectList();

        foreach ($notes as $note) {
            $note->author    = $board->show_author ? ($note->user_name ?: $note->author_name) : '';
            $note->canMove   = Permissions::move($user, $board, $note);
            $note->canDelete = Permissions::delete($user, $board, $note);
        }

        return $notes;
    }

    public function isFull(object $board): bool
    {
        $query = $this->currentNotes((int) $board->id)->select('COUNT(*)');

        return (int) $this->getDatabase()->setQuery($query)->loadResult() >= (int) $board->max_notes;
    }

    /** Stores a note with checked form data. Returns true if it is visible at once. */
    public function addNote(object $board, array $data): bool
    {
        $user    = $this->getCurrentUser();
        $visible = !$board->approval || Permissions::moderate($user, $board);
        $table   = $this->getMVCFactory()->createTable('Note', 'Administrator');

        $table->save([
            'board_id'     => (int) $board->id,
            'text'         => $data['text'],
            'color'        => $data['color'],
            'author_name'  => $user->id ? '' : $data['author_name'],
            'created_by'   => (int) $user->id,
            'pos_x'        => random_int(20, NoteTable::MAX_POSITION - 20),
            'pos_y'        => random_int(20, NoteTable::MAX_POSITION - 20),
            'publish_down' => $board->lifetime ? Factory::getDate('+' . (int) $board->lifetime . ' days')->toSql() : null,
            'state'        => $visible ? 1 : 0,
        ]);

        return $visible;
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
