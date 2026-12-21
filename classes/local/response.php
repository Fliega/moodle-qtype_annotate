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
 * Reads and writes the stored form of a response.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Converts between the submitted JSON and highlight objects.
 *
 * The JSON is a list of objects with s (first unit), e (last unit), t (tag number)
 * and f (correction). Anything malformed, out of range or overlapping is dropped.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class response {
    /** @var int Longest correction in characters. */
    public const MAX_FIX = 1000;

    /** @var int Longest accepted JSON string in bytes. */
    private const MAX_JSON = 1000000;

    /** @var int Highlights kept when the site has no limit of its own. */
    private const MAX_HIGHLIGHTS = 200;

    /**
     * Decodes a submitted answer.
     *
     * @param string|null $json Submitted JSON.
     * @param int $units Number of units in the text.
     * @param int $tags Number of tags in the question.
     * @return highlight[] Ordered by position.
     */
    public static function decode(?string $json, int $units, int $tags): array {
        if ($json === null || $json === '' || strlen($json) > self::MAX_JSON) {
            return [];
        }
        $rows = json_decode($json, true, 8);
        if (!is_array($rows)) {
            return [];
        }
        $highlights = [];
        foreach (array_slice($rows, 0, self::limit()) as $row) {
            $highlight = is_array($row) ? self::read($row, $units, $tags) : null;
            $clash = $highlight && array_filter($highlights, fn(highlight $other): bool => $highlight->overlaps($other));
            if ($highlight && !$clash) {
                $highlights[] = $highlight;
            }
        }
        usort($highlights, fn(highlight $a, highlight $b): int => $a->start <=> $b->start);
        return $highlights;
    }

    /**
     * Most highlights a student can make.
     *
     * @return int
     */
    public static function limit(): int {
        return (int)get_config('qtype_annotate', 'maxhighlights') ?: self::MAX_HIGHLIGHTS;
    }

    /**
     * Reads one highlight.
     *
     * @param array $row Decoded row.
     * @param int $units Number of units.
     * @param int $tags Number of tags.
     * @return highlight|null
     */
    private static function read(array $row, int $units, int $tags): ?highlight {
        $start = $row['s'] ?? null;
        $end = $row['e'] ?? null;
        if (!is_int($start) || !is_int($end) || $start < 0 || $end < $start || $end >= $units) {
            return null;
        }
        $tag = is_int($row['t'] ?? null) && $row['t'] > 0 && $row['t'] <= $tags ? $row['t'] : 0;
        $fix = is_string($row['f'] ?? null) ? trim(\core_text::substr(fix_utf8($row['f']), 0, self::MAX_FIX)) : '';
        return new highlight($start, $end, $tag, $fix);
    }

    /**
     * Encodes highlights the way the page submits them.
     *
     * @param highlight[] $highlights Highlights.
     * @return string Empty when there are none.
     */
    public static function encode(array $highlights): string {
        if (!$highlights) {
            return '';
        }
        $rows = [];
        foreach ($highlights as $highlight) {
            $row = ['s' => $highlight->start, 'e' => $highlight->end, 't' => $highlight->tag];
            if ($highlight->fix !== '') {
                $row['f'] = $highlight->fix;
            }
            $rows[] = $row;
        }
        return json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
