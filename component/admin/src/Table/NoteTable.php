<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Photos;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Reports;

\defined('_JEXEC') or die;

class NoteTable extends Table
{
    /** Largest value of a position: the right or lower edge of the wall. */
    public const MAX_POSITION = 1000;

    public const MAX_LENGTH = 500;

    protected $_supportNullValue = true;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__corkwall_notes', 'id', $db, $dispatcher);

        $this->setColumnAlias('published', 'state');
    }

    /** Puts a note that waited on the board. Its lifetime starts now. */
    public function approve(BoardTable $board): void
    {
        $this->state        = 1;
        $this->publish_down = $board->getExpiry() ?? $this->publish_down;
        $this->store(true);
    }

    /** The photo of a note goes with it. */
    public function delete($pk = null)
    {
        $id = (int) ($pk ?? $this->id);

        // The caller may have loaded another note, or none.
        if ((int) $this->id !== $id && !$this->load($id)) {
            return false;
        }

        $photo = $this->photo;

        if (!parent::delete($id)) {
            return false;
        }

        Photos::delete($photo);
        (new Reports($this->getDatabase()))->deleteForNote($id);

        return true;
    }

    public function check()
    {
        // A changed form can send lists.
        foreach (['text', 'topic', 'author_name'] as $field) {
            $this->$field = \is_array($this->$field) ? '' : $this->$field;
        }

        // The text is stored as the author typed it, also with < and >. So every page has to escape it.
        // A browser counts a new line as one character.
        $text       = str_replace("\r\n", "\n", mb_scrub((string) $this->text, 'UTF-8'));
        $this->text = trim(preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/', '', $text));

        if ($this->text === '') {
            throw new \UnexpectedValueException(Text::_('COM_CORKWALL_ERROR_TEXT'));
        }

        if (mb_strlen($this->text) > self::MAX_LENGTH) {
            throw new \UnexpectedValueException(Text::sprintf('COM_CORKWALL_ERROR_TEXT_LENGTH', self::MAX_LENGTH));
        }

        $this->topic        = trim((string) $this->topic);
        $this->pos_x        = max(0, min(self::MAX_POSITION, (int) $this->pos_x));
        $this->pos_y        = max(0, min(self::MAX_POSITION, (int) $this->pos_y));
        $this->created_by   = (int) $this->created_by;
        $this->author_name  = trim((string) $this->author_name);
        $this->publish_down = $this->publish_down ?: null;
        $this->created      = $this->created ?: Factory::getDate()->toSql();

        return parent::check();
    }
}
