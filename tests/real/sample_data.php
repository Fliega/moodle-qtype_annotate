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
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/annotate/tests/helper.php');

/**
 * Questions and answers for the trial with realistic data.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate_sample_data {
    /**
     * Form data of the questions: every interaction, unit and grading method.
     *
     * @return stdClass[]
     */
    public function forms(): array {
        $essay = "Results\nThe drug helped (p<0.05) in [[all patient::Grammar::1::Plural.]], and [[it was proofed::Style::2]] by "
            . "Müller & Söhne.\nTemperature rose to [[200 °C::Fact & unit::1::Too hot.]] in {the \"cold\" room|"
            . "the <b>warm</b> room}.\n[[Fine::Grammar::0::Nothing wrong here.]] 数据 [[很多的::Style::1]] данные.";
        $long = '';
        for ($line = 1; $line <= 150; $line++) {
            $text = "sensor $line reports " . (20 + $line % 7) . ' degrees & is ready';
            $long .= $line % 15 === 0 ? "[[$text twice::Error::1::Line $line.]]\n" : "$text\n";
        }
        $changes = [
            ['sql', 'Tags: proportional', []],
            ['sql', 'Tags: all or nothing', ['gradingmethod' => 'allornothing']],
            ['sql', 'Tags: find one flaw', ['gradingmethod' => 'kofn', 'targetk' => 1]],
            ['sql', 'Tags: overall accuracy', ['gradingmethod' => 'f1']],
            ['sql', 'Tags: brush by character', ['interactionmode' => 'brush', 'granularitymode' => 'char']],
            ['reading', 'No tags', ['fppenaltymode' => 'progressive']],
            ['contract', 'Corrections, graded by the teacher', []],
            ['contract', 'Corrections, graded at once', ['gradingmethod' => 'iou']],
            ['lines', 'Prepared lines', []],
            ['variants', 'Random variants', []],
            ['sql', 'Essay "A & B": p<0.05', ['sourcecontent' => $essay, 'syntaxlang' => 'plain']],
            ['sql', 'Long log', ['sourcecontent' => $long, 'syntaxlang' => 'plain', 'granularitymode' => 'line']],
        ];
        $helper = new qtype_annotate_test_helper();
        $forms = [];
        foreach ($changes as [$which, $name, $values]) {
            $form = $helper->{'get_annotate_question_form_data_' . $which}();
            foreach (['name' => $name] + $values as $field => $value) {
                $form->$field = $value;
            }
            $forms[] = $form;
        }
        return $forms;
    }

    /**
     * Answer of one kind to a question.
     *
     * @param qtype_annotate_question $question Question of an attempt.
     * @param string $kind One of right, partly, wrong and empty.
     * @return string[]
     */
    public function answer(qtype_annotate_question $question, string $kind): array {
        if ($kind === 'empty') {
            return [];
        }
        $response = $question->get_correct_response();
        if ($kind === 'right') {
            return $response;
        }
        $rows = json_decode($response['answer'], true);
        if ($kind === 'partly') {
            // One flaw is missed, or has the wrong extent when it is the only one.
            if (count($rows) > 1) {
                array_pop($rows);
            } else {
                $rows[0]['e'] = min($rows[0]['e'] + 1, $question->document()->count() - 1);
            }
        } else {
            // One highlight on the first unit without a flaw.
            $unit = 0;
            foreach ($question->attempt_spans() as $span) {
                $unit = $span->start <= $unit && $unit <= $span->end ? $span->end + 1 : $unit;
            }
            $rows = [['s' => $unit, 'e' => $unit, 't' => $question->uses_tags() ? 1 : 0]];
        }
        return ['answer' => json_encode($rows)];
    }
}
