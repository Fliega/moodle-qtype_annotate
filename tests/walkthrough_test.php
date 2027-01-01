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
 * Tests for complete attempts.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate;

use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/annotate/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate_renderer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate_question::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\hint::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\mark::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\text_view::class)]
/**
 * Walks through attempts with different behaviours and checks what is shown.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate_renderer
 * @covers     \qtype_annotate_question
 * @covers     \qtype_annotate\local\hint
 * @covers     \qtype_annotate\output\mark
 * @covers     \qtype_annotate\output\text_view
 */
final class walkthrough_test extends \qbehaviour_walkthrough_test_base {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Deferred feedback: nothing leaks before the end, everything is explained after it.
     */
    public function test_deferred(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->render();
        $this->assertStringContainsString('data-i="15"', $this->currentoutput);
        $this->assertStringNotContainsString('Use a placeholder', $this->currentoutput);
        $this->assertStringNotContainsString('qtann-on', $this->currentoutput);

        $this->process_submission(['answer' => '[{"s":7,"e":8,"t":1},{"s":14,"e":14,"t":2}]']);
        $this->check_current_state(question_state::$complete);
        $this->finish();
        $this->check_current_state(question_state::$gradedpartial);
        $this->check_current_mark(2.75);
        $this->render();
        foreach (['Use a placeholder.', 'A commit is fine here.', 'This deletes every row.', 'data-view="compare"'] as $text) {
            $this->assertStringContainsString($text, $this->currentoutput);
        }
        foreach (['right', 'decoy', 'missed'] as $state) {
            $this->assertStringContainsString('qtann-is-' . $state, $this->currentoutput);
        }
    }

    /**
     * A review without the right answer shows no model answer and no missed flaws.
     */
    public function test_review_options(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->process_submission(['answer' => '[{"s":7,"e":8,"t":2}]']);
        $this->finish();
        $this->displayoptions->rightanswer = \question_display_options::HIDDEN;
        $this->render();
        $this->assertStringContainsString(get_string('note_wrongtag', 'qtype_annotate'), $this->currentoutput);
        $this->assertStringNotContainsString('This deletes every row', $this->currentoutput);
        $this->assertStringNotContainsString('data-view', $this->currentoutput);
        $this->assertStringNotContainsString(get_string('note_expectedtag', 'qtype_annotate', 'Security'), $this->currentoutput);

        $this->displayoptions->hide_all_feedback();
        $this->render();
        $this->assertStringContainsString('qtann-is-tag', $this->currentoutput);
        $this->assertStringNotContainsString('qtann-is-partial', $this->currentoutput);
        $this->assertStringNotContainsString('Use a placeholder', $this->currentoutput);
    }

    /**
     * With "Right answer" alone, the flaws are shown, but nothing judges the highlights of the student.
     */
    public function test_right_answer_without_verdict(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->start_attempt_at_question($question, 'deferredfeedback', 4);
        $this->process_submission(['answer' => '[{"s":7,"e":8,"t":2},{"s":14,"e":14,"t":2}]']);
        $this->finish();
        $this->displayoptions->hide_all_feedback();
        $this->displayoptions->rightanswer = \question_display_options::VISIBLE;
        $this->render();
        $this->assertStringContainsString('data-view="compare"', $this->currentoutput);
        $this->assertStringContainsString('qtann-is-missed', $this->currentoutput);
        foreach (['right', 'partial', 'wrong', 'decoy'] as $state) {
            $this->assertStringNotContainsString('qtann-is-' . $state, $this->currentoutput);
        }
        $this->assertStringNotContainsString('This deletes every row', $this->currentoutput);
    }

    /**
     * The history of an attempt says what was saved, also after everything was removed again.
     */
    public function test_history_of_cleared_answer(): void {
        $this->start_attempt_at_question(\qtype_annotate_test_helper::create('sql'), 'deferredfeedback', 4);
        $this->process_submission(['answer' => '[{"s":1,"e":1,"t":1}]']);
        $this->process_submission(['answer' => '']);
        $this->check_step_count(3);
        $attempt = $this->get_question_attempt();
        $actions = array_map([$attempt, 'summarise_action'], iterator_to_array($attempt->get_step_iterator(), false));
        $this->assertSame('Saved: "name" [Security]', $actions[1]);
        $this->assertStringNotContainsString('{$a}', $actions[2]);
        $this->finish();
        $this->check_current_state(question_state::$gaveup);
    }

