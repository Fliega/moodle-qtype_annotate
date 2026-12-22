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
 * Finds a text in the source text of a question.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local\transfer;

use qtype_annotate\local\document;

/**
 * Finds every place where a text occurs, and the line it starts on.
 *
 * Places have to begin and end with a unit, so "is" is not found inside "this" when
 * highlights snap to words.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class text_locator {
    /** @var int[] Character positions by byte offset. */
    private array $characters = [];

    /** @var int[] Lines by character position, counted from 1. */
    private array $lines = [];

    /** @var bool[] Character positions where a unit starts, as keys. */
    private array $starts = [];

    /** @var bool[] Character positions where a unit ends, as keys. */
    private array $ends = [];

    /** @var array[] Places found before, by text. */
    private array $found = [];

    /**
     * Constructor.
     *
     * @param document $document Source text.
     */
    public function __construct(
        /** @var document Source text. */
        private readonly document $document
    ) {
        $byte = 0;
        $line = 1;
        foreach (preg_split('//u', $document->text, -1, PREG_SPLIT_NO_EMPTY) as $position => $character) {
            $this->characters[$byte] = $position;
            $this->lines[$position] = $line;
            $byte += strlen($character);
            $line += $character === "\n" ? 1 : 0;
        }
        $this->characters[$byte] = count($this->lines);
        foreach ($document->units() as $unit) {
            $this->starts[$unit['start']] = true;
            $this->ends[$unit['start'] + $unit['length']] = true;
        }
    }

    /**
     * Places of a text, in order.
     *
     * Surrounding white space is ignored when the exact text does not occur. With whole
     * lines, a part of a line stands for the line.
     *
     * @param string $text Text to find.
     * @return int[][] Character ranges, exclusive end.
     */
    public function find(string $text): array {
        return $this->found[$text] ??= $this->search($text, true)
            ?: $this->search(trim($text), true)
            ?: ($this->document->granularity === document::LINE ? $this->search(trim($text), false) : []);
    }

    /**
     * Line of a character.
     *
     * @param int $position Character position.
     * @return int Line, counted from 1.
     */
    public function line(int $position): int {
        return $this->lines[$position] ?? 1;
    }

    /**
     * Searches the source text.
     *
     * @param string $text Text to find.
     * @param bool $whole Whether places must begin and end with a unit. Otherwise they grow to whole units.
     * @return int[][] Character ranges.
     */
    private function search(string $text, bool $whole): array {
        $places = [];
        $byte = $text === '' ? false : strpos($this->document->text, $text);
        while ($byte !== false) {
            $from = $this->characters[$byte];
            $to = $this->characters[$byte + strlen($text)];
            if (!$whole) {
                [$from, $to] = $this->document->characters(...$this->document->units_in($from, $to));
            }
            if (isset($this->starts[$from], $this->ends[$to])) {
                $places[$from . '-' . $to] = [$from, $to];
            }
            $byte = strpos($this->document->text, $text, $byte + 1);
        }
        return array_values($places);
    }
}
