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
 * Outcome of matching highlights with flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

use qtype_annotate\local\span;

/**
 * Which highlight found which flaw, and what became of the others.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class match_result {
    /** @var float Overlap from which a match is shown as fully right. */
    public const HIGH = 0.9;

    /** @var string Right place, tag and correction. */
    public const RIGHT = 'right';
    /** @var string Partial overlap, wrong tag or wrong correction. */
    public const PARTIAL = 'partial';
    /** @var string Touches a flaw but overlaps too little for credit. */
    public const NEAR = 'near';
    /** @var string Nothing wrong at this place. */
    public const WRONG = 'wrong';
    /** @var string A decoy was highlighted. */
    public const DECOY = 'decoy';
    /** @var string Second alternative of a flaw already found; costs nothing. */
    public const SPARE = 'spare';
    /** @var string Only white space was highlighted; costs nothing. */
    public const BLANK = 'blank';

    /**
     * Constructor.
     *
     * @param span[][] $flaws Alternatives by flaw key.
     * @param pair[] $pairs Matches by flaw key.
     * @param string[] $states One of the class constants by highlight index.
     * @param span[] $related The span a highlight belongs to, by highlight index.
     */
    public function __construct(
        /** @var span[][] Alternatives by flaw key. */
        public readonly array $flaws,
        /** @var pair[] Matches by flaw key. */
        public readonly array $pairs,
        /** @var string[] State by highlight index. */
        public readonly array $states,
        /** @var span[] Related span by highlight index. */
        public readonly array $related
    ) {
    }

    /**
     * Number of highlights that earned nothing and count as mistakes.
     *
     * @return int
     */
    public function wrong(): int {
        return count(array_intersect($this->states, [self::NEAR, self::WRONG, self::DECOY]));
    }

    /**
     * Sum of the weights of all flaws; a group counts with its heaviest alternative.
     *
     * @return float
     */
    public function total_weight(): float {
        $total = 0.0;
        foreach ($this->flaws as $alternatives) {
            $total += max(array_map(fn(span $span): float => $span->weight, $alternatives));
        }
        return $total;
    }

    /**
     * Number of flaws found with the right place, tag and correction.
     *
     * @return int
     */
    public function exact(): int {
        return count(array_filter($this->pairs, fn(pair $pair): bool => $pair->is_exact()));
    }

    /**
     * Flaws no highlight was matched with.
     *
     * @return span[][] Alternatives by flaw key.
     */
    public function missed(): array {
        return array_diff_key($this->flaws, $this->pairs);
    }
}
