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
 * Tests for matching imported flaws with a text, and for exporting them.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local\transfer;

use qtype_annotate\local\document;
use qtype_annotate\local\palette;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\transfer\flaw_exporter::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\transfer\flaw_importer::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\transfer\text_locator::class)]
/**
 * Tests for matching imported flaws with a text, and for exporting them.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\transfer\flaw_exporter
 * @covers     \qtype_annotate\local\transfer\flaw_importer
 * @covers     \qtype_annotate\local\transfer\text_locator
 */
final class flaw_importer_test extends \advanced_testcase {
    /** @var string Source text. "is" also hides inside "this". */
    private const SOURCE = "this is é is\nit is = \$x;\n\n= done";

    /**
     * Checks rows against the source text.
     *
     * @param string[][] $rows Values by field name.
     * @param array $spans Spans of the question.
     * @param string[] $labels Tags of the question.
     * @param string $granularity Granularity mode.
     * @return array Results and spans.
     */
    private function import(array $rows, array $spans = [], array $labels = [], string $granularity = 'token'): array {
        $tags = array_map(fn(string $label): array => ['label' => $label], $labels);
        $importer = new flaw_importer(new document(self::SOURCE, $granularity), $spans, $tags);
        $rows = array_map(fn(array $row): array => $row + array_fill_keys(flaw_file::FIELDS, ''), $rows);
        return [$importer->check($rows), $importer->spans()];
    }

    /**
     * Rows with a text, line and occurrence, and what they lead to.
     *
     * @return array[]
     */
    public static function place_provider(): array {
        return [
            'unique' => ['é', '', '', 'token', 'matched', [8, 9]],
            'surrounding space' => [' é ', '', '', 'token', 'matched', [8, 9]],
            'several' => ['is', '', '', 'token', 'ambiguous', null],
            'several on the line' => ['is', '1', '', 'token', 'ambiguous', null],
            'one on the line' => ['is', '2', '', 'token', 'matched', [16, 18]],
            'occurrence in the text' => ['is', '', '3', 'token', 'matched', [16, 18]],
            'occurrence on the line' => ['is', '1', '2', 'token', 'matched', [10, 12]],
            'occurrence too high' => ['is', '1', '3', 'token', 'notfound', null],
            'wrong line' => ['é', '2', '', 'token', 'notfound', null],
            'part of a word' => ['thi', '', '', 'token', 'notfound', null],
            'part of a word by characters' => ['thi', '', '', 'char', 'matched', [0, 3]],
            'across lines' => ["is\nit", '', '', 'token', 'matched', [10, 15]],
            'whole line' => ['= done', '', '', 'line', 'matched', [26, 32]],
            'part of a line' => ['done', '', '', 'line', 'matched', [26, 32]],
            'twice on one line' => ['is', '1', '', 'line', 'matched', [0, 12]],
            'bad line' => ['é', 'x', '', 'token', 'invalid', null],
            'bad occurrence' => ['é', '', '0', 'token', 'invalid', null],
            'no text' => ['', '1', '', 'token', 'invalid', null],
        ];
    }

    /**
     * A row is matched only when its place is clear.
     *
     * @dataProvider place_provider
     * @param string $text Text.
     * @param string $line Line.
     * @param string $occurrence Occurrence.
     * @param string $granularity Granularity mode.
     * @param string $status Expected status.
     * @param int[]|null $range Expected character range.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('place_provider')]
    public function test_places(
        string $text,
        string $line,
        string $occurrence,
        string $granularity,
        string $status,
        ?array $range
    ): void {
        [$rows, $spans] = $this->import([compact('text', 'line', 'occurrence')], [], [], $granularity);
        $this->assertSame($status, $rows[0]['status']);
        $this->assertSame($status === 'matched', $rows[0]['notes'] === []);
        $this->assertSame($range ? [$range] : [], array_map(fn(array $span): array => [$span['from'], $span['to']], $spans));
    }

    /**
     * Values and whether they make sense.
     *
     * @return array[]
     */
    public static function value_provider(): array {
        return [
            'defaults' => [[], ['type' => 'target', 'weight' => 1.0, 'group' => 0, 'fixregex' => false]],
            'decimal comma' => [['weight' => '0,5'], ['weight' => 0.5]],
            'weight 0' => [['weight' => '0'], ['type' => 'distractor', 'weight' => 0]],
            'decoy' => [
                ['type' => 'Decoy', 'weight' => '3', 'group' => '2'],
                ['type' => 'distractor', 'weight' => 0, 'group' => 0],
            ],
            'stored type' => [['type' => 'target', 'group' => '2'], ['type' => 'target', 'group' => 2]],
            'expression' => [['correction' => 'a|b', 'regex' => 'yes'], ['fix' => 'a|b', 'fixregex' => true]],
            'flaw without weight' => [['type' => 'flaw', 'weight' => '0'], null],
            'heavy' => [['weight' => '1001'], null],
            'negative' => [['weight' => '-1'], null],
            'unknown type' => [['type' => 'bug'], null],
            'unknown answer' => [['regex' => 'maybe'], null],
            'bad group' => [['group' => '1.5'], null],
            'bad expression' => [['correction' => '(', 'regex' => '1'], null],
        ];
    }

