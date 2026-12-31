<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Contact;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Purpose;

\defined('_JEXEC') or die;

/** The notes of one user, for a profile page. */
class ProfileModel extends BaseDatabaseModel
{
    /** Only from boards that the current user may see. Notes that hide their author are only in the profile for the author. */
    public function getNotes(int $authorId, int $limit): array
    {
        $db    = $this->getDatabase();
        $user  = $this->getCurrentUser();
        $now   = Factory::getDate()->toSql();
        $query = $db->getQuery(true)
            ->select($db->quoteName('a') . '.*')
            ->select($db->quoteName('b.title', 'board'))
            ->select($db->quoteName(['b.regions', 'b.region_label', 'b.events', 'b.params']))
            ->from($db->quoteName('#__corkwall_notes', 'a'))
            ->join('INNER', $db->quoteName('#__corkwall_boards', 'b'), $db->quoteName('b.id') . ' = ' . $db->quoteName('a.board_id'))
            ->where($db->quoteName('a.created_by') . ' = :author')
            ->where($db->quoteName('b.state') . ' = 1')
            ->whereIn($db->quoteName('b.access'), $user->getAuthorisedViewLevels())
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' > :now)')
            ->order($db->quoteName('a.created') . ' DESC, ' . $db->quoteName('a.id') . ' DESC')
            ->bind(':author', $authorId, ParameterType::INTEGER)
            ->bind(':now', $now);

        if ($authorId === (int) $user->id) {
            $query->where($db->quoteName('a.state') . ' IN (0, 1)');
        } else {
            $query->where($db->quoteName('a.state') . ' = 1')->where($db->quoteName('b.show_author') . ' = 1')
                ->whereIn($db->quoteName('a.contact'), [Contact::NAME, Contact::PHONE], ParameterType::STRING);
        }

        $notes = $db->setQuery($query, 0, max(1, $limit))->loadObjectList();
        array_map(Purpose::apply(...), $notes);

        return $notes;
    }
}
