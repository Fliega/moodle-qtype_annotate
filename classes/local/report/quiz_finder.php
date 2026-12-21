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

use cm_info;
use stdClass;

/**
 * Finds the quizzes of a course that the report can cover.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class quiz_finder {
    /**
     * Quizzes whose reports the current user may see.
     *
     * @param stdClass $course Course.
     * @return cm_info[] By course module id, in course order.
     */
    public static function permitted(stdClass $course): array {
        $quizzes = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            if ($cm->modname === 'quiz' && $cm->uservisible && has_capability('mod/quiz:viewreports', $cm->context)) {
                $quizzes[(int)$cm->id] = $cm;
            }
        }
        return $quizzes;
    }

    /**
     * Reduces a list of quizzes to those with finished answers to annotate questions.
     *
     * @param cm_info[] $quizzes Quizzes by course module id.
     * @return cm_info[]
     */
    public static function with_answers(array $quizzes): array {
        global $DB;
        if (!$quizzes) {
            return [];
        }
        $ids = array_map(fn(cm_info $cm): int => (int)$cm->instance, $quizzes);
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $found = $DB->get_fieldset_sql(
            "SELECT DISTINCT a.quiz
               FROM {question} q
               JOIN {question_attempts} qa ON qa.questionid = q.id
               JOIN {quiz_attempts} a ON a.uniqueid = qa.questionusageid
              WHERE q.qtype = :qtype AND a.preview = 0 AND a.state = :state AND a.quiz $insql",
            $params + ['qtype' => 'annotate', 'state' => 'finished']
        );
        return array_filter($quizzes, fn(cm_info $cm): bool => in_array((int)$cm->instance, array_map('intval', $found), true));
    }

    /**
     * Whether a course has anything to report. Kept for a few minutes, because the navigation asks on every page.
     *
     * @param stdClass $course Course.
     * @return bool
     */
    public static function has_report(stdClass $course): bool {
        $quizzes = self::permitted($course);
        if (!$quizzes) {
            return false;
        }
        $cache = \cache::make('qtype_annotate', 'reportquizzes');
        $known = $cache->get((int)$course->id);
        if ($known === false) {
            $all = array_filter(get_fast_modinfo($course)->get_cms(), fn(cm_info $cm): bool => $cm->modname === 'quiz');
            $known = array_map(fn(cm_info $cm): int => (int)$cm->id, array_values(self::with_answers($all)));
            $cache->set((int)$course->id, $known);
        }
        return (bool)array_intersect(array_keys($quizzes), $known);
    }
}
