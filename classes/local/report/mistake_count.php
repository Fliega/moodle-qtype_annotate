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
 * How often one place was highlighted by mistake: a decoy, or text with no flaw.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mistake_count {
    /** @var string A decoy the teacher marked. */
    public const DECOY = 'decoy';
    /** @var string Text with no flaw and no decoy. */
    public const WRONG = 'wrong';
    /** @var string Touches a flaw, but too little of it for credit. */
    public const NEAR = 'near';

    /** @var int Answers that marked this place. */
    public int $hits = 0;
    /** @var int Answers that saw this place. */
    public int $answers = 0;
    /** @var int[] Answers by chosen tag. */
    public array $tags = [];

    /**
     * Constructor.
     *
     * @param string $kind One of the class constants.
     * @param int $questionid Question id, which is different for each version.
     * @param int $slot Lowest slot the question had in an attempt.
     * @param string $question Name of the question.
     * @param int $version Version of the question.
     * @param int $entryid Question bank entry id.
     * @param int $variant Variant the place belongs to, 0 for places in every variant.
     * @param int $line Line of the place, from 1.
     * @param string $text Marked text.
     */
    public function __construct(
        /** @var string Kind. */
        public readonly string $kind,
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
        /** @var int Variant. */
        public readonly int $variant,
        /** @var int Line. */
        public readonly int $line,
        /** @var string Marked text. */
        public readonly string $text
    ) {
    }

    /**
     * Counts one answer that marked this place.
     *
     * @param string $tag Chosen tag, empty when the question has none.
     */
    public function hit(string $tag): void {
        $this->hits++;
        if ($tag !== '') {
            $this->tags[$tag] = ($this->tags[$tag] ?? 0) + 1;
        }
    }

    /**
     * Share of the answers that marked this place.
     *
     * @return float From 0 to 1.
     */
    public function share(): float {
        return $this->answers ? $this->hits / $this->answers : 0.0;
    }

    /**
     * Chosen tags, most often chosen first.
     *
     * @return int[] Answers by tag.
     */
    public function sorted_tags(): array {
        $tags = $this->tags;
        uksort($tags, fn(string $a, string $b): int => [$tags[$b], $a] <=> [$tags[$a], $b]);
        return $tags;
    }

    /**
     * Order of the report: most often marked first.
     *
     * @param self $a First place.
     * @param self $b Second place.
     * @return int
     */
    public static function compare(self $a, self $b): int {
        return [$b->share(), $b->hits, $a->slot, $a->questionid, $a->variant, $a->line, $a->text]
            <=> [$a->share(), $a->hits, $b->slot, $b->questionid, $b->variant, $b->line, $b->text];
    }
}
