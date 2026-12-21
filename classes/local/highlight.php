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
 * A highlight made by a student.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * One highlighted range with its tag and proposed correction.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class highlight {
    /**
     * Constructor.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @param int $tag Tag number, 0 for none.
     * @param string $fix Proposed correction.
     */
    public function __construct(
        /** @var int First unit. */
        public readonly int $start,
        /** @var int Last unit. */
        public readonly int $end,
        /** @var int Tag number. */
        public readonly int $tag = 0,
        /** @var string Proposed correction. */
        public readonly string $fix = ''
    ) {
    }

    /**
     * Whether two highlights share a unit.
     *
     * @param self $other Other highlight.
     * @return bool
     */
    public function overlaps(self $other): bool {
        return $this->start <= $other->end && $other->start <= $this->end;
    }
}
