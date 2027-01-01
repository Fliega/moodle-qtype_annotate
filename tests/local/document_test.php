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
 * Tests for the text classes.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\document::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\markup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\position_map::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\syntax::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\variants::class)]
/**
 * Tests for splitting, trimming, markup, variants and syntax colours.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\document
 * @covers     \qtype_annotate\local\markup
 * @covers     \qtype_annotate\local\position_map
 * @covers     \qtype_annotate\local\syntax
 * @covers     \qtype_annotate\local\variants
 */
final class document_test extends \basic_testcase {
    /**
     * Unit texts of a document.
     *
     * @param document $document Document.
     * @return string[]
     */
    private static function texts(document $document): array {
        return array_column($document->units(), 'text');
    }

    /**
     * Each granularity splits the text its own way.
     */
    public function test_split(): void {
        $text = "Größe = \$a[0];\n\nما هذا؟";
        $tokens = new document($text, document::TOKEN);
        $this->assertSame(['Größe', '=', '$', 'a', '[', '0', ']', ';', 'ما', 'هذا', '؟'], self::texts($tokens));
        $lines = new document($text, document::LINE);
        $this->assertSame(['Größe = $a[0];', '', 'ما هذا؟'], self::texts($lines));
        $this->assertTrue($lines->is_blank(1));
        $this->assertSame([16, 23], $lines->characters(2, 2));
        $characters = new document("a\u{1F41E}b", document::CHAR);
        $this->assertSame(['a', "\u{1F41E}", 'b'], self::texts($characters));
    }

    /**
     * Unit and character ranges convert into each other.
     */
    public function test_ranges(): void {
        $document = new document('one, two  three', document::TOKEN);
        $this->assertSame([5, 15], $document->characters(2, 3));
        $this->assertSame([2, 3], $document->units_in(5, 15));
        $this->assertSame([0, 0], $document->units_in(1, 2));
        $this->assertNull($document->units_in(4, 5));
        $this->assertSame('two  three', $document->text_between(2, 3));
    }

    /**
     * Blank units and forgiven punctuation are trimmed, a range of only punctuation is kept.
     */
    public function test_trim(): void {
        $yes = fn(): bool => true;
        $characters = new document('  ab. ', document::CHAR);
        $this->assertSame([2, 4], $characters->trim(0, 5));
        $this->assertSame([2, 3], $characters->trim(0, 5, $yes));
        $this->assertNull($characters->trim(0, 1));
        $tokens = new document('end).', document::TOKEN);
        $this->assertSame([0, 0], $tokens->trim(0, 2, $yes));
        $this->assertSame([1, 2], $tokens->trim(1, 2, $yes));
    }

    /**
     * Line endings are unified and byte order marks dropped.
     */
    public function test_normalise(): void {
        $this->assertSame("a\nb\nc", document::normalise("\u{FEFF}a\r\nb\rc\n\n"));
        // The colour codes of a terminal cannot be written to XML. The length stays the same, so marks stay in place.
        $this->assertSame("\t [31mERROR [0m ü", document::normalise("\t\x1B[31mERROR\x1B[0m\x0Cü"));
    }

    /**
     * Markup becomes clean text with spans.
     */
    public function test_markup(): void {
        $markup = new markup('id = [[$x[$y[0]]::SQL Injection::5::Never: a::b]] and [[std::cout::Style::1]]');
        $this->assertSame('id = $x[$y[0]] and std::cout', $markup->map->text());
        $this->assertSame(
            ['from' => 5, 'to' => 14, 'type' => 'target', 'tag' => 'SQL Injection', 'weight' => 5.0, 'feedback' => 'Never: a::b'],
            $markup->spans[0]
        );
        // Without a weight the first separator ends the text, so the rest is tag and feedback.
        $short = new markup('[[text::Tag::Look here]]');
        $this->assertSame('text', $short->map->text());
        $this->assertSame(['Tag', 'Look here'], [$short->spans[0]['tag'], $short->spans[0]['feedback']]);
        $this->assertSame('distractor', (new markup('[[fine::Logic::0]]'))->spans[0]['type']);
    }

    /**
     * Double brackets that are no markup stay as they are.
     */
    public function test_markup_left_alone(): void {
        foreach (['if [[ -f $x ]]; then', '[[nodiscard]] int f();', 'a[b[0]] = 1; [[open::X', '[[::Tag::1]]'] as $text) {
            $markup = new markup($text);
            $this->assertSame($text, $markup->map->text());
            $this->assertSame([], $markup->spans);
        }
    }

    /**
     * Variants are counted, picked and carry ranges along.
     */
    public function test_variants(): void {
        $source = 'x {ab | c} y {1|2|3} if (a || b) { z } {p||q}';
        $variants = new variants($source);
        $this->assertSame(6, $variants->count());
        $this->assertSame('x ab y 1 if (a || b) { z } {p||q}', $variants->pick(1)->text());
        $this->assertSame('x c y 3 if (a || b) { z } {p||q}', $variants->pick(6)->text());
        $this->assertSame($variants->pick(1)->text(), $variants->pick(7)->text());
        $this->assertSame([2, 4], $variants->pick(1)->map(3, 5));
        $this->assertNull($variants->pick(2)->map(3, 5));
        $this->assertSame([4, 5], $variants->pick(2)->map(11, 12));
        $this->assertFalse($variants->always_keeps_one([[3, 5]]));
        $this->assertTrue($variants->always_keeps_one([[3, 5], [8, 9]]));
    }

    /**
     * Syntax colours find the right parts and never fail on plain text.
     */
    public function test_syntax(): void {
        $ranges = syntax::ranges("ü SELECT 'a--b' -- why\n42", 'sql');
        $this->assertSame([[2, 8, 'keyword'], [9, 15, 'string'], [16, 22, 'comment'], [23, 25, 'number']], $ranges);
        $this->assertSame([], syntax::ranges('SELECT', 'plain'));
        foreach (options::LANGUAGE as $language) {
            $this->assertIsArray(syntax::ranges('<a href="x"> # // if 1 </a>', $language));
        }
    }
}
