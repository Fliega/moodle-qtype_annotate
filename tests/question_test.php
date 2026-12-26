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
 * Tests for the question class.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate;

use question_attempt_step;
use question_state;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/annotate/tests/helper.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate_question::class)]
/**
 * Tests for responses and grading during an attempt.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate_question
 */
final class question_test extends \advanced_testcase {
    /** @var string Perfect response to the SQL sample. */
    private const PERFECT = '[{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2}]';

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Completeness, grading and summaries of the SQL sample.
     */
    public function test_grading(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->assertSame(['answer' => self::PERFECT], $question->get_correct_response());
        $this->assertSame([1.0, question_state::$gradedright], $question->grade_response(['answer' => self::PERFECT]));
        $half = ['answer' => '[{"s":7,"e":8,"t":2}]'];
        $this->assertSame([0.375, question_state::$gradedpartial], $question->grade_response($half));
        $this->assertSame([0, 2], $question->get_num_parts_right($half));
        $this->assertSame([2, 2], $question->get_num_parts_right(['answer' => self::PERFECT]));
        $this->assertSame('"$user_id" [Security]; "DELETE FROM logs" [Logic]', $question->summarise_response(
            ['answer' => self::PERFECT]
        ));
        $this->assertStringContainsString('DELETE FROM logs', $question->get_question_summary());
    }

    /**
     * A response needs a highlight, and a tag on each.
     */
    public function test_complete(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->assertFalse($question->is_gradable_response([]));
        $this->assertSame(get_string('pleasehighlight', 'qtype_annotate'), $question->get_validation_error(['answer' => '']));
        $untagged = ['answer' => '[{"s":7,"e":8,"t":0}]'];
        $this->assertTrue($question->is_gradable_response($untagged));
        $this->assertFalse($question->is_complete_response($untagged));
        $this->assertTrue($question->is_complete_response(['answer' => self::PERFECT]));
        $this->assertTrue($question->is_same_response([], ['answer' => '']));
        $reading = \qtype_annotate_test_helper::create('reading');
        $this->assertTrue($reading->is_complete_response(['answer' => '[{"s":2,"e":3,"t":0}]']));
        $this->assertSame(0.5, $reading->grade_response(['answer' => '[{"s":2,"e":3,"t":0}]'])[0]);
    }

    /**
     * Only right highlights survive between tries.
     */
    public function test_clear_wrong(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $response = $question->clear_wrong_from_response(['answer' => '[{"s":0,"e":0,"t":1},{"s":7,"e":8,"t":1}]']);
        $this->assertSame('[{"s":7,"e":8,"t":1}]', $response['answer']);
    }

    /**
     * Responses are sorted into classes per flaw.
     */
    public function test_classify(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $classes = $question->classify_response(['answer' => '[{"s":7,"e":8,"t":2}]']);
        $this->assertSame(['s1', 's2'], array_keys($classes));
        $this->assertSame('partial', $classes['s1']->responseclassid);
        $this->assertSame('missed', $classes['s2']->responseclassid);
        $this->assertNull($question->classify_response([])['s1']->responseclassid);
        $data = \question_bank::load_question_data($question->id);
        $possible = \question_bank::get_qtype('annotate')->get_possible_responses($data);
        $this->assertSame(['s1', 's2'], array_keys($possible));
    }

    /**
     * Lines and marked ranges can be toggled.
     */
    public function test_chunks(): void {
        $this->assertSame([[0, 0], [1, 1], [3, 3]], \qtype_annotate_test_helper::create('lines')->chunks());
        $this->assertSame([[7, 8], [10, 12], [14, 14]], \qtype_annotate_test_helper::create('sql')->chunks());
    }

    /**
     * Each variant has its own text and flaws, and is restored from the attempt.
     */
    public function test_variants(): void {
        $question = \qtype_annotate_test_helper::create('variants');
        $this->assertSame(2, $question->get_num_variants());
        $step = new question_attempt_step();
        $question->start_attempt($step, 2);
        $this->assertSame('She goes to school and he like it.', $question->document()->text);
        $this->assertCount(1, $question->attempt_spans());
        $this->assertSame('[{"s":5,"e":6,"t":1}]', $question->get_correct_response()['answer']);

        $question->start_attempt(new question_attempt_step(), 1);
        $this->assertSame('She go to school and he like it.', $question->document()->text);
        $this->assertCount(2, $question->attempt_spans());
        $question->apply_attempt_state($step);
        $this->assertCount(1, $question->attempt_spans());
        $this->assertSame(1, \qtype_annotate_test_helper::create('sql')->get_num_variants());
    }

    /**
     * Regrading works only while the text stays the same.
     */
    public function test_regrade(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $other = \qtype_annotate_test_helper::create('sql', ['gradingmethod' => 'f1']);
        $this->assertNull($question->validate_can_regrade_with_other_version($other));
        $this->assertNotNull($question->validate_can_regrade_with_other_version(\qtype_annotate_test_helper::create('lines')));

        // Highlights hold tag numbers: a new name is fine, another order is not.
        $other->annotatetags[1]['label'] = 'Safety';
        $this->assertNull($question->validate_can_regrade_with_other_version($other));
        $other->annotatetags = [1 => $question->annotatetags[2], 2 => $question->annotatetags[1]];
        $this->assertNotNull($question->validate_can_regrade_with_other_version($other));
    }
}
