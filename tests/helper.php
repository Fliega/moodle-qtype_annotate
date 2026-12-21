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
 * Test helper.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_annotate\local\config;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');

/**
 * Builds sample annotate questions for tests and the question generator.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate_test_helper extends question_test_helper {
    #[\Override]
    public function get_test_questions() {
        return ['sql', 'reading', 'contract', 'lines', 'variants'];
    }

    /**
     * Form data of a sample question. The flaws are written as quick-tag markup.
     *
     * @param string $source Source text with markup.
     * @param array $values Values that differ from the defaults.
     * @return stdClass
     */
    private static function form(string $source, array $values): stdClass {
        $config = [];
        foreach (config::DEFAULTS as $key => $value) {
            $config[config::field($key)] = is_bool($value) ? (int)$value : (string)$value;
        }
        return (object)($values + $config + [
            'questiontext' => ['text' => 'Highlight every flaw.', 'format' => FORMAT_HTML],
            'generalfeedback' => ['text' => 'Never trust user input.', 'format' => FORMAT_HTML],
            'defaultmark' => 1,
            'penalty' => 0.3333333,
            'status' => \core_question\local\bank\question_version_status::QUESTION_STATUS_READY,
            'sourcecontent' => $source,
            'annotationdata' => '',
            'syntaxlang' => 'plain',
            'granularitymode' => 'token',
            'interactionmode' => 'freeform',
            'gradingmethod' => 'iou',
            'showtargetcount' => 1,
            'hint' => [
                ['text' => 'Look at the first line.', 'format' => FORMAT_HTML],
                ['text' => 'Look at the second line.', 'format' => FORMAT_HTML],
            ],
            'hintclearwrong' => [0, 1],
            'hintshownumcorrect' => [1, 1],
            'hintspans' => [1, 0],
        ]);
    }

    /**
     * Code review question with two flaws and a decoy.
     *
     * Tokens: SELECT 0, name 1, FROM 2, users 3, WHERE 4, id 5, = 6, $ 7, user_id 8, ; 9,
     * DELETE 10, FROM 11, logs 12, ; 13, COMMIT 14, ; 15.
     *
     * @return stdClass
     */
    public function get_annotate_question_form_data_sql(): stdClass {
        $source = "SELECT name FROM users WHERE id = [[\$user_id::Security::3::Use a placeholder.]];\n"
            . "[[DELETE FROM logs::Logic::1::This deletes every row.]];\n[[COMMIT::Logic::0::A commit is fine here.]];";
        return self::form($source, ['name' => 'Query review', 'syntaxlang' => 'sql']);
    }

    /**
     * Reading question without tags.
     *
     * @return stdClass
     */
    public function get_annotate_question_form_data_reading(): stdClass {
        $source = 'The letter [[was written::x::1]] by Ada. She [[was thanked::x::1]] by all.';
        return self::form($source, ['name' => 'Passive voice', 'interactionmode' => 'notags']);
    }

    /**
     * Contract question with corrections, graded by the teacher.
     *
     * @return stdClass
     */
    public function get_annotate_question_form_data_contract(): stdClass {
        $source = 'The supplier shall deliver [[soon::Ambiguity::1::Give a date.]] and [[may::Risk::1]] pay a fine.';
        $values = ['name' => 'Contract', 'interactionmode' => 'findfix', 'gradingmethod' => 'hybrid'];
        return self::form($source, $values);
    }

    /**
     * Log file question by whole lines.
     *
     * @return stdClass
     */
    public function get_annotate_question_form_data_lines(): stdClass {
        $source = "10:00 start\n[[10:01 disk full::Error::1]]\n\n10:02 stop";
        $values = ['name' => 'Log file', 'interactionmode' => 'presegmented', 'granularitymode' => 'line'];
        return self::form($source, $values);
    }

    /**
     * Question with random alternatives.
     *
     * @return stdClass
     */
    public function get_annotate_question_form_data_variants(): stdClass {
        $source = 'She {[[go::Grammar::1]] | goes} to school and [[he like::Grammar::1]] it.';
        return self::form($source, ['name' => 'Verbs', 'usevariants' => 1]);
    }

    /**
     * Saves a sample question and loads it for an attempt.
     *
     * @param string $which Name of the sample.
     * @param array $overrides Form values to change.
     * @return qtype_annotate_question
     */
    public static function create(string $which, array $overrides = []): qtype_annotate_question {
        $generator = \advanced_testcase::getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category();
        $question = $generator->create_question('annotate', $which, ['category' => $category->id] + $overrides);
        return question_bank::load_question($question->id);
    }
}