    /**
     * Values are read or refused.
     *
     * @dataProvider value_provider
     * @param string[] $row Values by field name.
     * @param array|null $expected Expected values of the span, null when the row is refused.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('value_provider')]
    public function test_values(array $row, ?array $expected): void {
        [$rows, $spans] = $this->import([['text' => 'é'] + $row]);
        if ($expected === null) {
            $this->assertSame('invalid', $rows[0]['status']);
            $this->assertNotEmpty($rows[0]['notes'][0]);
            $this->assertSame([], $spans);
            return;
        }
        $this->assertSame('matched', $rows[0]['status']);
        $this->assertEquals($expected, array_intersect_key($spans[0], $expected));
    }

    /**
     * Marked flaws stay, and overlaps, shared groups and new tags are pointed out.
     */
    public function test_notes(): void {
        $marked = [['from' => 5, 'to' => 7, 'type' => 'target', 'tag' => 'Logic', 'group' => 2]];
        [$rows, $spans] = $this->import([
            ['text' => 'is', 'occurrence' => '1', 'tag' => 'Logic'],
            ['text' => 'is é', 'tag' => 'logic'],
            ['text' => 'done', 'tag' => 'New', 'group' => '2'],
            ['text' => 'it', 'tag' => 'new'],
        ], $marked, ['Logic']);
        $this->assertSame(['exists', 'matched', 'matched', 'matched'], array_column($rows, 'status'));
        $this->assertSame([get_string('import_overlap', 'qtype_annotate')], $rows[1]['notes']);
        $this->assertSame([
            get_string('import_newtag', 'qtype_annotate', 'New'),
            get_string('import_joinsgroup', 'qtype_annotate', 2),
        ], $rows[2]['notes']);
        $this->assertSame([], $rows[3]['notes']);
        $this->assertSame(['Logic', 'New', 'New'], array_column($spans, 'tag'));
        $this->assertSame([1, 1, 4, 2], array_column($rows, 'line'));
    }

    /**
     * A question cannot get more tags than it may have.
     */
    public function test_too_many_tags(): void {
        $labels = array_map(fn(int $number): string => "T$number", range(1, palette::MAX_TAGS));
        [$rows, $spans] = $this->import([['text' => 'é', 'tag' => 'New'], ['text' => 'it', 'tag' => 't1']], [], $labels);
        $this->assertSame(['invalid', 'matched'], array_column($rows, 'status'));
        $this->assertSame(['T1'], array_column($spans, 'tag'));
    }

    /**
     * Combinations of granularity and format.
     *
     * @return array[]
     */
    public static function round_trip_provider(): array {
        $cases = [];
        foreach (['token', 'line', 'char'] as $granularity) {
            foreach ([flaw_file::CSV, flaw_file::JSON] as $format) {
                $cases["$granularity $format"] = [$granularity, $format];
            }
        }
        return $cases;
    }

    /**
     * Exported flaws come back unchanged.
     *
     * @dataProvider round_trip_provider
     * @param string $granularity Granularity mode.
     * @param string $format File format.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('round_trip_provider')]
    public function test_round_trip(string $granularity, string $format): void {
        $document = new document(self::SOURCE, $granularity);
        $common = ['tag' => 'Logic', 'group' => 0, 'fix' => '', 'fixregex' => false, 'feedback' => ''];
        $spans = [
            ['type' => 'target', 'weight' => 1.0, 'group' => 3] + $common,
            ['type' => 'target', 'weight' => 0.25, 'group' => 3, 'fix' => '=|-', 'fixregex' => true] + $common,
            ['type' => 'distractor', 'weight' => 0, 'tag' => '', 'feedback' => "=1; \"fine\",\nreally"] + $common,
        ];
        // The second "is" of line 1, a range that starts with a formula sign, and the last line.
        foreach ([[10, 12], [19, 24], [26, 32]] as $index => [$from, $to]) {
            [$from, $to] = $document->characters(...$document->units_in($from, $to));
            $spans[$index] = ['from' => $from, 'to' => $to] + $spans[$index];
        }
        $file = flaw_file::write(flaw_exporter::rows($document, $spans), $format);
        $importer = new flaw_importer($document, [], [['label' => 'Logic']]);
        $rows = $importer->check(flaw_file::read($file));
        $this->assertSame(['matched', 'matched', 'matched'], array_column($rows, 'status'));
        $this->assertEquals($spans, $importer->spans());
        // Importing into the same question adds nothing.
        $importer = new flaw_importer($document, $spans, []);
        $this->assertSame(['exists', 'exists', 'exists'], array_column($importer->check(flaw_file::read($file)), 'status'));
        $this->assertSame([], $importer->spans());
    }

    /**
     * Ranges that no longer touch the text are left out.
     */
    public function test_export_skips_lost_spans(): void {
        $spans = [['from' => 900, 'to' => 901], ['from' => 'x', 'to' => 2], 'nonsense'];
        $this->assertSame([], flaw_exporter::rows(new document(self::SOURCE, 'token'), $spans));
        $this->assertSame([], flaw_exporter::rows(new document(self::SOURCE, 'token'), null));
    }
}
