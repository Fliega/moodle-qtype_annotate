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
 * Report of the flaws a class missed most often in a quiz, and of what it highlighted by mistake.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use core\report_helper;
use qtype_annotate\event\report_viewed;
use qtype_annotate\local\report\answer_reader;
use qtype_annotate\local\report\missed_flaws;
use qtype_annotate\local\report\quiz_finder;
use qtype_annotate\local\report\wrong_highlights;
use qtype_annotate\local\transfer\flaw_file;
use qtype_annotate\output\missed_flaws_page;
use qtype_annotate\output\wrong_highlights_page;

require_once(__DIR__ . '/../../../config.php');

$courseid = required_param('id', PARAM_INT);
$cmid = optional_param('cmid', 0, PARAM_INT);
$view = optional_param('view', 'missed', PARAM_ALPHA) === 'wrong' ? 'wrong' : 'missed';
$download = optional_param('download', '', PARAM_ALPHA) === 'csv';

$course = get_course($courseid);
$baseurl = new moodle_url('/question/type/annotate/report.php', ['id' => $course->id]);
$PAGE->set_url($baseurl, ($cmid ? ['cmid' => $cmid] : []) + ($view === 'wrong' ? ['view' => $view] : []));
require_login($course);

$permitted = quiz_finder::permitted($course);
if (!$permitted) {
    require_capability('mod/quiz:viewreports', context_course::instance($course->id));
}
if ($cmid && !isset($permitted[$cmid])) {
    throw new required_capability_exception(context_module::instance($cmid), 'mod/quiz:viewreports', 'nopermissions', '');
}
$quizzes = quiz_finder::with_answers($permitted);
$cm = $cmid ? $permitted[$cmid] : (reset($quizzes) ?: null);

$title = get_string('report', 'qtype_annotate');
$PAGE->set_pagelayout('report');
$PAGE->set_title($course->shortname . ': ' . $title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => context_course::instance($course->id)]));

$content = $OUTPUT->notification(get_string('report_empty', 'qtype_annotate'), 'info', false);
$controls = '';
if ($cm) {
    $viewurl = new moodle_url($baseurl, ['cmid' => $cm->id, 'view' => $view]);
    $menu = array_map(fn(cm_info $quiz): string => $quiz->get_formatted_name(), $quizzes + [$cm->id => $cm]);
    $select = new single_select(new moodle_url($baseurl, ['view' => $view]), 'cmid', $menu, $cm->id, null);
    $select->set_label(get_string('modulename', 'quiz'));
    $controls .= html_writer::div($OUTPUT->render($select));

    $groupid = (int)groups_get_activity_group($cm, true);
    $controls .= groups_print_activity_menu($cm, $viewurl, true);
    $nogroup = !$groupid && groups_get_activity_groupmode($cm) == SEPARATEGROUPS
        && !has_capability('moodle/site:accessallgroups', $cm->context);
    if ($nogroup) {
        $content = $OUTPUT->notification(get_string('notingroup'), 'info', false);
    } else {
        core_php_time_limit::raise();
        $reader = new answer_reader((int)$cm->instance, $groupid);
        if ($view === 'wrong') {
            $counter = new wrong_highlights();
            $reader->read($counter);
            $page = new wrong_highlights_page($reader, $counter);
            $template = 'qtype_annotate/wrong_highlights';
        } else {
            $counter = new missed_flaws();
            $reader->read($counter);
            $page = new missed_flaws_page($reader, $counter);
            $template = 'qtype_annotate/missed_flaws';
        }
        report_viewed::create(['context' => $cm->context, 'other' => ['groupid' => $groupid]])->trigger();
        if ($download) {
            [$header, $rows] = $page->csv();
            $name = clean_filename($cm->get_formatted_name() . '-' . get_string('report_' . $view, 'qtype_annotate') . '.csv');
            send_file(flaw_file::csv($header, $rows), $name, 0, 0, true, true, 'text/csv');
        }
        $content = $OUTPUT->render_from_template($template, $page->export_for_template($OUTPUT));
        $csvurl = new moodle_url($viewurl, ['download' => 'csv']);
        $button = new single_button($csvurl, get_string('report_download', 'qtype_annotate'), 'get');
        $controls .= html_writer::div($OUTPUT->render($button), 'ms-auto');
    }
}

$tabs = [];
foreach (['missed', 'wrong'] as $name) {
    $params = ['view' => $name] + ($cm ? ['cmid' => $cm->id] : []);
    $tabs[] = new tabobject($name, new moodle_url($baseurl, $params), get_string('report_' . $name, 'qtype_annotate'));
}

echo $OUTPUT->header();
report_helper::print_report_selector($title);
echo $OUTPUT->tabtree($tabs, $view);
echo html_writer::div($controls, 'qtann-reportfilter');
echo html_writer::div($content, 'qtann-reportpage');
echo $OUTPUT->footer();
