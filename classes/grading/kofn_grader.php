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
 * Mastery grading: at least K of N flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

/**
 * Full marks once K flaws are found, proportional credit below that.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class kofn_grader extends base_grader {
    #[\Override]
    public function grade(array $spans, array $highlights): float {
        $match = $this->matcher->match($spans, $highlights);
        $needed = min($this->config->targetk, count($match->flaws));
        $found = 0.0;
        foreach ($match->pairs as $pair) {
            $found += $pair->multiplier;
        }
        $wrong = $match->wrong();
        return self::fraction(min($found, $needed) - $this->config->deduction($wrong), $needed, $wrong);
    }
}
