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
 * Source text split into the units a highlight can snap to.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Source text split into scorable units: lines, tokens or characters.
 *
 * All positions are zero-based. Unit ranges are inclusive on both ends, character
 * ranges are counted in Unicode code points and exclude their end.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class document {
    /** @var string One unit per line. */
    public const LINE = 'line';
    /** @var string One unit per word or punctuation mark. */
    public const TOKEN = 'token';
    /** @var string One unit per code point. */
    public const CHAR = 'char';

    /** @var string White space, spelled out so that PHP and JavaScript agree on it. */
    private const SPACE = ' \t\n\r\f\x{0B}\x{A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}';

    /** @var string Characters that make up a word. */
    private const WORD = '\p{L}\p{N}\p{M}_';

    /** @var string[] Punctuation that is forgiven at the end of a highlight. */
    private const TRAILING = ['.', ',', ';', ':', '!', '?', ')', '"', "'", '”', '’', '»'];

    /** @var array[] Units with the keys start, length and text. */
    private array $units = [];

    /**
     * Constructor.
     *
     * @param string $text Source text with normalised line endings.
     * @param string $granularity One of the class constants.
     */
    public function __construct(
        /** @var string Source text. */
        public readonly string $text,
        /** @var string Granularity mode. */
        public readonly string $granularity
    ) {
        match ($granularity) {
            self::LINE => $this->split_lines(),
            self::CHAR => $this->split_characters(),
            default => $this->split_tokens(),
        };
    }

    /**
     * Unifies line endings, drops invalid UTF-8 and byte order marks, and turns control characters into spaces.
     *
     * Logs often carry the colour codes of a terminal. XML cannot hold such characters, so an export could not be imported.
     *
     * @param string $text Raw text.
     * @return string
     */
    public static function normalise(string $text): string {
        $text = str_replace(["\r\n", "\r", "\u{FEFF}"], ["\n", "\n", ''], fix_utf8($text));
        return rtrim(preg_replace('/[\x01-\x08\x0B\x0C\x0E-\x1F]/', ' ', $text), "\n");
    }

    /**
     * Fills the unit list with lines.
     */
    private function split_lines(): void {
        $offset = 0;
        foreach (explode("\n", $this->text) as $line) {
            $length = \core_text::strlen($line);
            $this->units[] = ['start' => $offset, 'length' => $length, 'text' => $line];
            $offset += $length + 1;
        }
    }

    /**
     * Fills the unit list with single code points.
     */
    private function split_characters(): void {
        foreach (preg_split('//u', $this->text, -1, PREG_SPLIT_NO_EMPTY) as $offset => $char) {
            $this->units[] = ['start' => $offset, 'length' => 1, 'text' => $char];
        }
    }

    /**
     * Fills the unit list with words and single punctuation marks.
     */
    private function split_tokens(): void {
        $pattern = '/[' . self::SPACE . ']+|[' . self::WORD . ']+|./su';
        preg_match_all($pattern, $this->text, $matches);
        $offset = 0;
        foreach ($matches[0] as $piece) {
            $length = \core_text::strlen($piece);
            if (!self::is_space($piece)) {
                $this->units[] = ['start' => $offset, 'length' => $length, 'text' => $piece];
            }
            $offset += $length;
        }
    }

    /**
     * Whether a string holds nothing but white space.
     *
     * @param string $text Text to test.
     * @return bool
     */
    private static function is_space(string $text): bool {
        return preg_match('/^[' . self::SPACE . ']*$/Du', $text) === 1;
    }

    /**
     * Number of units.
     *
     * @return int
     */
    public function count(): int {
        return count($this->units);
    }

    /**
     * All units.
     *
     * @return array[] Arrays with the keys start, length and text.
     */
    public function units(): array {
        return $this->units;
    }

    /**
     * Whether a unit is white space or an empty line.
     *
     * @param int $index Unit index.
     * @return bool
     */
    public function is_blank(int $index): bool {
        return self::is_space($this->units[$index]['text']);
    }

    /**
     * Whether a unit is punctuation that may be forgiven at the end of a highlight.
     *
     * @param int $index Unit index.
     * @return bool
     */
    public function is_trailing_punctuation(int $index): bool {
        return in_array($this->units[$index]['text'], self::TRAILING, true);
    }

    /**
     * Text covered by a unit range.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @return string
     */
    public function text_between(int $start, int $end): string {
        [$from, $to] = $this->characters($start, $end);
        return \core_text::substr($this->text, $from, $to - $from);
    }

    /**
     * Character range of a unit range.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @return int[] Start and exclusive end.
     */
    public function characters(int $start, int $end): array {
        return [$this->units[$start]['start'], $this->units[$end]['start'] + $this->units[$end]['length']];
    }

    /**
     * Units touched by a character range.
     *
     * @param int $from First character.
     * @param int $to Character after the last one.
     * @return int[]|null First and last unit, null when the range touches none.
     */
    public function units_in(int $from, int $to): ?array {
        $first = null;
        $last = null;
        foreach ($this->units as $index => $unit) {
            if ($unit['start'] >= $to) {
                break;
            }
            if ($unit['start'] + $unit['length'] > $from) {
                $first ??= $index;
                $last = $index;
            }
        }
        return $first === null ? null : [$first, $last];
    }

    /**
     * Removes blank units, and optionally trailing punctuation, from both ends of a range.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @param callable|null $forgive Receives a unit index and tells whether that trailing punctuation may go.
     * @return int[]|null Trimmed range, null when nothing but blanks was covered.
     */
    public function trim(int $start, int $end, ?callable $forgive = null): ?array {
        while ($start <= $end && $this->is_blank($start)) {
            $start++;
        }
        while ($end >= $start && $this->is_blank($end)) {
            $end--;
        }
        if ($start > $end) {
            return null;
        }
        return [$start, $forgive ? $this->drop_punctuation($start, $end, $forgive) : $end];
    }

    /**
     * Moves the end of a range before its trailing punctuation.
     *
     * A range of nothing but punctuation keeps its end.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @param callable $forgive Callback given to trim().
     * @return int New last unit.
     */
    private function drop_punctuation(int $start, int $end, callable $forgive): int {
        $last = $end;
        while ($last > $start && ($this->is_blank($last) || $this->forgivable($last, $forgive))) {
            $last--;
        }
        return $this->forgivable($last, $forgive) ? $end : $last;
    }

    /**
     * Whether a unit is trailing punctuation the caller agrees to drop.
     *
     * @param int $index Unit index.
     * @param callable $forgive Callback given to trim().
     * @return bool
     */
    private function forgivable(int $index, callable $forgive): bool {
        return $this->is_trailing_punctuation($index) && $forgive($index);
    }
}
