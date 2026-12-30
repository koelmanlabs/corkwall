<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Administrator\Field;

use Joomla\CMS\Form\FormField;

\defined('_JEXEC') or die;

/**
 * A day, or a time with input="time". The browser shows its own calendar or clock, which is easier on a phone than the one of Joomla.
 * The time field of Joomla 6 stops with an error on a value that is not a time.
 */
class DayField extends FormField
{
    protected $type = 'Day';

    protected function getInput()
    {
        $attributes = ['type' => (string) $this->element['input'] ?: 'date', 'name' => $this->name, 'id' => $this->id, 'class' => 'form-control', 'value' => (string) $this->value];
        $attributes += array_filter(['min' => (string) $this->element['min'], 'max' => (string) $this->element['max']]);
        $html = '<input';

        foreach ($attributes as $name => $value) {
            $html .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }

        return $html . ($this->required ? ' required' : '') . ($this->disabled ? ' disabled' : '') . '>';
    }
}
