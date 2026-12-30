<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelman Labs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Table;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;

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

    public function check()
    {
        // A browser counts a new line as one character.
        $this->text = trim(str_replace("\r\n", "\n", (string) $this->text));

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
