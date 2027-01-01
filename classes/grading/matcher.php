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
 * Pairs highlights with the flaws they found.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

use qtype_annotate\local\config;
use qtype_annotate\local\document;
use qtype_annotate\local\highlight;
use qtype_annotate\local\span;

/**
 * Normalises boundaries, merges fragments and matches greedily, best pairs first.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class matcher {
    /**
     * Constructor.
     *
     * @param document $document Source text.
     * @param config $config Grading parameters.
     * @param bool $usetags Whether tags count.
     * @param bool $usefixes Whether corrections are checked.
     */
    public function __construct(
        /** @var document Source text. */
        private readonly document $document,
        /** @var config Grading parameters. */
        private readonly config $config,
        /** @var bool Whether tags count. */
        private readonly bool $usetags,
        /** @var bool Whether corrections are checked. */
        private readonly bool $usefixes = false
    ) {
    }

    /**
     * Matches highlights with flaws.
     *
     * @param span[] $spans Flaws and decoys.
     * @param highlight[] $highlights Highlights.
     * @param float|null $threshold Overlap needed for a match, the configured one by default.
     * @return match_result
     */
    public function match(array $spans, array $highlights, ?float $threshold = null): match_result {
        $threshold ??= $this->config->miniou;
        $spans = $this->trim_spans($spans);
        $trimmed = $this->trim_highlights($highlights, $spans);
        $flaws = [];
        foreach ($spans as $span) {
            if ($span->is_target()) {
                $flaws[$span->flaw()][] = $span;
            }
        }
        $pairs = $this->assign($this->candidates($spans, $trimmed, $threshold));
        [$states, $related] = $this->classify($highlights, $trimmed, $spans, $pairs);
        return new match_result($flaws, $pairs, $states, $related);
    }

    /**
     * Whether a student's tag satisfies a flaw.
     *
     * @param int $wanted Tag of the flaw, 0 when any will do.
     * @param int $given Tag of the highlight.
     * @return bool
     */
    public function same_tag(int $wanted, int $given): bool {
        return !$this->usetags || $wanted === 0 || $wanted === $given;
    }

    /**
     * Units covered by the flaws, taking the best overlapped alternative of each group.
     *
     * @param span[] $spans Flaws and decoys.
     * @param highlight[] $highlights Highlights.
     * @return array[] Tag lists by expected unit, and the units of the unused alternatives.
     */
    public function expected_units(array $spans, array $highlights): array {
        $chosen = $this->highlighted_units($highlights, $spans);
        $best = [];
        foreach ($this->trim_spans($spans) as $span) {
            if (!$span->is_target()) {
                continue;
            }
            $units = array_flip($this->solid_units($span->start, $span->end));
            $overlap = count(array_intersect_key($units, $chosen)) / max(1, count($units));
            $best[$span->flaw()][] = ['overlap' => $overlap, 'units' => $units, 'tag' => $span->tag];
        }
        $expected = [];
        $ignored = [];
        foreach ($best as $alternatives) {
            usort($alternatives, fn(array $a, array $b): int => $b['overlap'] <=> $a['overlap']);
            foreach ($alternatives as $rank => $alternative) {
                foreach (array_keys($alternative['units']) as $unit) {
                    if ($rank === 0) {
                        $expected[$unit][] = $alternative['tag'];
                    } else {
                        $ignored[$unit] = true;
                    }
                }
            }
        }
        return [$expected, $ignored];
    }

    /**
     * Units covered by the highlights, without the punctuation at their end that match() forgives as well.
     *
     * @param highlight[] $highlights Highlights.
     * @param span[] $spans Flaws and decoys.
     * @return int[] Tag by unit.
     */
    public function highlighted_units(array $highlights, array $spans): array {
        $units = [];
        foreach ($this->trim_highlights($highlights, $this->trim_spans($spans)) as ['range' => $range, 'tag' => $tag]) {
            $units += array_fill_keys($this->solid_units($range[0], $range[1]), $tag);
        }
        return $units;
    }

    /**
     * Units of a range that are not blank.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @return int[]
     */
    private function solid_units(int $start, int $end): array {
        return array_values(array_filter(range($start, $end), fn(int $unit): bool => !$this->document->is_blank($unit)));
    }

    /**
     * Trims the marked spans and drops blank ones.
     *
     * @param span[] $spans Spans.
     * @return span[]
     */
    private function trim_spans(array $spans): array {
        $forgive = $this->config->ignorepunctuation ? fn(): bool => true : null;
        $result = [];
        foreach ($spans as $span) {
            $range = $this->document->trim($span->start, $span->end, $forgive);
            if ($range) {
                $result[] = $span->at($range[0], $range[1]);
            }
        }
        return $result;
    }

    /**
     * Trims the highlights. Punctuation stays when it is part of a marked span.
     *
     * @param highlight[] $highlights Highlights.
     * @param span[] $spans Trimmed spans.
     * @return int[][] Ranges by highlight index, blank highlights are left out.
     */
    private function trim_highlights(array $highlights, array $spans): array {
        $forgive = !$this->config->ignorepunctuation ? null : function (int $unit) use ($spans): bool {
            foreach ($spans as $span) {
                if ($span->start <= $unit && $unit <= $span->end) {
                    return false;
                }
            }
            return true;
        };
        $ranges = array_map(
            fn(highlight $highlight): ?array => $this->document->trim($highlight->start, $highlight->end, $forgive),
            $highlights
        );
        $result = [];
        foreach (array_filter($ranges) as $index => $range) {
            $result[$index] = ['range' => $range, 'tag' => $highlights[$index]->tag, 'fix' => $highlights[$index]->fix];
        }
        return $result;
    }

    /**
     * Lists every possible match that reaches the threshold.
     *
     * @param span[] $spans Trimmed spans.
     * @param array[] $trimmed Trimmed highlights by index.
     * @param float $threshold Overlap needed.
     * @return pair[]
     */
    private function candidates(array $spans, array $trimmed, float $threshold): array {
        $candidates = [];
        foreach ($spans as $span) {
            if (!$span->is_target()) {
                continue;
            }
            foreach ($this->fragments($span, $trimmed) as $indexes) {
                $ranges = array_map(fn(int $index): array => $trimmed[$index]['range'], $indexes);
                $iou = $this->iou($span, $ranges);
                if ($iou >= $threshold && $iou > 0) {
                    $candidates[] = $this->pair($span, $indexes, $iou, $trimmed);
                }
            }
        }
        return $candidates;
    }

    /**
     * Groups highlights for comparison with a span: fragments inside it that share a tag count as one.
     *
     * @param span $span Span.
     * @param array[] $trimmed Trimmed highlights by index.
     * @return int[][] Lists of highlight indexes.
     */
    private function fragments(span $span, array $trimmed): array {
        $groups = [];
        foreach ($trimmed as $index => ['range' => [$start, $end], 'tag' => $tag]) {
            if ($start > $span->end || $end < $span->start) {
                continue;
            }
            $inside = $start >= $span->start && $end <= $span->end;
            $groups[$inside ? 'tag' . ($this->usetags ? $tag : 0) : 'single' . $index][] = $index;
        }
        return array_values($groups);
    }

    /**
     * Intersection over union of a span and one or more ranges, after applying the boundary tolerance.
     *
     * @param span $span Span.
     * @param int[][] $ranges Ranges that do not overlap each other but all touch the span.
     * @return float
     */
    private function iou(span $span, array $ranges): float {
        $tolerance = $this->document->granularity === document::LINE ? 0 : $this->config->tolerance;
        usort($ranges, fn(array $a, array $b): int => $a[0] <=> $b[0]);
        $last = count($ranges) - 1;
        if (abs($ranges[0][0] - $span->start) <= $tolerance) {
            $ranges[0][0] = $span->start;
        }
        if (abs($ranges[$last][1] - $span->end) <= $tolerance) {
            $ranges[$last][1] = $span->end;
        }
        $shared = 0;
        $covered = 0;
        foreach ($ranges as [$start, $end]) {
            $shared += min($end, $span->end) - max($start, $span->start) + 1;
            $covered += $end - $start + 1;
        }
        return $shared / ($span->end - $span->start + 1 + $covered - $shared);
    }

    /**
     * Rates a possible match.
     *
     * @param span $span Flaw.
     * @param int[] $indexes Highlight indexes.
     * @param float $iou Overlap.
     * @param array[] $trimmed Trimmed highlights by index.
     * @return pair
     */
    private function pair(span $span, array $indexes, float $iou, array $trimmed): pair {
        $tagright = $this->same_tag($span->tag, $trimmed[$indexes[0]]['tag']);
        $accepted = array_filter($indexes, fn(int $index): bool => $span->accepts_fix($trimmed[$index]['fix']));
        $fixright = !$this->usefixes || $accepted;
        $multiplier = ($tagright ? 1.0 : $this->config->tagmultiplier) * ($fixright ? 1.0 : $this->config->fixmultiplier);
        return new pair($span, $indexes, $iou, $tagright, (bool)$fixright, $multiplier);
    }

    /**
     * Assigns the best candidates first; flaws and highlights are used once.
     *
     * @param pair[] $candidates Possible matches.
     * @return pair[] Matches by flaw key.
     */
    private function assign(array $candidates): array {
        usort($candidates, fn(pair $a, pair $b): int => [$b->credit(), $b->iou, $b->span->weight, $a->span->start]
            <=> [$a->credit(), $a->iou, $a->span->weight, $b->span->start]);
        $pairs = [];
        $used = [];
        foreach ($candidates as $candidate) {
            $flaw = $candidate->span->flaw();
            if (!isset($pairs[$flaw]) && !array_intersect($candidate->highlights, $used)) {
                $pairs[$flaw] = $candidate;
                $used = array_merge($used, $candidate->highlights);
            }
        }
        return $pairs;
    }

    /**
     * Works out the state of every highlight.
     *
     * @param highlight[] $highlights Highlights.
     * @param array[] $trimmed Trimmed highlights by index.
     * @param span[] $spans Trimmed spans.
     * @param pair[] $pairs Matches by flaw key.
     * @return array[] States and related spans, both by highlight index.
     */
    private function classify(array $highlights, array $trimmed, array $spans, array $pairs): array {
        $states = [];
        $related = [];
        foreach ($pairs as $pair) {
            foreach ($pair->highlights as $index) {
                $states[$index] = $pair->is_exact() ? match_result::RIGHT : match_result::PARTIAL;
                $related[$index] = $pair->span;
            }
        }
        foreach (array_keys($highlights) as $index) {
            if (!isset($trimmed[$index])) {
                $states[$index] = match_result::BLANK;
            } else if (!isset($states[$index])) {
                [$states[$index], $span] = $this->explain($trimmed[$index]['range'], $spans, $pairs);
                if ($span) {
                    $related[$index] = $span;
                }
            }
        }
        ksort($states);
        return [$states, $related];
    }

    /**
     * Explains a highlight that was not matched by the span it overlaps most.
     *
     * @param int[] $range Trimmed range.
     * @param span[] $spans Trimmed spans.
     * @param pair[] $pairs Matches by flaw key.
     * @return array State and related span or null.
     */
    private function explain(array $range, array $spans, array $pairs): array {
        $best = null;
        $overlap = 0.0;
        foreach ($spans as $span) {
            $touches = $range[0] <= $span->end && $range[1] >= $span->start;
            $iou = $touches ? $this->iou($span, [$range]) : 0.0;
            if ($iou > $overlap) {
                $best = $span;
                $overlap = $iou;
            }
        }
        if (!$best) {
            return [match_result::WRONG, null];
        }
        if (!$best->is_target()) {
            return [match_result::DECOY, $best];
        }
        $found = $pairs[$best->flaw()] ?? null;
        $spare = $found && $found->span->number !== $best->number && $overlap >= $this->config->miniou;
        return [$spare ? match_result::SPARE : match_result::NEAR, $best];
    }
}
