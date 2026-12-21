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
 * Placeholders with alternative wordings in a source text.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Finds {a | b} placeholders and builds the text for one combination of alternatives.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class variants {
    /** @var int Most combinations a question may have. */
    public const MAX = 1000;

    /** @var array[] Placeholders with the keys start, end and alternatives (character ranges). */
    private array $placeholders = [];

    /**
     * Constructor.
     *
     * @param string $source Source text.
     */
    public function __construct(
        /** @var string Source text. */
        private readonly string $source
    ) {
        preg_match_all('/\{[^{}\n]*\}/u', $source, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as [$found, $byte]) {
            $alternatives = preg_split('/(?<!\|)\|(?!\|)/', substr($found, 1, -1));
            if (count($alternatives) < 2) {
                continue;
            }
            $start = \core_text::strlen(substr($source, 0, $byte));
            $position = $start + 1;
            $ranges = [];
            foreach ($alternatives as $alternative) {
                $lead = strlen($alternative) - strlen(ltrim($alternative, ' '));
                $length = \core_text::strlen(trim($alternative, ' '));
                $lead = $length ? $lead : 0;
                $ranges[] = [$position + $lead, $position + $lead + $length];
                $position += \core_text::strlen($alternative) + 1;
            }
            $this->placeholders[] = ['start' => $start, 'end' => $position, 'alternatives' => $ranges];
        }
    }

    /**
     * Number of combinations.
     *
     * @return int
     */
    public function count(): int {
        $count = 1;
        foreach ($this->placeholders as $placeholder) {
            $count = min(PHP_INT_MAX >> 8, $count * count($placeholder['alternatives']));
        }
        return $count;
    }

    /**
     * Builds the text of one combination.
     *
     * @param int $number Combination, counted from 1. Out of range numbers wrap around.
     * @return position_map
     */
    public function pick(int $number): position_map {
        $rest = max(0, $number - 1) % $this->count();
        $map = new position_map($this->source);
        $position = 0;
        foreach ($this->placeholders as $placeholder) {
            $choices = count($placeholder['alternatives']);
            [$from, $to] = $placeholder['alternatives'][$rest % $choices];
            $rest = intdiv($rest, $choices);
            $map->keep($position, $placeholder['start']);
            $map->keep($from, $to);
            $position = $placeholder['end'];
        }
        $map->keep($position, \core_text::strlen($this->source));
        return $map;
    }

    /**
     * Whether every combination keeps at least one of the given character ranges.
     *
     * @param int[][] $ranges Character ranges.
     * @return bool
     */
    public function always_keeps_one(array $ranges): bool {
        $limit = min($this->count(), self::MAX);
        for ($number = 1; $number <= $limit; $number++) {
            $map = $this->pick($number);
            $kept = array_filter($ranges, fn(array $range): bool => $map->map($range[0], $range[1]) !== null);
            if (!$kept) {
                return false;
            }
        }
        return true;
    }
}
