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
 * Holistic grading by precision and recall.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

/**
 * Compares all highlighted units with all marked units at once.
 *
 * Wrong highlights lower the precision, so there is no separate deduction.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class f1_grader extends base_grader {
    #[\Override]
    public function grade(array $spans, array $highlights): float {
        [$expected, $ignored] = $this->matcher->expected_units($spans, $highlights);
        $units = $this->matcher->highlighted_units($highlights, $spans);
        $chosen = array_diff_key($units, array_diff_key($ignored, $expected));
        if (!$expected || !$chosen) {
            return !$expected && !$chosen ? 1.0 : 0.0;
        }
        $hits = 0.0;
        foreach (array_intersect_key($chosen, $expected) as $unit => $tag) {
            $right = array_filter($expected[$unit], fn(int $wanted): bool => $this->matcher->same_tag($wanted, $tag));
            $hits += $right ? 1.0 : $this->config->tagmultiplier;
        }
        $precision = $hits / count($chosen);
        $recall = $hits / count($expected);
        return $hits > 0 ? round(2 * $precision * $recall / ($precision + $recall), 7) : 0.0;
    }
}
