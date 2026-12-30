<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Field;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use KoelmanLabs\Component\Corkwall\Administrator\Helper\Tiles;
use KoelmanLabs\Component\Corkwall\Administrator\Table\BoardTable;

\defined('_JEXEC') or die;

/** One marker on OpenStreetMap. The value is "latitude,longitude", or nothing. */
class MarkerField extends FormField
{
    protected $type = 'Marker';

    /** Fits the field to the board. Returns false if authors cannot place a marker there. */
    public static function prepare(Form $form, BoardTable $board): bool
    {
        // Any marker shows if the board accepts it, and if it is rounded.
        $sample = $board->cleanMarker('1.23456,1.23456');

        if ($sample === '') {
            return false;
        }

        $form->setFieldAttribute('marker', 'view', json_encode($board->getView()));
        $form->setFieldAttribute('marker', 'description', BoardTable::isRounded($sample) ? 'COM_CORKWALL_FIELD_MARKER_ROUNDED' : 'COM_CORKWALL_FIELD_MARKER_EXACT');

        return true;
    }

    protected function getInput()
    {
        Tiles::useAssets();
        $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        return '<div data-corkwall-marker data-view="' . $escape((string) $this->element['view']) . '" data-name="' . $escape(Text::_('COM_CORKWALL_MARKER')) . '"' . Tiles::attributes() . '>'
            . '<input type="hidden" name="' . $escape($this->name) . '" id="' . $escape($this->id) . '" value="' . $escape((string) $this->value) . '">'
            . Tiles::question()
            . '<div data-area><div class="corkwall-osm" data-map></div>'
            . '<button type="button" class="btn btn-secondary btn-sm" data-add>' . Text::_('COM_CORKWALL_MARKER_ADD') . '</button> '
            . '<button type="button" class="btn btn-secondary btn-sm" data-remove hidden>' . Text::_('COM_CORKWALL_MARKER_REMOVE') . '</button></div></div>';
    }
}
