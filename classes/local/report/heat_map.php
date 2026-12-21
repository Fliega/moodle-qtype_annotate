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

declare(strict_types=1);

namespace qtype_annotate\local\report;

use qtype_annotate\local\document;

/**
 * How many answers marked each unit of one text by mistake.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class heat_map {
    /** @var int Answers to this text. */
    public int $answers = 0;
    /** @var int[] Answers by unit index. */
    public array $units = [];

    /**
     * Constructor.
     *
     * @param document $document Text the students saw.
     * @param string $language Language for syntax colours.
     * @param int $slot Lowest slot the question had in an attempt.
     * @param string $question Name of the question.
     * @param int $questionid Question id.
     * @param int $version Version of the question.
     * @param int $entryid Question bank entry id.
     * @param int $variant Variant.
     */
    public function __construct(
        /** @var document Text. */
        public readonly document $document,
        /** @var string Language. */
        public readonly string $language,
        /** @var int Slot. */
        public readonly int $slot,
        /** @var string Name of the question. */
        public readonly string $question,
        /** @var int Question id. */
        public readonly int $questionid,
        /** @var int Version. */
        public readonly int $version,
        /** @var int Question bank entry id. */
        public readonly int $entryid,
        /** @var int Variant. */
        public readonly int $variant
    ) {
    }

    /**
     * Counts the units one answer marked by mistake.
     *
     * @param int[] $units Unit indexes, each once.
     */
    public function mark(array $units): void {
        foreach ($units as $unit) {
            $this->units[$unit] = ($this->units[$unit] ?? 0) + 1;
        }
    }

    /**
     * Highest count of a unit.
     *
     * @return int
     */
    public function peak(): int {
        return $this->units ? max($this->units) : 0;
    }

    /**
     * Runs of neighbouring units with the same count.
     *
     * @return int[][] First unit, last unit and count of each run.
     */
    public function runs(): array {
        $units = $this->units;
        ksort($units);
        $runs = [];
        foreach ($units as $unit => $count) {
            $last = count($runs) - 1;
            if ($last >= 0 && $runs[$last][1] === $unit - 1 && $runs[$last][2] === $count) {
                $runs[$last][1] = $unit;
            } else {
                $runs[] = [$unit, $unit, $count];
            }
        }
        return $runs;
    }

    /**
     * Order of the report: the text with the most marks first.
     *
     * @param self $a First text.
     * @param self $b Second text.
     * @return int
     */
    public static function compare(self $a, self $b): int {
        return [array_sum($b->units), $a->slot, $a->questionid, $a->variant]
            <=> [array_sum($a->units), $b->slot, $b->questionid, $b->variant];
    }
}
