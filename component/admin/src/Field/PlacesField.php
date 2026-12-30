<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Field;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Pins on the picture that another field, named by map="", chooses. The value is JSON, see BoardTable::getPlaces(). */
class PlacesField extends FormField
{
    protected $type = 'Places';

    protected function getInput()
    {
        $assets = Factory::getApplication()->getDocument()->getWebAssetManager();
        $assets->getRegistry()->addExtensionRegistryFile('com_corkwall');
        $assets->useStyle('com_corkwall.board')->useScript('com_corkwall.places');

        $texts = [
            'name'   => Text::_('COM_CORKWALL_PLACE_NAME'),
            'move'   => Text::_('COM_CORKWALL_PLACE_MOVE'),
            'remove' => Text::_('COM_CORKWALL_PLACE_REMOVE'),
        ];
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $map    = $this->form->getField((string) $this->element['map']);

        return '<div data-corkwall-places data-map="' . $escape($map ? $map->id : '') . '" data-texts="' . $escape(json_encode($texts)) . '">'
            . '<input type="hidden" name="' . $escape($this->name) . '" id="' . $escape($this->id) . '" value="' . $escape((string) $this->value) . '">'
            . '<p data-empty>' . Text::_('COM_CORKWALL_PLACES_NO_MAP') . '</p>'
            . '<div data-editor hidden><div class="corkwall-map"><img alt=""><ul></ul></div>'
            . '<ol class="corkwall-places"></ol>'
            . '<button type="button" class="btn btn-secondary btn-sm" data-add>' . Text::_('COM_CORKWALL_PLACE_ADD') . '</button></div></div>';
    }
}
