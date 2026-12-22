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

use qtype_annotate\event\report_viewed;
use qtype_annotate\output\missed_flaws_page;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/type/annotate/lib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\answer_reader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\flaw_count::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\missed_flaws::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\quiz_finder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\missed_flaws_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\event\report_viewed::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('qtype_annotate_extend_navigation_course')]
/**
 * Tests for the report of missed flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\report\answer_reader
 * @covers     \qtype_annotate\local\report\flaw_count
 * @covers     \qtype_annotate\local\report\missed_flaws
 * @covers     \qtype_annotate\local\report\quiz_finder
 * @covers     \qtype_annotate\output\missed_flaws_page
 * @covers     \qtype_annotate\event\report_viewed
 * @covers     ::qtype_annotate_extend_navigation_course
 */
final class missed_flaws_test extends \advanced_testcase {
    /** @var string Finds both flaws of the SQL sample. */
    private const PERFECT = '[{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2}]';
    /** @var string Finds the first flaw only. */
    private const FIRST = '[{"s":7,"e":8,"t":1}]';
    /** @var string First flaw with the wrong tag. */
    private const WRONGTAG = '[{"s":7,"e":8,"t":2}]';

    /** @var \stdClass Course. */
    private \stdClass $course;
    /** @var \stdClass Quiz. */
    private \stdClass $quiz;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->course = $this->getDataGenerator()->create_course();
        $this->quiz = $this->create_quiz();
    }

    /**
     * Creates an empty quiz.
     *
     * @return \stdClass
     */
    private function create_quiz(): \stdClass {
        return $this->getDataGenerator()->create_module('quiz', [
            'course' => $this->course->id,
            'sumgrades' => 1,
            'grade' => 10,
            'preferredbehaviour' => 'deferredfeedback',
        ]);
    }

    /**
     * Adds a sample question to the quiz.
     *
     * @param string $which Name of the sample.
     * @param array $overrides Form values to change.
     * @return \stdClass Question.
     */
    private function add_question(string $which, array $overrides = []): \stdClass {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $context = \context_module::instance($this->quiz->cmid);
        $category = $generator->create_question_category(['contextid' => $context->id]);
        $question = $generator->create_question('annotate', $which, ['category' => $category->id] + $overrides);
        quiz_add_quiz_question($question->id, $this->quiz);
        return $question;
    }

    /**
     * Attempts the quiz.
     *
     * @param string[] $answers Answers by slot.
     * @param \stdClass|null $user Student, a new one by default.
     * @param int[] $variants Variants by slot.
     * @param bool $finish Whether to submit the attempt.
     * @return \stdClass Student.
     */
    private function attempt(array $answers, ?\stdClass $user = null, array $variants = [], bool $finish = true): \stdClass {
        $user ??= $this->getDataGenerator()->create_and_enrol($this->course);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $this->setUser($user);
        $attempt = $generator->create_attempt($this->quiz->id, $user->id, [], $variants);
        $generator->submit_responses($attempt->id, $answers, false, $finish);
        $this->setAdminUser();
        return $user;
    }

    /**
     * Reads the answers of a quiz into a new counter.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Group id.
     * @return array Reader and counter.
     */
    private static function read(int $quizid, int $groupid = 0): array {
        $reader = new answer_reader($quizid, $groupid);
        $counter = new missed_flaws();
        $reader->read($counter);
        return [$reader, $counter];
    }

    /**
     * Reads the counts as arrays of text, found, partial and missed.
     *
     * @param missed_flaws $report Counted flaws.
     * @return array[]
     */
    private static function summary(missed_flaws $report): array {
        return array_map(
            fn(flaw_count $count): array => [implode('|', $count->texts), $count->found, $count->partial, $count->missed],
            $report->counts()
        );
    }

    /**
     * Counts outcomes, ranks them and leaves blank answers out.
     */
    public function test_counts(): void {
        $this->add_question('sql');
        $this->attempt([1 => self::PERFECT]);
        $this->attempt([1 => self::FIRST]);
        $this->attempt([1 => self::FIRST]);
        $this->attempt([1 => self::WRONGTAG]);
        $this->attempt([1 => '']);
        [$reader, $report] = self::read((int)$this->quiz->id);
        $expected = [['DELETE FROM logs', 1, 0, 3], ['$user_id', 3, 1, 0]];
        $this->assertSame($expected, self::summary($report));
        $this->assertSame([4, 1], [$reader->answers, $reader->blank]);

        // Reading twice must not add up.
        $reader->read($report);
        $this->assertSame($expected, self::summary($report));
        $this->assertSame([4, 1], [$reader->answers, $reader->blank]);
        [$first] = $report->counts();
        $this->assertSame([2, ['Logic'], 4, 0.75], [$first->line, $first->tags, $first->answers(), $first->share(3)]);
    }

    /**
     * Only the last finished attempt of a student counts.
     */
    public function test_attempts(): void {
        $this->add_question('sql');
        $user = $this->attempt([1 => self::FIRST]);
        $this->attempt([1 => self::PERFECT], $user);
        $this->attempt([1 => self::WRONGTAG], $user, [], false);
        $report = self::read((int)$this->quiz->id)[1];
        $this->assertSame([['$user_id', 1, 0, 0], ['DELETE FROM logs', 1, 0, 0]], self::summary($report));
    }

    /**
     * Teacher previews and other quizzes do not count.
     */
    public function test_previews(): void {
        global $DB;
        $this->add_question('sql');
        $this->attempt([1 => self::FIRST]);
        $DB->set_field('quiz_attempts', 'preview', 1, ['quiz' => $this->quiz->id]);
        $this->assertSame([], self::summary(self::read((int)$this->quiz->id)[1]));
        $this->assertSame([], quiz_finder::with_answers(quiz_finder::permitted($this->course)));
        $this->attempt([1 => self::FIRST]);
        $this->assertCount(2, self::summary(self::read((int)$this->quiz->id)[1]));
        $this->assertSame([], self::summary(self::read((int)$this->create_quiz()->id)[1]));
    }

    /**
     * The report can be limited to a group.
     */
    public function test_group(): void {
        $this->add_question('sql');
        $user = $this->attempt([1 => self::PERFECT]);
        $this->attempt([1 => self::FIRST]);
        $group = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $this->getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $user->id]);
        $report = self::read((int)$this->quiz->id, (int)$group->id)[1];
        $this->assertSame([['$user_id', 1, 0, 0], ['DELETE FROM logs', 1, 0, 0]], self::summary($report));
    }

    /**
     * A flaw inside a random alternative counts only for the students who saw it.
     */
    public function test_variants(): void {
        $this->add_question('variants');
        $this->attempt([1 => '[{"s":0,"e":0,"t":1}]'], null, [1 => 1]);
        $this->attempt([1 => '[{"s":5,"e":6,"t":1}]'], null, [1 => 2]);
        $report = self::read((int)$this->quiz->id)[1];
        $this->assertSame([['go', 0, 0, 1], ['he like', 1, 0, 1]], self::summary($report));
    }

    /**
     * Two versions of a question are listed apart.
     */
    public function test_versions(): void {
        global $PAGE;
        $question = $this->add_question('sql', ['name' => 'A & B']);
        $this->attempt([1 => self::FIRST]);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $source = 'SELECT [[everything::Logic::1]] FROM users';
        $generator->update_question($question, null, ['sourcecontent' => $source, 'annotationdata' => '']);
        $this->attempt([1 => '[{"s":0,"e":0,"t":1}]']);
        $page = new missed_flaws_page(...self::read((int)$this->quiz->id));
        $data = $page->export_for_template($PAGE->get_renderer('core'));
        $this->assertCount(3, $data['rows']);
        $versions = array_column($data['rows'], 'version');
        sort($versions);
        $this->assertSame([1, 1, 2], $versions);
        $this->assertSame(['count' => 1, 'total' => 1, 'percent' => 100], $data['rows'][0]['missed']);

        $PAGE->set_url('/question/type/annotate/report.php');
        $html = $PAGE->get_renderer('core')->render_from_template('qtype_annotate/missed_flaws', $data);
        $this->assertStringContainsString('A &amp; B', $html);
        $this->assertStringNotContainsString('&amp;amp;', $html);
    }

    /**
     * Long flaws are shortened and markup in them is escaped.
     */
    public function test_excerpt(): void {
        global $PAGE;
        $source = '[[<b>' . str_repeat('long ', 60) . '</b>::Style::1]] end';
        $this->add_question('sql', ['sourcecontent' => $source]);
        $this->attempt([1 => '[{"s":0,"e":0,"t":1}]']);
        $PAGE->set_url('/question/type/annotate/report.php');
        $output = $PAGE->get_renderer('core');
        $data = (new missed_flaws_page(...self::read((int)$this->quiz->id)))->export_for_template($output);
        $this->assertSame(120, \core_text::strlen($data['rows'][0]['texts'][0]['text']));
        $html = $output->render_from_template('qtype_annotate/missed_flaws', $data);
        $this->assertStringContainsString('&lt;b&gt;', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    /**
     * Only teachers with something to report get the link.
     */
    public function test_navigation(): void {
        $this->add_question('sql');
        $context = \context_course::instance($this->course->id);
        $teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $links = function () use ($context): bool {
            $node = \navigation_node::create('Course');
            $node->add('Reports', null, \navigation_node::TYPE_CONTAINER, null, 'coursereports');
            qtype_annotate_extend_navigation_course($node, $this->course, $context);
            return (bool)$node->get('coursereports')->get('qtype_annotate_report');
        };
        $this->setUser($teacher);
        $this->assertFalse($links());
        $student = $this->attempt([1 => self::FIRST]);
        \cache::make('qtype_annotate', 'reportquizzes')->purge();
        $this->setUser($teacher);
        $this->assertTrue($links());
        $this->setUser($student);
        $this->assertFalse($links());
        $this->assertSame([], quiz_finder::permitted($this->course));
        $this->assertFalse(quiz_finder::has_report($this->course));
    }

    /**
     * Viewing the report is logged.
     */
    public function test_event(): void {
        $context = \context_module::instance($this->quiz->cmid);
        $sink = $this->redirectEvents();
        report_viewed::create(['context' => $context, 'other' => ['groupid' => 0]])->trigger();
        [$event] = $sink->get_events();
        $this->assertSame((int)$this->quiz->cmid, (int)$event->get_url()->get_param('cmid'));
        $this->assertStringContainsString((string)$this->quiz->cmid, $event->get_description());
        $this->assertNotEmpty(report_viewed::get_name());
        $this->assertArrayHasKey('groupid', report_viewed::get_other_mapping());
        $this->expectException(\coding_exception::class);
        report_viewed::create(['context' => $context])->trigger();
    }
}
