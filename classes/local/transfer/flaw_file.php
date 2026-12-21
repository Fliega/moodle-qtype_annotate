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
 * Reads and writes files with flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local\transfer;

/**
 * CSV and JSON files with one flaw per row.
 *
 * Only the format is handled here: every value is a string, and nothing is checked
 * against a question.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class flaw_file {
    /** @var string Comma separated values. */
    public const CSV = 'csv';
    /** @var string JSON. */
    public const JSON = 'json';

    /** @var string[] Columns in the order they are written. Only the first is required. */
    public const FIELDS = ['text', 'occurrence', 'line', 'tag', 'type', 'weight', 'group', 'correction', 'regex', 'feedback'];

    /** @var int Largest file in bytes. */
    public const MAX_BYTES = 524288;

    /** @var int Most rows in a file. */
    public const MAX_ROWS = 500;

    /** @var string Byte order mark, which spreadsheets need to recognise UTF-8. */
    private const BOM = "\u{FEFF}";

    /** @var string Start of a cell that a spreadsheet could run as a formula, with quotes added before. */
    private const FORMULA = "/^'*[=+\\-@\\t\\r]/";

    /**
     * Reads a file. The format is recognised by its content.
     *
     * @param string $bytes Content of the file.
     * @return string[][] Values by field name, numbered like the rows in a spreadsheet or the entries of a JSON list.
     * @throws \moodle_exception When the file cannot be read.
     */
    public static function read(string $bytes): array {
        if (strlen($bytes) > self::MAX_BYTES) {
            throw new \moodle_exception('error_importsize', 'qtype_annotate', '', display_size(self::MAX_BYTES));
        }
        if (!mb_check_encoding($bytes, 'UTF-8') || str_contains($bytes, "\0")) {
            throw new \moodle_exception('error_importencoding', 'qtype_annotate');
        }
        if (str_starts_with($bytes, self::BOM)) {
            $bytes = substr($bytes, strlen(self::BOM));
        }
        $text = str_replace(["\r\n", "\r"], "\n", $bytes);
        $rows = in_array(ltrim($text)[0] ?? '', ['[', '{'], true) ? self::read_json($text) : self::read_csv($text);
        $rows = array_filter($rows, fn(array $row): bool => trim(implode('', $row)) !== '');
        if (!$rows) {
            throw new \moodle_exception('error_importempty', 'qtype_annotate');
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new \moodle_exception('error_importrows', 'qtype_annotate', '', self::MAX_ROWS);
        }
        return $rows;
    }

    /**
     * Writes a file.
     *
     * @param array[] $rows Values by field name.
     * @param string $format One of the class constants.
     * @return string
     */
    public static function write(array $rows, string $format): string {
        if ($format === self::JSON) {
            $flags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;
            return json_encode(['flaws' => $rows], $flags) . "\n";
        }
        $cells = array_map(fn(array $row): array => array_map(fn(string $field): mixed => $row[$field], self::FIELDS), $rows);
        return self::csv(self::FIELDS, $cells);
    }

    /**
     * Writes any table as CSV in the same way, with a byte order mark and protected cells.
     *
     * @param string[] $header Column names.
     * @param array[] $rows Rows of cells.
     * @return string
     */
    public static function csv(array $header, array $rows): string {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, self::BOM);
        fputcsv($stream, $header, ',', '"', '', "\r\n");
        foreach ($rows as $row) {
            fputcsv($stream, array_map([self::class, 'cell'], array_values($row)), ',', '"', '', "\r\n");
        }
        $content = stream_get_contents($stream, -1, 0);
        fclose($stream);
        return $content;
    }

    /**
     * Turns a value into a cell that no spreadsheet runs as a formula.
     *
     * @param mixed $value Value.
     * @return string
     */
    private static function cell(mixed $value): string {
        $value = is_bool($value) ? (string)(int)$value : (string)$value;
        return preg_match(self::FORMULA, $value) ? "'" . $value : $value;
    }

    /**
     * Reads JSON: a list of flaws, or an object with such a list named flaws.
     *
     * @param string $text Content.
     * @return string[][]
     * @throws \moodle_exception When it is no such list.
     */
    private static function read_json(string $text): array {
        $data = json_decode($text, true, 8);
        $list = is_array($data) && !array_is_list($data) ? ($data['flaws'] ?? null) : $data;
        if (!is_array($list) || !array_is_list($list)) {
            throw new \moodle_exception('error_importjson', 'qtype_annotate');
        }
        $rows = [];
        foreach ($list as $index => $entry) {
            if (!is_array($entry) || array_filter($entry, 'is_array')) {
                throw new \moodle_exception('error_importjson', 'qtype_annotate');
            }
            $row = [];
            foreach (self::FIELDS as $field) {
                $value = $entry[$field] ?? '';
                $value = is_bool($value) ? (string)(int)$value : (string)$value;
                $row[$field] = str_replace(["\r\n", "\r"], "\n", $value);
            }
            $rows[$index + 1] = $row;
        }
        return $rows;
    }

    /**
     * Reads CSV with commas, semicolons or tabs. The first row names the columns.
     *
     * @param string $text Content.
     * @return string[][]
     * @throws \moodle_exception When there is no column named text.
     */
    private static function read_csv(string $text): array {
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, $text);
        [$separator, $columns] = self::header($stream);
        $rows = [];
        for ($number = 2; ($cells = fgetcsv($stream, null, $separator, '"', '')) !== false; $number++) {
            $row = array_fill_keys(self::FIELDS, '');
            foreach ($columns as $field => $index) {
                $cell = (string)($cells[$index] ?? '');
                $row[$field] = str_starts_with($cell, "'") && preg_match(self::FORMULA, $cell) ? substr($cell, 1) : $cell;
            }
            $rows[$number] = $row;
        }
        fclose($stream);
        return $rows;
    }

    /**
     * Finds the separator and the columns, and leaves the stream after the first row.
     *
     * @param resource $stream CSV content.
     * @return array Separator, and column numbers by field name.
     * @throws \moodle_exception When there is no column named text.
     */
    private static function header($stream): array {
        foreach ([',', ';', "\t"] as $separator) {
            rewind($stream);
            $names = array_map(
                fn(?string $name): string => \core_text::strtolower(trim((string)$name)),
                fgetcsv($stream, null, $separator, '"', '') ?: []
            );
            $columns = array_intersect_key(array_flip($names), array_flip(self::FIELDS));
            if (isset($columns['text']) && (count($names) > 1 || $separator === "\t")) {
                return [$separator, $columns];
            }
        }
        throw new \moodle_exception('error_importheader', 'qtype_annotate', '', implode(', ', self::FIELDS));
    }
}
