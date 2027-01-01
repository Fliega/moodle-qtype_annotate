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
 * Tests for the grading strategies.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

use qtype_annotate\local\config;
use qtype_annotate\local\document;
use qtype_annotate\local\highlight;
use qtype_annotate\local\span;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\base_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\f1_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\hybrid_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\iou_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\kofn_grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\match_result::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\matcher::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\pair::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\grading\strict_grader::class)]
/**
 * Tests for matching and all grading methods.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\grading\base_grader
 * @covers     \qtype_annotate\grading\f1_grader
 * @covers     \qtype_annotate\grading\hybrid_grader
 * @covers     \qtype_annotate\grading\iou_grader
 * @covers     \qtype_annotate\grading\kofn_grader
 * @covers     \qtype_annotate\grading\match_result
 * @covers     \qtype_annotate\grading\matcher
 * @covers     \qtype_annotate\grading\pair
 * @covers     \qtype_annotate\grading\strict_grader
 */
final class grader_test extends \basic_testcase {
    /** @var string Ten words followed by a full stop. */
    private const TEXT = 'a b c d e f g h i j.';

    /**
     * Grades highlights on the sample text.
     *
     * @param string $method Grading method.
     * @param span[] $spans Spans.
     * @param array[] $rows Highlights as start, end, tag and correction.
     * @param array $config Grading parameters.
     * @param string $granularity Granularity mode.
     * @return float
     */
    private function grade(string $method, array $spans, array $rows, array $config = [], string $granularity = 'token'): float {
        $highlights = array_map(fn(array $row): highlight => new highlight(...$row), $rows);
        $config = new config($config);
        $matcher = new matcher(new document(self::TEXT, $granularity), $config, true, true);
        return base_grader::create($method, $matcher, $config)->grade($spans, $highlights);
    }

    /**
     * Matches highlights on the sample text.
     *
     * @param span[] $spans Spans.
     * @param array[] $rows Highlights as start, end and tag.
     * @param array $config Grading parameters.
     * @return match_result
     */
    private function match(array $spans, array $rows, array $config = []): match_result {
        $highlights = array_map(fn(array $row): highlight => new highlight(...$row), $rows);
        $matcher = new matcher(new document(self::TEXT, 'token'), new config($config), true);
        return $matcher->match($spans, $highlights);
    }

    /**
     * Two flaws: b c d e (tag 1, weight 3) and h (tag 2, weight 1).
     *
     * @return span[]
     */
    private static function flaws(): array {
        return [new span(1, 'target', 1, 4, 1, 3.0), new span(2, 'target', 7, 7, 2)];
    }

    /**
     * Cases for the proportional method.
     *
     * @return array[]
     */
    public static function iou_provider(): array {
        return [
            'nothing' => [[], [], 0.0],
            'perfect' => [[[1, 4, 1], [7, 7, 2]], [], 1.0],
            'three of four words' => [[[1, 3, 1]], [], 3 * 0.75 / 4],
            'one word too many' => [[[1, 5, 1]], [], 3 * 0.8 / 4],
            'below the threshold, counts as wrong' => [[[1, 1, 1], [7, 7, 2]], [], (1 - 0.25) / 4],
            'wrong tag' => [[[1, 4, 2]], [], 1.5 / 4],
            'one wrong highlight' => [[[1, 4, 1], [7, 7, 2], [9, 9, 1]], [], 3.75 / 4],
            'whole text' => [[[0, 9, 1]], [], 0.0],
            'whole text with a low threshold matches once' => [[[0, 9, 1]], ['min_iou' => 0.1], 3 * 0.4 / 4],
            'tolerance forgives one word' => [[[1, 5, 1]], ['tolerance_tokens' => 1], 3 / 4],
            'tolerance does not reach a neighbour' => [[[8, 8, 2]], ['tolerance_tokens' => 1, 'fp_penalty_mode' => 'none'], 0.0],
            'fragments with one tag are merged' => [[[1, 2, 1], [3, 4, 1]], [], 3 / 4],
            'fragments with a gap' => [[[1, 1, 1], [3, 4, 1]], [], 3 * 0.75 / 4],
            'never below zero' => [[[0, 0, 1], [5, 5, 1], [6, 6, 1]], ['fp_penalty' => 2], 0.0],
        ];
    }

