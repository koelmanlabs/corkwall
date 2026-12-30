<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Field;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Tiles;

\defined('_JEXEC') or die;

/** Pins on the picture that another field, named by map="", chooses. Without map="", on OpenStreetMap. The value is JSON, see BoardTable. */
class PlacesField extends FormField
{
    protected $type = 'Places';

    protected function getInput()
    {
        Tiles::useAssets();

        $texts = [
            'name'   => Text::_('COM_CORKWALL_PLACE_NAME'),
            'move'   => Text::_('COM_CORKWALL_PLACE_MOVE'),
            'remove' => Text::_('COM_CORKWALL_PLACE_REMOVE'),
        ];
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        $image  = (string) $this->element['map'];
        $field  = $image === '' ? null : $this->form->getField($image);

        return '<div data-corkwall-places' . ($field ? ' data-source="' . $escape($field->id) . '"' : Tiles::attributes()) . ' data-texts="' . $escape(json_encode($texts)) . '">'
            . '<input type="hidden" name="' . $escape($this->name) . '" id="' . $escape($this->id) . '" value="' . $escape((string) $this->value) . '">'
            . ($field ? '<p data-empty>' . Text::_('COM_CORKWALL_PLACES_NO_MAP') . '</p>' : '')
            . '<div data-editor' . ($field ? ' hidden' : '') . '>'
            . ($field ? '<div class="corkwall-map"><img alt=""><ul></ul></div>' : '<div class="corkwall-osm" data-map></div>')
            . '<ol class="corkwall-places"></ol>'
            . '<button type="button" class="btn btn-secondary btn-sm" data-add>' . Text::_('COM_CORKWALL_PLACE_ADD') . '</button></div></div>';
    }
}
