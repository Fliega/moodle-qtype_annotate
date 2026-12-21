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
use qtype_annotate\local\highlight;
use qtype_annotate\local\span;
use qtype_annotate_question;

/**
 * Counts what students highlighted by mistake: decoys, and text with no flaw.
 *
 * Decoys are counted by the decoy, whatever variant was seen. Other places are counted by their
 * range in the text of one question version and variant, because units move between variants.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wrong_highlights implements counter {
    /** @var mistake_count[] Decoys by question id and span number. */
    private array $decoys = [];
    /** @var mistake_count[] Other places by question id, variant and range. */
    private array $places = [];
    /** @var heat_map[] Texts by question id and variant. */
    private array $maps = [];
    /** @var int[] Answers by question id. */
    private array $answers = [];

    #[\Override]
    public function reset(): void {
        $this->decoys = [];
        $this->places = [];
        $this->maps = [];
        $this->answers = [];
    }

    #[\Override]
    public function add(
        qtype_annotate_question $question,
        int $slot,
        int $variant,
        array $highlights,
        match_result $result
    ): void {
        $id = (int)$question->id;
        $this->answers[$id] = ($this->answers[$id] ?? 0) + 1;
        $map = $this->maps[$id . '-' . $variant] ??= new heat_map(
            $question->document(),
            $question->syntaxlang,
            $slot,
            $question->name,
            $id,
            (int)$question->version,
            (int)$question->questionbankentryid,
            $variant
        );
        $map->answers++;
        $marked = [];
        $units = [];
        foreach ($highlights as $index => $highlight) {
            $state = $result->states[$index] ?? '';
            $range = $question->document()->trim($highlight->start, $highlight->end);
            if (!$range || !in_array($state, [match_result::WRONG, match_result::NEAR, match_result::DECOY], true)) {
                continue;
            }
            $place = $state === match_result::DECOY
                ? $this->decoy($question, $slot, $result->related[$index])
                : $this->place($question, $slot, $variant, $state, $range);
            if (!isset($marked[spl_object_id($place)])) {
                $marked[spl_object_id($place)] = true;
                $place->hit(self::tag($question, $highlight));
            }
            $units += array_fill_keys(range($range[0], $range[1]), true);
        }
        $map->mark(array_keys($units));
    }

    /**
     * Decoys that were highlighted, most often first.
     *
     * @return mistake_count[]
     */
    public function decoys(): array {
        foreach ($this->decoys as $decoy) {
            $decoy->answers = $this->answers[$decoy->questionid];
        }
        return self::sorted($this->decoys);
    }

    /**
     * Places without a flaw or decoy that were highlighted, most often first.
     *
     * @return mistake_count[]
     */
    public function places(): array {
        foreach ($this->places as $place) {
            $place->answers = $this->maps[$place->questionid . '-' . $place->variant]->answers;
        }
        return self::sorted($this->places);
    }

    /**
     * Texts with at least one mistake, the one with the most marks first.
     *
     * @return heat_map[]
     */
    public function maps(): array {
        $maps = array_values(array_filter($this->maps, fn(heat_map $map): bool => (bool)$map->units));
        usort($maps, [heat_map::class, 'compare']);
        return $maps;
    }

    /**
     * Number of variants seen of a question.
     *
     * @param int $questionid Question id.
     * @return int
     */
    public function variants(int $questionid): int {
        return count(array_filter($this->maps, fn(heat_map $map): bool => $map->questionid === $questionid));
    }

    /**
     * Count of a decoy, described by its place in the source text, which is the same for all variants.
     *
     * @param qtype_annotate_question $question Question.
     * @param int $slot Slot in the quiz.
     * @param span $span Decoy as moved to the variant.
     * @return mistake_count
     */
    private function decoy(qtype_annotate_question $question, int $slot, span $span): mistake_count {
        $key = $question->id . '-' . $span->number;
        if (!isset($this->decoys[$key])) {
            $original = array_values(array_filter($question->spans, fn(span $item): bool => $item->number === $span->number));
            $source = $original[0] ?? $span;
            $document = $original ? new document($question->sourcecontent, $question->granularitymode) : $question->document();
            $this->decoys[$key] = self::count(mistake_count::DECOY, $question, $slot, 0, $document, [$source->start, $source->end]);
        }
        return $this->decoys[$key];
    }

    /**
     * Count of a place with no flaw in the text of a variant.
     *
     * @param qtype_annotate_question $question Question, prepared for the variant.
     * @param int $slot Slot in the quiz.
     * @param int $variant Variant.
     * @param string $state State of the highlight.
     * @param int[] $range First and last unit.
     * @return mistake_count
     */
    private function place(qtype_annotate_question $question, int $slot, int $variant, string $state, array $range): mistake_count {
        $kind = $state === match_result::NEAR ? mistake_count::NEAR : mistake_count::WRONG;
        $key = implode('-', [$question->id, $variant, $range[0], $range[1]]);
        return $this->places[$key] ??= self::count($kind, $question, $slot, $variant, $question->document(), $range);
    }

    /**
     * New count of a range.
     *
     * @param string $kind Kind of mistake.
     * @param qtype_annotate_question $question Question.
     * @param int $slot Slot in the quiz.
     * @param int $variant Variant, 0 for all.
     * @param document $document Text the range belongs to.
     * @param int[] $range First and last unit.
     * @return mistake_count
     */
    private static function count(
        string $kind,
        qtype_annotate_question $question,
        int $slot,
        int $variant,
        document $document,
        array $range
    ): mistake_count {
        $before = \core_text::substr($document->text, 0, $document->characters($range[0], $range[1])[0]);
        return new mistake_count(
            $kind,
            (int)$question->id,
            $slot,
            $question->name,
            (int)$question->version,
            (int)$question->questionbankentryid,
            $variant,
            substr_count($before, "\n") + 1,
            $document->text_between($range[0], $range[1])
        );
    }

    /**
     * Label of the tag a student chose.
     *
     * @param qtype_annotate_question $question Question.
     * @param highlight $highlight Highlight.
     * @return string Empty without a tag.
     */
    private static function tag(qtype_annotate_question $question, highlight $highlight): string {
        if (!$question->uses_tags() || !$highlight->tag) {
            return '';
        }
        return (string)($question->annotatetags[$highlight->tag]['label'] ?? '');
    }

    /**
     * Sorts counts for the report.
     *
     * @param mistake_count[] $counts Counts.
     * @return mistake_count[]
     */
    private static function sorted(array $counts): array {
        $counts = array_values($counts);
        usort($counts, [mistake_count::class, 'compare']);
        return $counts;
    }
}
