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
 * Tests for reading and writing files.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local\transfer;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\transfer\flaw_file::class)]
/**
 * Tests for reading and writing files.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\local\transfer\flaw_file
 */
final class flaw_file_test extends \advanced_testcase {
    /**
     * Values of a row with the given ones filled in.
     *
     * @param string[] $values Values by field name.
     * @return string[]
     */
    private static function row(array $values): array {
        return $values + array_fill_keys(flaw_file::FIELDS, '');
    }

    /**
     * All separators, column orders and line endings are read, and row numbers match a spreadsheet.
     */
    public function test_read_csv(): void {
        $expected = [2 => self::row(['text' => "a\nb", 'tag' => 'Élan, x']), 4 => self::row(['text' => 'c'])];
        foreach ([',', ';', "\t"] as $separator) {
            $csv = "\u{FEFF}Tag{$separator} TEXT {$separator}other\r\n\"Élan, x\"{$separator}\"a\r\nb\"{$separator}1\r\n\r\n"
                . "{$separator}c\r\n";
            $this->assertEquals($expected, flaw_file::read($csv));
        }
        $this->assertEquals([2 => self::row(['text' => 'a, b'])], flaw_file::read("text\na, b"));
    }

    /**
     * JSON may be a list or an object with a list.
     */
    public function test_read_json(): void {
        $expected = [1 => self::row(['text' => '=a', 'weight' => '0.5', 'regex' => '1', 'line' => '3'])];
        $list = '[{"text": "=a", "weight": 0.5, "regex": true, "line": 3, "tag": null}]';
        $this->assertEquals($expected, flaw_file::read($list));
        $this->assertEquals($expected, flaw_file::read('{"flaws": ' . $list . '}'));
    }

    /**
     * Files that cannot be read.
     *
     * @return array[]
     */
    public static function broken_provider(): array {
        return [
            'too large' => [str_repeat('a', flaw_file::MAX_BYTES + 1), 'error_importsize'],
            'Latin 1' => ["text,tag\ncaf\xE9,x", 'error_importencoding'],
            'UTF-16' => ["\xFF\xFEt\0e\0x\0t\0", 'error_importencoding'],
            'empty' => ['', 'error_importheader'],
            'no text column' => ["word,tag\na,b", 'error_importheader'],
            'no rows' => ["text,tag\n,\n", 'error_importempty'],
            'too many rows' => ["text,tag\n" . str_repeat("a,b\n", flaw_file::MAX_ROWS + 1), 'error_importrows'],
            'broken JSON' => ['[{"text": "a"', 'error_importjson'],
            'JSON without a list' => ['{"text": "a"}', 'error_importjson'],
            'JSON with plain values' => ['["a"]', 'error_importjson'],
            'JSON with nested values' => ['[{"text": ["a"]}]', 'error_importjson'],
        ];
    }

    /**
     * Unusable files are refused with a message of their own.
     *
     * @dataProvider broken_provider
     * @param string $bytes Content.
     * @param string $error Expected error code.
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('broken_provider')]
    public function test_broken_files(string $bytes, string $error): void {
        try {
            flaw_file::read($bytes);
            $this->fail('The file should have been refused.');
        } catch (\moodle_exception $e) {
            $this->assertSame($error, $e->errorcode);
        }
    }

    /**
     * No cell starts like a formula, and the protection is removed again.
     */
    public function test_formulas(): void {
        $texts = ['=1+1', '+1', '-1', '@SUM(A1)', "\t=1", "'=1", "''=1", "'quoted'", 'a=1', "it's"];
        $rows = array_map(fn(string $text): array => self::row(['text' => $text, 'feedback' => $text]), $texts);
        $csv = flaw_file::write($rows, flaw_file::CSV);
        $this->assertStringStartsWith("\u{FEFF}text,", $csv);
        $this->assertDoesNotMatchRegularExpression('/(^|,)"?[=+\-@\t]/m', $csv);
        $this->assertSame($texts, array_column(flaw_file::read($csv), 'text'));
        $this->assertSame($texts, array_column(flaw_file::read($csv), 'feedback'));
        $json = flaw_file::write($rows, flaw_file::JSON);
        $this->assertSame($texts, array_column(flaw_file::read($json), 'text'));
    }
}
