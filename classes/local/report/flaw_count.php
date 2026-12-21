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

/**
 * How often one flaw was found, partly found and missed.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class flaw_count {
    /** @var int Answers that found the flaw. */
    public int $found = 0;
    /** @var int Answers with too rough a range, a wrong tag or a wrong correction. */
    public int $partial = 0;
    /** @var int Answers that missed the flaw. */
    public int $missed = 0;

    /**
     * Constructor.
     *
     * @param int $questionid Question id, which is different for each version.
     * @param int $slot Lowest slot the question had in an attempt.
     * @param string $question Name of the question.
     * @param int $version Version of the question.
     * @param int $entryid Question bank entry id.
     * @param int $line Line of the flaw in the source text, from 1.
     * @param string[] $texts Marked text of each alternative.
     * @param string[] $tags Expected tags.
     */
    public function __construct(
        /** @var int Question id. */
        public readonly int $questionid,
        /** @var int Slot. */
        public readonly int $slot,
        /** @var string Name of the question. */
        public readonly string $question,
        /** @var int Version of the question. */
        public readonly int $version,
        /** @var int Question bank entry id. */
        public readonly int $entryid,
        /** @var int Line in the source text. */
        public readonly int $line,
        /** @var string[] Marked text of each alternative. */
        public readonly array $texts,
        /** @var string[] Expected tags. */
        public readonly array $tags
    ) {
    }

    /**
     * Number of answers that could have found the flaw.
     *
     * @return int
     */
    public function answers(): int {
        return $this->found + $this->partial + $this->missed;
    }

    /**
     * Share of the answers with a given outcome.
     *
     * @param int $count One of the counts.
     * @return float From 0 to 1.
     */
    public function share(int $count): float {
        return $this->answers() ? $count / $this->answers() : 0.0;
    }

    /**
     * Order of the report: most often missed first, then most often only partly right.
     *
     * @param self $a First flaw.
     * @param self $b Second flaw.
     * @return int
     */
    public static function compare(self $a, self $b): int {
        return [$b->share($b->missed), $b->share($b->partial), $b->missed, $a->slot, $a->questionid, $a->line]
            <=> [$a->share($a->missed), $a->share($a->partial), $a->missed, $b->slot, $b->questionid, $b->line];
    }
}
