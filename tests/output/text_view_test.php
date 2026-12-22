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
 * Tests for the HTML of source texts.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\output;

use qtype_annotate\local\document;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\text_view::class)]
/**
 * Tests for the HTML of source texts.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\output\text_view
 */
final class text_view_test extends \basic_testcase {
    /** @var string Sample with two lines, syntax colours and characters outside ASCII. */
    private const SOURCE = "SELECT name FROM users -- naïve\nWHERE id = 'x' AND n = 42;";

    /**
     * Visible text of rendered HTML, one line per line element.
     *
     * @param string $html HTML.
     * @return string
     */
    private static function visible(string $html): string {
        preg_match_all('~<span class="qtann-code">(.*?)</span></div>~s', $html, $lines);
        return implode("\n", array_map(fn($line) => html_entity_decode(strip_tags($line), ENT_QUOTES, 'UTF-8'), $lines[1]));
    }

    /**
     * Provides the granularity modes.
     *
     * @return array
     */
    public static function granularity_provider(): array {
        return [
            'token' => [document::TOKEN],
            'char' => [document::CHAR],
            'line' => [document::LINE],
        ];
    }

    /**
     * The compact form shows the same text and the same marks with fewer elements.
     *
     * @dataProvider granularity_provider
     * @param string $granularity Granularity mode.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('granularity_provider')]
    public function test_compact_keeps_text_and_marks(string $granularity): void {
        $document = new document(self::SOURCE, $granularity);
        $last = $document->count() - 1;
        $marks = [new mark(0, min(1, $last - 1), 'right', '✓', '', '', 1), new mark(1, $last, 'wrong', '✗', '', '', 2)];
        $view = new text_view($document, 'sql');
        $full = $view->render($marks);
        $compact = $view->render($marks, true);

        $this->assertSame(self::SOURCE, self::visible($full));
        $this->assertSame(self::SOURCE, self::visible($compact));
        $this->assertStringNotContainsString('data-i=', $compact);
        $this->assertStringContainsString('qtann-keyword', $compact);
        $this->assertLessThan(strlen($full), strlen($compact));
        // The first mark wins where both cover a unit, and each mark keeps its number for the list.
        $this->assertSame(1, substr_count($compact, 'data-mark="1"'));
        $this->assertSame(1, substr_count($compact, 'data-badge="✓"'));
        $this->assertSame(1, substr_count($compact, 'data-badge="✗"'));
        $this->assertSame(2, substr_count($compact, 'qtann-first'));
        $this->assertSame(2, substr_count($compact, 'qtann-last'));
    }

    /**
     * A mark over two lines is cut at the line break, with its ends only on the outer pieces.
     */
    public function test_compact_mark_over_lines(): void {
        $document = new document("ab\ncd", document::CHAR);
        $html = (new text_view($document, 'plain'))->render([new mark(1, 3, 'tag', 'Logic', '#0072b2', 'dashed', 4)], true);

        $this->assertSame(2, substr_count($html, 'class="qtann-line"'));
        $this->assertSame(2, substr_count($html, 'data-mark="4"'));
        $this->assertSame(1, substr_count($html, 'qtann-first'));
        $this->assertSame(1, substr_count($html, 'data-badge="Logic"'));
        $this->assertStringContainsString('qtann-p-dashed', $html);
        $this->assertStringContainsString('--qtann-tag: #0072b2', $html);
        $this->assertMatchesRegularExpression('~>a<span class="qtann-u [^"]*qtann-first[^"]*"[^>]*>b</span>~', $html);
        $this->assertMatchesRegularExpression('~<span class="qtann-u [^"]*qtann-last[^"]*"[^>]*>c</span>d~', $html);
    }

    /**
     * Text without marks is plain text in the compact form.
     */
    public function test_compact_without_marks(): void {
        $document = new document("x < y\n\nz", document::TOKEN);
        $html = (new text_view($document, 'plain'))->render([], true);

        $this->assertSame("x < y\n\nz", self::visible($html));
        $this->assertStringNotContainsString('qtann-u', $html);
        $this->assertStringContainsString('x &lt; y', $html);
    }
}
