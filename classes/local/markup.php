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
 * Parser for the inline quick-tag notation.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Turns [[text::Tag::Weight::Feedback]] into clean text plus marked spans.
 *
 * Weight and feedback are optional. A weight of 0 marks a decoy. Double brackets
 * without a tag stay untouched, so shell tests and C++ attributes survive.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class markup {
    /** @var position_map Clean text and the way old positions map to it. */
    public readonly position_map $map;

    /** @var array[] Spans with the keys from, to, type, tag, weight and feedback. */
    public readonly array $spans;

    /**
     * Constructor.
     *
     * @param string $source Text with inline markup.
     */
    public function __construct(string $source) {
        $map = new position_map($source);
        $spans = [];
        $byte = 0;
        $kept = 0;
        while (($open = strpos($source, '[[', $byte)) !== false) {
            $close = self::closing($source, $open + 2);
            $parts = $close === null ? null : self::parse_body(substr($source, $open + 2, $close - $open - 2));
            if ($parts === null) {
                $byte = $open + 2;
                continue;
            }
            $start = \core_text::strlen(substr($source, 0, $open));
            $map->keep($kept, $start);
            $from = $map->length();
            $map->keep($start + 2, $start + 2 + \core_text::strlen($parts['text']));
            unset($parts['text']);
            $spans[] = ['from' => $from, 'to' => $map->length()] + $parts;
            $byte = $close + 2;
            $kept = \core_text::strlen(substr($source, 0, $byte));
        }
        $map->keep($kept, \core_text::strlen($source));
        $this->map = $map;
        $this->spans = $spans;
    }

    /**
     * Finds the closing brackets, skipping balanced brackets inside the marked text.
     *
     * @param string $source Source text.
     * @param int $byte Byte offset after the opening brackets.
     * @return int|null Byte offset of the closing brackets.
     */
    private static function closing(string $source, int $byte): ?int {
        $depth = 0;
        $length = strlen($source);
        for ($i = $byte; $i < $length; $i++) {
            if ($source[$i] === '[') {
                $depth++;
            } else if ($source[$i] === ']' && $depth > 0) {
                $depth--;
            } else if ($source[$i] === ']' && ($source[$i + 1] ?? '') === ']') {
                return $i;
            }
        }
        return null;
    }

    /**
     * Splits the inside of a pair of brackets.
     *
     * The marked text may contain the separator itself (std::string), so the first
     * number after a tag decides where the text ends.
     *
     * @param string $body Text between the brackets.
     * @return array|null Keys text, type, tag, weight and feedback, null when it is no markup.
     */
    private static function parse_body(string $body): ?array {
        $parts = explode('::', $body);
        $split = 1;
        $weight = null;
        foreach (array_slice($parts, 2) as $i => $part) {
            if (preg_match('/^\s*\d+(\.\d+)?\s*$/D', $part)) {
                $split = $i + 1;
                $weight = (float)$part;
                break;
            }
        }
        $text = implode('::', array_slice($parts, 0, $split));
        $tag = trim($parts[$split] ?? '');
        if (trim($text) === '' || $tag === '') {
            return null;
        }
        $rest = array_slice($parts, $split + ($weight === null ? 1 : 2));
        return [
            'text' => $text,
            'type' => $weight === 0.0 ? span::DISTRACTOR : span::TARGET,
            'tag' => $tag,
            'weight' => $weight ?? 1.0,
            'feedback' => trim(implode('::', $rest)),
        ];
    }
}
