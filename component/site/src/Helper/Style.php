<?php

/**
 * @package    CorkWall
 * @copyright  (C) 2026 Koelmanlabs
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace KoelmanLabs\Component\Corkwall\Site\Helper;

use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** The looks of a wall and its notes. The settings of the board choose them, and shapes.css draws them. */
final class Style
{
    /** Shapes that a board takes turns with. A polaroid is for photos only. */
    private const MIX = ['tape', 'torn', 'plain', 'lined', 'fold', 'strips', 'sticky'];

    private const SHAPES = [...self::MIX, 'polaroid'];

    private const PATTERNS = ['dots', 'grid', 'lines'];

    private const FONTS = ['hand', 'serif', 'mono'];

    private Registry $params;

    private bool $isCustom;

    public function __construct(private object $board)
    {
        $this->params   = new Registry((string) $board->params);
        $this->isCustom = $board->layout === 'custom';
    }

    /** True if all notes have the color of the board, so authors have nothing to choose. */
    public static function hasFixedPaper(object $board): bool
    {
        return (new self($board))->isFixed();
    }

    /** False if the board decides the shape of all notes, also of notes for which somebody chose one before. */
    public static function authorChooses(object $board): bool
    {
        return (bool) (new self($board))->params->get('author_shape', 1);
    }

    public function opensOnHover(): bool
    {
        return (bool) $this->params->get('hover', 0);
    }

    public function wallClass(): string
    {
        if (!$this->isCustom) {
            return 'corkwall-bg-' . $this->board->background;
        }

        $pattern = $this->params->get('pattern');
        $font    = $this->params->get('font');

        return implode(' ', array_filter([
            'corkwall-custom',
            \in_array($pattern, self::PATTERNS, true) ? 'corkwall-pattern-' . $pattern : '',
            \in_array($font, self::FONTS, true) ? 'corkwall-font-' . $font : '',
            $this->params->get('frame', 1) ? '' : 'corkwall-frameless',
            self::isDark($this->boardColor()) ? 'corkwall-dark' : '',
            $this->isFixed() ? 'corkwall-fixed' : '',
            $this->isFixed() && self::isDark($this->color('paper_color', '#ffffff')) ? 'corkwall-dark-paper' : '',
        ]));
    }

    public function wallStyle(): string
    {
        if (!$this->isCustom) {
            return '';
        }

        return '--corkwall-board:' . $this->boardColor()
            . ';--corkwall-frame:' . ($this->isBrand() ? Brand::mainColor() : $this->color('frame_color', '#4a6072'))
            . ';--corkwall-paper:' . $this->color('paper_color', '#ffffff') . ';';
    }

    /** The class of the shape, with a space before it, or nothing for a plain note. */
    public function noteClass(object $note): string
    {
        $shape = $this->params->get('author_shape', 1) ? $note->shape : '';
        $shape = $shape ?: $this->params->get('shape', 'mix');

        if ($shape === 'mix') {
            // The same note always has the same shape, and notes that follow each other differ.
            $shape = $note->photo ? 'polaroid' : self::MIX[$note->id % \count(self::MIX)];

            // Labels and strips together would make a long note too high for its row.
            if ($shape === 'strips' && ($note->topic !== '' || trim((string) $this->board->regions) !== '')) {
                $shape = 'fold';
            }
        }

        if ($shape === 'polaroid' && !$note->photo) {
            $shape = 'tape';
        }

        return $shape !== 'plain' && \in_array($shape, self::SHAPES, true) ? ' corkwall-shape-' . $shape : '';
    }

    public function tilt(object $note): int
    {
        return $this->isCustom && !$this->params->get('tilt', 1) ? 0 : ($note->id * 7) % 7 - 3 + ($note->id % 5) - 2;
    }

    private function isFixed(): bool
    {
        return $this->isCustom && $this->params->get('paper') === 'fixed';
    }

    /** Without a house style, the colors of the board itself count. */
    private function isBrand(): bool
    {
        return $this->params->get('colors') === 'brand' && Brand::isOn();
    }

    private function boardColor(): string
    {
        return $this->isBrand() ? Brand::softColor() : $this->color('board_color', '#e8eef2');
    }

    private function color(string $name, string $default): string
    {
        return self::cleanColor($this->params->get($name), $default);
    }

    public static function cleanColor(mixed $color, string $default): string
    {
        $color = \is_string($color) ? $color : '';

        return preg_match('/\A#[0-9a-f]{6}\z/i', $color) ? $color : $default;
    }

    /** Whether white text reads better on this color than black text (contrast of WCAG). */
    public static function isDark(string $color): bool
    {
        [$red, $green, $blue] = array_map(static function (string $hex): float {
            $part = hexdec($hex) / 255;

            return $part <= .04045 ? $part / 12.92 : (($part + .055) / 1.055) ** 2.4;
        }, str_split(substr($color, 1), 2));

        return .2126 * $red + .7152 * $green + .0722 * $blue < .179;
    }
}
