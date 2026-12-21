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
 * A flaw together with the highlight that found it.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

use qtype_annotate\local\span;

/**
 * Match between a flaw and one highlight, or several fragments of one.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pair {
    /**
     * Constructor.
     *
     * @param span $span Flaw.
     * @param int[] $highlights Indexes of the highlights.
     * @param float $iou Intersection over union.
     * @param bool $tagright Whether the tag is right.
     * @param bool $fixright Whether the correction is right.
     * @param float $multiplier Share of the credit left after tag and correction.
     */
    public function __construct(
        /** @var span Flaw. */
        public readonly span $span,
        /** @var int[] Indexes of the highlights. */
        public readonly array $highlights,
        /** @var float Intersection over union. */
        public readonly float $iou,
        /** @var bool Whether the tag is right. */
        public readonly bool $tagright,
        /** @var bool Whether the correction is right. */
        public readonly bool $fixright,
        /** @var float Share of the credit left after tag and correction. */
        public readonly float $multiplier
    ) {
    }

    /**
     * Credit for this flaw from 0 to 1, before its weight.
     *
     * @return float
     */
    public function credit(): float {
        return $this->iou * $this->multiplier;
    }

    /**
     * Whether place, tag and correction are all right.
     *
     * @return bool
     */
    public function is_exact(): bool {
        return $this->iou >= match_result::HIGH && $this->tagright && $this->fixright;
    }
}
