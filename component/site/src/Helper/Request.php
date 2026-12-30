<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\Input\Input;

\defined('_JEXEC') or die;

/** Reads single values. A visitor can also send a list, such as search[]=x, and Joomla returns that as an array. */
final class Request
{
    public static function int(Input $input, string $name, int $default = 0): int
    {
        $value = $input->getInt($name, $default);

        return \is_int($value) ? $value : $default;
    }

    public static function string(Input $input, string $name): string
    {
        $value = $input->getString($name, '');

        return \is_string($value) ? trim($value) : '';
    }
}
