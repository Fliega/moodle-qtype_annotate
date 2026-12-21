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
 * Navigation callback.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the report of missed flaws to the reports of a course.
 *
 * @param navigation_node $navigation Course node of the settings navigation.
 * @param stdClass $course Course.
 * @param context_course $context Course context.
 */
function qtype_annotate_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    if (!has_capability('mod/quiz:viewreports', $context) || !\qtype_annotate\local\report\quiz_finder::has_report($course)) {
        return;
    }
    $parent = $navigation->get('coursereports') ?: $navigation;
    $parent->add(
        get_string('report', 'qtype_annotate'),
        new moodle_url('/question/type/annotate/report.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'qtype_annotate_report',
        new pix_icon('i/report', '')
    );
}