    /**
     * Proportional grading.
     *
     * @dataProvider iou_provider
     * @param array[] $rows Highlights.
     * @param array $config Grading parameters.
     * @param float $expected Expected fraction.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('iou_provider')]
    public function test_iou(array $rows, array $config, float $expected): void {
        $this->assertEqualsWithDelta($expected, $this->grade('iou', self::flaws(), $rows, $config), 0.000001);
        $this->assertEqualsWithDelta($expected, $this->grade('hybrid', self::flaws(), $rows, $config), 0.000001);
    }

    /**
     * A full stop at the end is ignored unless it is the flaw.
     */
    public function test_punctuation(): void {
        $word = [new span(1, 'target', 9, 9, 1)];
        $this->assertSame(1.0, $this->grade('iou', $word, [[9, 10, 1]]));
        $this->assertSame(0.5, $this->grade('iou', $word, [[9, 10, 1]], ['ignore_punctuation' => false]));
        $stop = [new span(1, 'target', 10, 10, 1)];
        $this->assertSame(1.0, $this->grade('iou', $stop, [[10, 10, 1]]));
        $this->assertSame(0.5, $this->grade('iou', $stop, [[9, 10, 1]]));
    }

    /**
     * White space around a highlight does not count when characters are compared.
     */
    public function test_blank_characters(): void {
        $flaw = [new span(1, 'target', 2, 4, 1)];
        $this->assertSame(1.0, $this->grade('iou', $flaw, [[1, 5, 1]], [], 'char'));
        $this->assertSame(1.0, $this->grade('allornothing', $flaw, [[2, 4, 1], [7, 7, 1]], [], 'char'));
    }

    /**
     * All or nothing accepts no slips.
     */
    public function test_strict(): void {
        $perfect = [[1, 4, 1], [7, 7, 2]];
        $this->assertSame(1.0, $this->grade('allornothing', self::flaws(), $perfect));
        $this->assertSame(0.0, $this->grade('allornothing', self::flaws(), [[1, 4, 1]]));
        $this->assertSame(0.0, $this->grade('allornothing', self::flaws(), [[1, 4, 2], [7, 7, 2]]));
        $this->assertSame(0.0, $this->grade('allornothing', self::flaws(), [[1, 5, 1], [7, 7, 2]]));
        $this->assertSame(0.0, $this->grade('allornothing', self::flaws(), [...$perfect, [9, 9, 1]]));
    }

    /**
     * K of N gives full marks from K on.
     */
    public function test_kofn(): void {
        $spans = [...self::flaws(), new span(3, 'target', 9, 9, 1)];
        $config = ['target_k' => 2];
        $this->assertSame(0.5, $this->grade('kofn', $spans, [[7, 7, 2]], $config));
        $this->assertSame(1.0, $this->grade('kofn', $spans, [[7, 7, 2], [9, 9, 1]], $config));
        $this->assertSame(1.0, $this->grade('kofn', $spans, [[1, 4, 1], [7, 7, 2], [9, 9, 1]], $config));
        $this->assertSame(0.875, $this->grade('kofn', $spans, [[7, 7, 2], [9, 9, 1], [0, 0, 1]], $config));
        $this->assertSame(0.25, $this->grade('kofn', $spans, [[7, 7, 1]], $config));
    }

