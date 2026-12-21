<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * A marked range in the rendered text.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\output;

/**
 * Look of a marked range: state, colour, pattern and badge.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mark {
    /**
     * Constructor.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @param string $state State suffix for the CSS class, "tag" for a plain highlight.
     * @param string $badge Short text shown after the range.
     * @param string $color Colour as #rrggbb, only for plain highlights.
     * @param string $pattern Underline pattern, only for plain highlights.
     * @param int $reference Number of the entry in the list below the text, 0 for none.
     */
    public function __construct(
        /** @var int First unit. */
        public readonly int $start,
        /** @var int Last unit. */
        public readonly int $end,
        /** @var string State suffix. */
        public readonly string $state = 'tag',
        /** @var string Badge. */
        public readonly string $badge = '',
        /** @var string Colour. */
        public readonly string $color = '',
        /** @var string Underline pattern. */
        public readonly string $pattern = '',
        /** @var int Entry in the list below the text. */
        public readonly int $reference = 0
    ) {
    }

    /**
     * CSS classes of every unit in the range.
     *
     * @return string
     */
    public function classes(): string {
        return 'qtann-on qtann-is-' . $this->state . ($this->pattern === '' ? '' : ' qtann-p-' . $this->pattern);
    }

    /**
     * Inline style carrying the tag colour.
     *
     * @return string|null
     */
    public function style(): ?string {
        return $this->color === '' ? null : '--qtann-tag: ' . $this->color;
    }
}
