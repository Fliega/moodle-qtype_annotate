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

use qtype_annotate\grading\match_result;
use qtype_annotate\local\document;
use qtype_annotate\local\span;
use qtype_annotate_question;

/**
 * Counts which flaws were found, partly found or missed.
 *
 * Answers are compared with the marked flaws of the question version the student saw.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class missed_flaws implements counter {
    /** @var flaw_count[] Counts by question id and flaw key. */
    private array $counts = [];

    #[\Override]
    public function reset(): void {
        $this->counts = [];
    }

    #[\Override]
    public function add(
        qtype_annotate_question $question,
        int $slot,
        int $variant,
        array $highlights,
        match_result $result
    ): void {
        foreach (array_keys($result->flaws) as $flaw) {
            $count = $this->counts[$question->id . '-' . $flaw] ??= self::describe($question, $slot, (string)$flaw);
            $pair = $result->pairs[$flaw] ?? null;
            if (!$pair) {
                $count->missed++;
            } else if ($pair->is_exact()) {
                $count->found++;
            } else {
                $count->partial++;
            }
        }
    }

    /**
     * Counts so far.
     *
     * @return flaw_count[] Most often missed first.
     */
    public function counts(): array {
        $counts = array_values($this->counts);
        usort($counts, [flaw_count::class, 'compare']);
        return $counts;
    }

    /**
     * Describes a flaw by its place in the source text, which is the same for all variants.
     *
     * @param qtype_annotate_question $question Question.
     * @param int $slot Slot in the quiz.
     * @param string $flaw Flaw key.
     * @return flaw_count
     */
    private static function describe(qtype_annotate_question $question, int $slot, string $flaw): flaw_count {
        $document = new document($question->sourcecontent, $question->granularitymode);
        $spans = array_values(array_filter(
            $question->spans,
            fn(span $span): bool => $span->is_target() && $span->flaw() === $flaw
        ));
        $tags = $question->uses_tags()
            ? array_map(fn(span $span): string => $question->annotatetags[$span->tag]['label'] ?? '', $spans) : [];
        $before = \core_text::substr($document->text, 0, $document->characters($spans[0]->start, $spans[0]->end)[0]);
        return new flaw_count(
            (int)$question->id,
            $slot,
            $question->name,
            (int)$question->version,
            (int)$question->questionbankentryid,
            substr_count($before, "\n") + 1,
            array_map(fn(span $span): string => $document->text_between($span->start, $span->end), $spans),
            array_values(array_unique(array_filter($tags, fn(string $tag): bool => $tag !== '')))
        );
    }
}