    /**
     * F1 combines precision and recall over all words.
     */
    public function test_f1(): void {
        $this->assertSame(1.0, $this->grade('f1', self::flaws(), [[1, 4, 1], [7, 7, 2]]));
        // Four of five highlighted words are right, four of five marked words are found.
        $this->assertEqualsWithDelta(0.8, $this->grade('f1', self::flaws(), [[1, 5, 1]]), 0.000001);
        // With the wrong tag each word counts half: precision 0.5, recall 0.4.
        $this->assertEqualsWithDelta(0.4 / 0.9, $this->grade('f1', self::flaws(), [[1, 4, 2]]), 0.000001);
        $this->assertSame(0.0, $this->grade('f1', self::flaws(), []));
        $this->assertSame(0.0, $this->grade('f1', self::flaws(), [[9, 9, 1]]));
    }

    /**
     * The overall method forgives a full stop at the end, as the other methods do.
     */
    public function test_f1_punctuation(): void {
        $last = [new span(1, 'target', 9, 9, 1)];
        $this->assertSame(1.0, $this->grade('f1', $last, [[9, 10, 1]]));
        $this->assertSame(1.0, $this->grade('f1', [new span(1, 'target', 9, 10, 1)], [[9, 10, 1]]));
        $strict = ['ignore_punctuation' => false];
        $this->assertEqualsWithDelta(2 / 3, $this->grade('f1', $last, [[9, 10, 1]], $strict), 0.000001);
        // A full stop that is the flaw itself counts.
        $stop = [new span(1, 'target', 10, 10, 1)];
        $this->assertSame(1.0, $this->grade('f1', $stop, [[10, 10, 1]]));
        $this->assertEqualsWithDelta(2 / 3, $this->grade('f1', $stop, [[9, 10, 1]]), 0.000001);
    }

    /**
     * Alternatives count once and never as mistakes.
     */
    public function test_groups(): void {
        $spans = [new span(1, 'target', 1, 1, 1, 1.0, 1), new span(2, 'target', 4, 4, 1, 1.0, 1)];
        $this->assertSame(1.0, $this->grade('iou', $spans, [[1, 1, 1]]));
        $this->assertSame(1.0, $this->grade('iou', $spans, [[4, 4, 1]]));
        foreach (['iou', 'allornothing', 'f1'] as $method) {
            $this->assertSame(1.0, $this->grade($method, $spans, [[1, 1, 1], [4, 4, 1]]), $method);
        }
        $match = $this->match($spans, [[1, 1, 1], [4, 4, 1]]);
        $this->assertSame([match_result::RIGHT, match_result::SPARE], $match->states);
        $this->assertSame(1.0, $match->total_weight());
    }

    /**
     * Wrong corrections cost their share.
     */
    public function test_fixes(): void {
        $spans = [new span(1, 'target', 1, 1, 1, 1.0, 0, 'z')];
        $this->assertSame(1.0, $this->grade('iou', $spans, [[1, 1, 1, 'z']]));
        $this->assertSame(0.5, $this->grade('iou', $spans, [[1, 1, 1, 'y']]));
        $this->assertSame(0.25, $this->grade('iou', $spans, [[1, 1, 2, 'y']]));
    }

    /**
     * Every highlight gets the right state.
     */
    public function test_states(): void {
        $spans = [...self::flaws(), new span(3, 'distractor', 9, 9)];
        $match = $this->match($spans, [[0, 0, 1], [1, 1, 1], [7, 7, 1], [9, 9, 1]]);
        $expected = [match_result::WRONG, match_result::NEAR, match_result::PARTIAL, match_result::DECOY];
        $this->assertSame($expected, $match->states);
        $this->assertSame(3, $match->wrong());
        $this->assertSame(['s1'], array_keys($match->missed()));
        $this->assertSame(0, $match->exact());
        $this->assertSame(3, $match->related[3]->number);
    }

    /**
     * The best pairs are matched first, whatever the order.
     */
    public function test_greedy(): void {
        $spans = [new span(1, 'target', 1, 3, 1), new span(2, 'target', 3, 6, 1)];
        $match = $this->match($spans, [[1, 2, 1], [3, 6, 1]]);
        $this->assertSame([0], $match->pairs['s1']->highlights);
        $this->assertSame([1], $match->pairs['s2']->highlights);
    }
}
