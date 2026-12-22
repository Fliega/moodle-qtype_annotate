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

declare(strict_types=1);

namespace qtype_annotate\local\report;

use qtype_annotate\grading\match_result;
use qtype_annotate\local\highlight;
use qtype_annotate_question;

/**
 * Receives each analysed answer once from the answer reader.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface counter {
    /**
     * Forgets everything counted so far.
     */
    public function reset(): void;

    /**
     * Adds one answer with at least one highlight.
     *
     * @param qtype_annotate_question $question Question, prepared for the variant the student saw.
     * @param int $slot Slot in the quiz.
     * @param int $variant Variant the student saw.
     * @param highlight[] $highlights Highlights of the answer.
     * @param match_result $result Outcome of the answer.
     */
    public function add(
        qtype_annotate_question $question,
        int $slot,
        int $variant,
        array $highlights,
        match_result $result
    ): void;
}
