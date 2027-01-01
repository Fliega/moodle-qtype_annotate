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

use qtype_annotate\local\transfer\flaw_file;
use qtype_annotate\output\missed_flaws_page;
use qtype_annotate\output\wrong_highlights_page;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\wrong_highlights::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\mistake_count::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\report\heat_map::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\wrong_highlights_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\missed_flaws_page::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\transfer\flaw_file::class)]
/**
 * Tests for the report of wrong highlights and the downloads of both views.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\report\wrong_highlights
 * @covers     \qtype_annotate\local\report\mistake_count
 * @covers     \qtype_annotate\local\report\heat_map
 * @covers     \qtype_annotate\output\wrong_highlights_page
 * @covers     \qtype_annotate\output\missed_flaws_page
 * @covers     \qtype_annotate\local\transfer\flaw_file
 */
final class wrong_highlights_test extends \advanced_testcase {
    /** @var string Finds both flaws of the SQL sample. */
    private const PERFECT = '[{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2}]';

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
        $this->quiz = $this->getDataGenerator()->create_module('quiz', [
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
     * @param array $overrides Other values.
     */
    private function add_question(string $which, array $overrides = []): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $context = \context_module::instance($this->quiz->cmid);
        $category = $generator->create_question_category(['contextid' => $context->id]);
        $question = $generator->create_question('annotate', $which, ['category' => $category->id] + $overrides);
        quiz_add_quiz_question($question->id, $this->quiz);
    }

    /**
     * Attempts the quiz as a new student named Zelda.
     *
     * @param string $answer Answer to the first slot.
     * @param int $variant Variant of the first slot, 0 for any.
     */
    private function attempt(string $answer, int $variant = 0): void {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Zelda']);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $this->setUser($user);
        $attempt = $generator->create_attempt($this->quiz->id, $user->id, [], $variant ? [1 => $variant] : []);
        $generator->submit_responses($attempt->id, [1 => $answer], false, true);
        $this->setAdminUser();
    }

    /**
     * Reads the quiz into a new counter of wrong highlights.
     *
     * @return array Reader and counter.
     */
    private function read(): array {
        $reader = new answer_reader((int)$this->quiz->id);
        $counter = new wrong_highlights();
        $reader->read($counter);
        return [$reader, $counter];
    }

    /**
     * Reads counts as arrays of kind, text, line, hits, answers and tags.
     *
     * @param mistake_count[] $counts Counts.
     * @return array[]
     */
    private static function summary(array $counts): array {
        $summary = [];
        foreach ($counts as $count) {
            $summary[] = [$count->kind, $count->text, $count->line, $count->hits, $count->answers, $count->sorted_tags()];
        }
        return $summary;
    }

    /**
     * Counts decoys, places without a flaw and near misses, once per answer, with the tags chosen.
     */
    public function test_counts(): void {
        $this->add_question('sql');
        $this->attempt('[{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2},{"s":3,"e":3,"t":1},{"s":14,"e":14,"t":2}]');
        $this->attempt('[{"s":7,"e":8,"t":1},{"s":3,"e":3,"t":2}]');
        $this->attempt('[{"s":14,"e":14,"t":2}]');
        $this->attempt('[{"s":4,"e":8,"t":1}]');
        $this->attempt(self::PERFECT);
        $this->attempt('');
        [$reader, $report] = $this->read();
        $this->assertSame([5, 1], [$reader->answers, $reader->blank]);
        $this->assertSame([['decoy', 'COMMIT', 3, 2, 5, ['Logic' => 2]]], self::summary($report->decoys()));
        $this->assertSame([
            ['wrong', 'users', 1, 2, 5, ['Logic' => 1, 'Security' => 1]],
            ['near', 'WHERE id = $user_id', 1, 1, 5, ['Security' => 1]],
        ], self::summary($report->places()));

        [$map] = $report->maps();
        $this->assertSame(5, $map->answers);
        $this->assertSame([[3, 3, 2], [4, 8, 1], [14, 14, 2]], $map->runs());
        $this->assertSame(2, $map->peak());
        $this->assertSame(1, $report->variants($map->questionid));

        // Reading again starts from zero.
        $reader->read($report);
        $this->assertSame(2, $report->decoys()[0]->hits);
    }

    /**
     * Tags may be numbers, as in a list of errors by their number.
     */
    public function test_tags_that_are_numbers(): void {
        global $PAGE;
        $this->add_question('sql', ['sourcecontent' => 'one [[two::12::1]] three [[four::7::0]]']);
        $this->attempt('[{"s":0,"e":0,"t":1},{"s":3,"e":3,"t":2}]');
        [$reader, $report] = $this->read();
        $page = new wrong_highlights_page($reader, $report);
        $tables = $page->export_for_template($PAGE->get_renderer('core'))['tables'];
        $this->assertEquals([['label' => '7', 'count' => 1]], $tables[0]['rows'][0]['tags']);
        $this->assertEquals([['label' => '12', 'count' => 1]], $tables[1]['rows'][0]['tags']);
        $this->assertSame(['7 (1)', '12 (1)'], array_column($page->csv()[1], 6));
    }

    /**
     * Places are counted apart for each variant, decoys and texts too.
     */
    public function test_variants(): void {
        global $PAGE;
        $this->add_question('variants');
        $this->attempt('[{"s":3,"e":3,"t":1}]', 1);
        $this->attempt('[{"s":3,"e":3,"t":1}]', 2);
        $this->attempt('[{"s":3,"e":3,"t":1}]', 2);
        [, $report] = $this->read();
        $places = $report->places();
        $this->assertSame([[2, 2, 2], [1, 1, 1]], array_map(
            fn(mistake_count $count): array => [$count->variant, $count->hits, $count->answers],
            $places
        ));
        $this->assertSame(['school', 'school'], array_column(self::summary($places), 1));
        $this->assertCount(2, $report->maps());
        $this->assertSame(2, $report->variants($places[0]->questionid));

        $data = (new wrong_highlights_page(...$this->read()))->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame([2, 1], array_column($data['tables'][0]['rows'], 'variant'));
        $this->assertSame([2, 1], array_column($data['maps'], 'variant'));
    }

    /**
     * Teacher previews are left out.
     */
    public function test_previews(): void {
        global $DB;
        $this->add_question('sql');
        $this->attempt('[{"s":14,"e":14,"t":2}]');
        $DB->set_field('quiz_attempts', 'preview', 1, ['quiz' => $this->quiz->id]);
        [$reader, $report] = $this->read();
        $this->assertSame([0, [], [], []], [$reader->answers, $report->decoys(), $report->places(), $report->maps()]);
    }

    /**
     * The page shades every marked part with a number, and says when nothing went wrong.
     */
    public function test_page(): void {
        global $PAGE;
        $this->add_question('sql');
        $PAGE->set_url('/question/type/annotate/report.php');
        $output = $PAGE->get_renderer('core');
        $this->attempt(self::PERFECT);
        $data = (new wrong_highlights_page(...$this->read()))->export_for_template($output);
        $this->assertSame([false, false], [$data['hastables'], $data['hasmaps']]);
        $html = $output->render_from_template('qtype_annotate/wrong_highlights', $data);
        $this->assertStringContainsString(get_string('report_nowrong', 'qtype_annotate'), $html);

        $this->attempt('[{"s":3,"e":3,"t":1},{"s":14,"e":14,"t":2}]');
        $this->attempt('[{"s":3,"e":3,"t":1}]');
        $data = (new wrong_highlights_page(...$this->read()))->export_for_template($output);
        $this->assertSame(['decoys', 'places'], array_column($data['tables'], 'region'));
        $place = $data['tables'][1]['rows'][0];
        $this->assertSame([2, 3, 67], [$place['count'], $place['total'], $place['percent']]);
        $this->assertSame([['label' => 'Security', 'count' => 2]], $place['tags']);
        $html = $output->render_from_template('qtype_annotate/wrong_highlights', $data);
        $this->assertSame(['heat4' => '2', 'heat2' => '1'], self::badges($html));
        $this->assertStringNotContainsString('Zelda', $html);
    }

    /**
     * Badges of the shaded parts of a heat map.
     *
     * @param string $html Rendered page.
     * @return string[] Badge by shade.
     */
    private static function badges(string $html): array {
        $badges = [];
        preg_match_all('/<span [^>]*data-badge="[^"]*"[^>]*>/', $html, $matches);
        foreach ($matches[0] as $tag) {
            preg_match('/qtann-is-(heat\d)/', $tag, $shade);
            preg_match('/data-badge="([^"]*)"/', $tag, $badge);
            $badges[$shade[1]] = $badge[1];
        }
        return $badges;
    }

    /**
     * Both views download as CSV without names and with cells no spreadsheet runs.
     */
    public function test_csv(): void {
        $this->add_question('sql');
        $this->attempt('[{"s":6,"e":6,"t":1},{"s":14,"e":14,"t":2}]');
        [$header, $rows] = (new wrong_highlights_page(...$this->read()))->csv();
        $this->assertCount(9, $header);
        $this->assertSame(['Decoy', 'Query review', 1, '', 3, 'COMMIT', 'Logic (1)', 1, 1], $rows[0]);
        $this->assertSame('=', $rows[1][5]);
        $csv = flaw_file::csv($header, $rows);
        $this->assertStringStartsWith("\u{FEFF}", $csv);
        $this->assertStringContainsString(",'=,", $csv);
        $this->assertStringNotContainsString('Zelda', $csv);

        $reader = new answer_reader((int)$this->quiz->id);
        $counter = new missed_flaws();
        $reader->read($counter);
        [$header, $rows] = (new missed_flaws_page($reader, $counter))->csv();
        $this->assertCount(9, $header);
        $this->assertSame(['Query review', 1, 1, '$user_id', 'Security', 1, 1, 0, 0], $rows[0]);
    }
}
