<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Field;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Jem;

\defined('_JEXEC') or die;

/** The published categories of JEM, in the order of JEM. */
class JemcategoriesField extends ListField
{
    protected $type = 'Jemcategories';

    protected function getOptions()
    {
        $options = [];

        if (Jem::isInstalled()) {
            $db    = $this->getDatabase();
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'catname', 'level']))
                ->from($db->quoteName('#__jem_categories'))
                ->where($db->quoteName('published') . ' = 1')
                // Not the root.
                ->where($db->quoteName('parent_id') . ' > 0')
                ->order($db->quoteName('lft'));

            foreach ($db->setQuery($query)->loadObjectList() as $category) {
                $options[] = HTMLHelper::_('select.option', (string) $category->id, str_repeat('- ', max(0, (int) $category->level - 1)) . $category->catname);
            }
        }

        return array_merge(parent::getOptions(), $options);
    }
}