    /**
     * Two annotate questions on one page keep their fields and elements apart.
     */
    public function test_two_questions_on_a_page(): void {
        $this->quba = \question_engine::make_questions_usage_by_activity('unit_test', \core\context\system::instance());
        $this->quba->set_preferred_behaviour('deferredfeedback');
        $slots = [];
        foreach (['sql', 'contract'] as $sample) {
            $slots[] = $this->quba->add_question(\qtype_annotate_test_helper::create($sample), 1);
        }
        $this->quba->start_all_questions();
        $pages = array_map(fn(int $slot): string => $this->quba->render_question($slot, $this->displayoptions), $slots);
        preg_match_all('/ id="([^"]+)"/', implode('', $pages), $ids);
        $this->assertSame(array_unique($ids[1]), $ids[1]);
        $this->quba->process_all_actions(time(), [
            'slots' => implode(',', $slots),
            $this->quba->get_field_prefix($slots[0]) . ':sequencecheck' => 1,
            $this->quba->get_field_prefix($slots[1]) . ':sequencecheck' => 1,
            $this->quba->get_field_prefix($slots[1]) . 'answer' => '[{"s":4,"e":4,"t":1,"f":"by 1 May"}]',
        ]);
        $this->assertSame([null, '"soon" [Ambiguity] → by 1 May'], array_map(
            fn(int $slot): ?string => $this->quba->get_question($slot)
                ->summarise_response($this->quba->get_question_attempt($slot)->get_last_qt_data()),
            $slots
        ));
    }

    /**
     * Interactive: the first hint reveals the states, the second clears wrong highlights.
     */
    public function test_interactive(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->start_attempt_at_question($question, 'interactive', 3);
        $wrong = '[{"s":0,"e":0,"t":1},{"s":7,"e":8,"t":1}]';
        $this->process_submission(['answer' => $wrong, '-submit' => 1]);
        $this->check_current_state(question_state::$todo);
        $this->render();
        $this->assertStringContainsString('Look at the first line.', $this->currentoutput);
        $this->assertStringContainsString('qtann-is-wrong', $this->currentoutput);
        $this->assertStringNotContainsString('qtann-is-missed', $this->currentoutput);

        $this->process_submission(['-tryagain' => 1]);
        $this->process_submission(['answer' => '[{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2}]', '-submit' => 1]);
        $this->check_current_state(question_state::$gradedright);
        $this->check_current_mark(2);
    }

    /**
     * "Try again" sends the right highlights back as readable JSON.
     */
    public function test_try_again_field_of_cleared_answer(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $question->hints = array_slice($question->hints, 1);
        $answers = [
            '[{"s":0,"e":0,"t":1},{"s":7,"e":8,"t":1}]' => '[{"s":7,"e":8,"t":1}]',
            '[{"s":0,"e":0,"t":1}]' => '',
        ];
        foreach ($answers as $answer => $expected) {
            $this->start_attempt_at_question($question, 'interactive', 3);
            $this->process_submission(['answer' => $answer, '-submit' => 1]);
            $this->render();
            $name = preg_quote($this->quba->get_field_prefix($this->slot) . 'answer', '/');
            $this->assertSame(1, preg_match("/<input[^>]*name=\"$name\"[^>]*value=\"([^\"]*)\"/", $this->currentoutput, $matches));
            $this->assertSame($expected, htmlspecialchars_decode($matches[1], ENT_QUOTES));
        }
    }

    /**
     * Hybrid questions wait for the teacher, who sees a suggestion.
     */
    public function test_hybrid(): void {
        $question = \qtype_annotate_test_helper::create('contract');
        $this->start_attempt_at_question($question, 'immediatefeedback', 2);
        $this->process_submission(['answer' => '[{"s":4,"e":4,"t":1,"f":"by {date} <1 May>"}]']);
        $this->finish();
        $this->check_current_state(question_state::$needsgrading);
        $this->displayoptions->manualcomment = \question_display_options::EDITABLE;
        $this->render();
        $suggestion = get_string('suggestedmark', 'qtype_annotate', ['mark' => '1.00', 'max' => '2.00']);
        $this->assertStringContainsString($suggestion, $this->currentoutput);
        $this->assertStringContainsString('by {date} &lt;1 May&gt;', $this->currentoutput);
        $this->manual_grade('Good', '1.5', FORMAT_HTML);
        $this->check_current_mark(1.5);
    }

    /**
     * Source text is escaped.
     */
    public function test_escaping(): void {
        $source = '<script>alert("x")</script> [[bad::<i>T</i>ag::1]]';
        $question = \qtype_annotate_test_helper::create('sql', ['sourcecontent' => $source, 'granularitymode' => 'line',
            'syntaxlang' => 'markup']);
        $this->start_attempt_at_question($question, 'deferredfeedback', 1);
        $this->render();
        $this->assertStringNotContainsString('<script>alert', $this->currentoutput);
        $this->assertStringContainsString('&lt;script', $this->currentoutput);
    }

    /**
     * The upgrade repairs answers that "Try again" had saved with escaped quotation marks.
     */
    public function test_upgrade_repairs_escaped_answers(): void {
        global $CFG;
        require_once($CFG->libdir . '/upgradelib.php');
        require_once($CFG->dirroot . '/question/type/annotate/db/upgrade.php');
        $this->setAdminUser();
        $answer = '[{"s":7,"e":8,"t":1,"f":"a \"b\" <c>"}]';
        $this->start_attempt_at_question(\qtype_annotate_test_helper::create('sql'), 'immediatefeedback', 1);
        $this->process_submission(['answer' => s($answer), '-submit' => 1]);
        $this->save_quba();

        set_config('version', 2026122106, 'qtype_annotate');
        $this->assertTrue(xmldb_qtype_annotate_upgrade(2026122106));
        $this->load_quba();
        $this->assertSame($answer, $this->get_question_attempt()->get_last_qt_var('answer'));
    }
}
