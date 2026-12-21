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
 * Tests for responses, options and tags.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\config::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\palette::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\response::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\span::class)]
/**
 * Tests for reading responses and cleaning settings.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\config
 * @covers     \qtype_annotate\local\palette
 * @covers     \qtype_annotate\local\response
 * @covers     \qtype_annotate\local\span
 */
final class response_test extends \advanced_testcase {
    /**
     * Valid rows survive a round trip in order of position.
     */
    public function test_round_trip(): void {
        $json = '[{"s":4,"e":5,"t":2,"f":"<b> → ü"},{"s":0,"e":1,"t":0}]';
        $highlights = response::decode($json, 6, 2);
        $this->assertSame('[{"s":0,"e":1,"t":0},{"s":4,"e":5,"t":2,"f":"<b> → ü"}]', response::encode($highlights));
        $this->assertSame('', response::encode([]));
    }

    /**
     * Forged or broken input is dropped.
     */
    public function test_invalid(): void {
        foreach ([null, '', 'x', '5', '{"s":1}', '[[1,2]]', '[{"s":-1,"e":0}]', '[{"s":0,"e":9}]', '[{"s":"0","e":1}]'] as $json) {
            $this->assertSame([], response::decode($json, 6, 2));
        }
        $highlights = response::decode('[{"s":0,"e":2,"t":9},{"s":2,"e":3,"t":1}]', 6, 2);
        $this->assertCount(1, $highlights);
        $this->assertSame(0, $highlights[0]->tag);
    }

    /**
     * The site limit applies.
     */
    public function test_limit(): void {
        $this->resetAfterTest();
        set_config('maxhighlights', 1, 'qtype_annotate');
        $this->assertCount(1, response::decode('[{"s":0,"e":0},{"s":1,"e":1}]', 6, 2));
    }

    /**
     * Grading parameters are limited to sensible values.
     */
    public function test_config(): void {
        $config = config::from_json('{"min_iou":7,"tolerance_tokens":9,"fp_penalty_mode":"x","tag_multiplier":-1}');
        $this->assertSame(1.0, $config->miniou);
        $this->assertSame(2, $config->tolerance);
        $this->assertSame('linear', $config->penaltymode);
        $this->assertSame(0.0, $config->tagmultiplier);
        $this->assertEquals($config, config::from_json($config->to_json()));
        $this->assertEquals(new config(), config::from_json('nonsense'));
    }

    /**
     * Deductions follow the chosen curve.
     */
    public function test_deduction(): void {
        $linear = new config(['fp_penalty' => 0.5]);
        $this->assertSame([0.0, 0.5, 1.5], array_map([$linear, 'deduction'], [0, 1, 3]));
        $rising = new config(['fp_penalty' => 0.5, 'fp_penalty_mode' => 'progressive']);
        $this->assertSame([0.0, 0.0, 0.5, 1.5], array_map([$rising, 'deduction'], [0, 1, 2, 3]));
        $this->assertSame(0.0, (new config(['fp_penalty_mode' => 'none']))->deduction(5));
    }

    /**
     * Tags are cleaned and get a style.
     */
    public function test_tags(): void {
        $tags = palette::clean([['label' => ' A '], ['label' => 'A'], ['label' => ''], 'x', ['label' => 'B', 'color' => 'red;']]);
        $this->assertSame(['A', 'B'], array_column($tags, 'label'));
        $this->assertSame(palette::COLORS[1], $tags[1]['color']);
        $this->assertCount(4, palette::presets());
    }

    /**
     * Corrections are compared as text or as a full regular expression match.
     */
    public function test_fix(): void {
        $text = new span(1, span::TARGET, 0, 0, fix: 'a  b');
        $this->assertTrue($text->accepts_fix(" a b\n"));
        $this->assertFalse($text->accepts_fix('a c'));
        $regex = new span(1, span::TARGET, 0, 0, fix: 'by \d+/\d+|soon', fixregex: true);
        $this->assertTrue($regex->accepts_fix('by 1/2'));
        $this->assertFalse($regex->accepts_fix('not by 1/2'));
        $this->assertTrue((new span(1, span::TARGET, 0, 0))->accepts_fix(''));
    }
}
