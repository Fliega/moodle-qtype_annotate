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
 * Hint for the interactive behaviour.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Hint that can also reveal which highlights are right.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hint extends \question_hint_with_parts {
    /** @var bool Whether the state of each highlight is shown with this hint. */
    public bool $showspans = false;

    /**
     * Creates a hint from a row of question_hints.
     *
     * @param \stdClass $row Database row.
     * @return self
     */
    public static function load_from_record($row) {
        $hint = new self($row->id, $row->hint, $row->hintformat, $row->shownumcorrect, $row->clearwrong);
        $hint->showspans = !empty($row->options);
        return $hint;
    }
}
