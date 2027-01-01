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
 * Question definition class.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_annotate\grading\base_grader;
use qtype_annotate\grading\match_result;
use qtype_annotate\grading\matcher;
use qtype_annotate\local\config;
use qtype_annotate\local\document;
use qtype_annotate\local\highlight;
use qtype_annotate\local\response;
use qtype_annotate\local\span;
use qtype_annotate\local\variants;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/questionbase.php');

/**
 * An annotate question during an attempt.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate_question extends question_graded_automatically {
    /** @var string Source text as written by the teacher. */
    public string $sourcecontent = '';
    /** @var string Language for syntax colours. */
    public string $syntaxlang = 'plain';
    /** @var string Granularity mode. */
    public string $granularitymode = document::TOKEN;
    /** @var string Interaction mode. */
    public string $interactionmode = 'freeform';
    /** @var string Grading method. */
    public string $gradingmethod = 'iou';
    /** @var bool Whether students see how many flaws there are. */
    public bool $showtargetcount = false;
    /** @var string|null Grading parameters as stored. */
    public ?string $gradingconfig = null;
    /** @var config Grading parameters. */
    public config $config;
    /** @var string[][] Tags with the keys label, color and pattern, numbered from 1. */
    public array $annotatetags = [];
    /** @var span[] Marked spans in the source text. */
    public array $spans = [];

    /** @var document|null Text shown in this attempt. */
    private ?document $document = null;
    /** @var span[] Marked spans in the text shown in this attempt. */
    private array $attemptspans = [];

    #[\Override]
    public function make_behaviour(question_attempt $qa, $preferredbehaviour) {
        if ($this->gradingmethod === 'hybrid') {
            return question_engine::make_behaviour('manualgraded', $qa, $preferredbehaviour);
        }
        return parent::make_behaviour($qa, $preferredbehaviour);
    }

    #[\Override]
    public function get_num_variants() {
        return $this->config->usevariants ? (new variants($this->sourcecontent))->count() : 1;
    }

    #[\Override]
    public function start_attempt(question_attempt_step $step, $variant) {
        $step->set_qt_var('_variant', $variant);
        $this->prepare((int)$variant);
    }

    #[\Override]
    public function apply_attempt_state(question_attempt_step $step) {
        $this->prepare((int)($step->get_qt_var('_variant') ?? 1));
    }

    /**
     * Builds the text of a variant and moves the marked spans to it.
     *
     * @param int $variant Variant number.
     */
    private function prepare(int $variant): void {
        if (!$this->config->usevariants) {
            $this->document = new document($this->sourcecontent, $this->granularitymode);
            $this->attemptspans = $this->spans;
            return;
        }
        $original = new document($this->sourcecontent, $this->granularitymode);
        $map = (new variants($this->sourcecontent))->pick($variant);
        $this->document = new document($map->text(), $this->granularitymode);
        $this->attemptspans = [];
        foreach ($this->spans as $span) {
            [$from, $to] = $original->characters($span->start, $span->end);
            $range = $map->map($from, $to);
            $units = $range ? $this->document->units_in($range[0], $range[1]) : null;
            if ($units) {
                $this->attemptspans[] = $span->at($units[0], $units[1]);
            }
        }
    }

    /**
     * Text shown in this attempt.
     *
     * @return document
     */
    public function document(): document {
        if ($this->document === null) {
            $this->prepare(1);
        }
        return $this->document;
    }

    /**
     * Marked spans that exist in this attempt.
     *
     * @return span[]
     */
    public function attempt_spans(): array {
        $this->document();
        return $this->attemptspans;
    }

    /**
     * Whether students choose a tag for each highlight.
     *
     * @return bool
     */
    public function uses_tags(): bool {
        return $this->interactionmode !== 'notags' && $this->annotatetags;
    }

    /**
     * Whether students propose corrections.
     *
     * @return bool
     */
    public function uses_fixes(): bool {
        return $this->interactionmode === 'findfix';
    }

    /**
     * Ranges students can toggle in pre-segmented mode.
     *
     * @return int[][] First and last unit of each chunk.
     */
    public function chunks(): array {
        $document = $this->document();
        if ($document->granularity === document::LINE) {
            $lines = array_filter(range(0, $document->count() - 1), fn(int $line): bool => !$document->is_blank($line));
            return array_map(fn(int $line): array => [$line, $line], array_values($lines));
        }
        return array_map(fn(span $span): array => [$span->start, $span->end], $this->attempt_spans());
    }

    /**
     * Highlights in a response.
     *
     * @param array $response Response.
     * @return highlight[]
     */
    public function highlights(array $response): array {
        return response::decode(
            isset($response['answer']) ? (string)$response['answer'] : null,
            $this->document()->count(),
            $this->uses_tags() ? count($this->annotatetags) : 0
        );
    }

    /**
     * Matcher for this attempt.
     *
     * @return matcher
     */
    private function matcher(): matcher {
        $checkfixes = $this->uses_fixes() && $this->gradingmethod !== 'hybrid';
        return new matcher($this->document(), $this->config, (bool)$this->uses_tags(), $checkfixes);
    }

    /**
     * Compares a response with the marked spans.
     *
     * @param array $response Response.
     * @return match_result
     */
    public function match(array $response): match_result {
        return $this->matcher()->match($this->attempt_spans(), $this->highlights($response));
    }

    /**
     * Fraction calculated for a response, also for questions that are graded by hand.
     *
     * @param array $response Response.
     * @return float
     */
    public function calculate_fraction(array $response): float {
        $grader = base_grader::create($this->gradingmethod, $this->matcher(), $this->config);
        return $grader->grade($this->attempt_spans(), $this->highlights($response));
    }

    #[\Override]
    public function get_expected_data() {
        return ['answer' => PARAM_RAW];
    }

    /**
     * One span per flaw: of several alternatives, the one with the highest weight.
     *
     * @return span[]
     */
    private function heaviest_flaws(): array {
        $best = [];
        foreach ($this->attempt_spans() as $span) {
            $current = $best[$span->flaw()] ?? null;
            if ($span->is_target() && (!$current || $span->weight > $current->weight)) {
                $best[$span->flaw()] = $span;
            }
        }
        return $best;
    }

    #[\Override]
    public function get_correct_response() {
        $highlights = [];
        foreach ($this->heaviest_flaws() as $span) {
            $fix = $this->uses_fixes() && !$span->fixregex ? $span->fix : '';
            $tag = $this->uses_tags() ? ($span->tag ?: 1) : 0;
            $highlight = new highlight($span->start, $span->end, $tag, $fix);
            if (!array_filter($highlights, fn(highlight $other): bool => $highlight->overlaps($other))) {
                $highlights[] = $highlight;
            }
        }
        return ['answer' => response::encode($highlights)];
    }

    #[\Override]
    public function is_gradable_response(array $response) {
        return (bool)$this->highlights($response);
    }

    #[\Override]
    public function is_complete_response(array $response) {
        return $this->get_validation_error($response) === '';
    }

    #[\Override]
    public function get_validation_error(array $response) {
        $highlights = $this->highlights($response);
        if (!$highlights) {
            return get_string('pleasehighlight', 'qtype_annotate');
        }
        $untagged = array_filter($highlights, fn(highlight $highlight): bool => $highlight->tag === 0);
        return $this->uses_tags() && $untagged ? get_string('pleasetag', 'qtype_annotate') : '';
    }

    #[\Override]
    public function is_same_response(array $prevresponse, array $newresponse) {
        return question_utils::arrays_same_at_key_missing_is_blank($prevresponse, $newresponse, 'answer');
    }

    #[\Override]
    public function summarise_response(array $response) {
        $parts = array_map(fn(highlight $highlight): string => $this->describe($highlight), $this->highlights($response));
        // An emptied answer is an empty text. With null, the history of the attempt shows "Saved: {$a}".
        return $parts || isset($response['answer']) ? implode('; ', $parts) : null;
    }

    /**
     * Response for test generators, which pass the submitted JSON because a summary has no positions.
     *
     * @param string $summary Submitted JSON.
     * @return array
     */
    #[\Override]
    public function un_summarise_response(string $summary) {
        return ['answer' => $summary];
    }

    /**
     * Describes a highlight in plain text.
     *
     * @param highlight $highlight Highlight.
     * @return string
     */
    private function describe(highlight $highlight): string {
        $text = preg_replace('/\s+/u', ' ', $this->document()->text_between($highlight->start, $highlight->end));
        $label = $highlight->tag ? ' [' . $this->annotatetags[$highlight->tag]['label'] . ']' : '';
        return '"' . $text . '"' . $label . ($highlight->fix === '' ? '' : ' → ' . $highlight->fix);
    }

    #[\Override]
    public function get_question_summary() {
        return parent::get_question_summary() . "\n" . $this->document()->text;
    }

    #[\Override]
    public function get_num_parts_right(array $response) {
        $match = $this->match($response);
        return [$match->exact(), count($match->flaws)];
    }

    #[\Override]
    public function clear_wrong_from_response(array $response) {
        $states = $this->match($response)->states;
        $kept = array_filter(
            $this->highlights($response),
            fn(int $index): bool => $states[$index] === match_result::RIGHT,
            ARRAY_FILTER_USE_KEY
        );
        $response['answer'] = response::encode(array_values($kept));
        return $response;
    }

    #[\Override]
    public function grade_response(array $response) {
        $fraction = $this->calculate_fraction($response);
        return [$fraction, question_state::graded_state_for_fraction($fraction)];
    }

    #[\Override]
    public function classify_response(array $response) {
        $match = $this->match($response);
        $classified = [];
        foreach (array_keys($match->flaws) as $key) {
            $pair = $match->pairs[$key] ?? null;
            if (!$this->highlights($response)) {
                $classified[$key] = question_classified_response::no_response();
                continue;
            }
            $class = $pair ? ($pair->is_exact() ? 'right' : 'partial') : 'missed';
            $classified[$key] = new question_classified_response(
                $class,
                get_string('response_' . $class, 'qtype_annotate'),
                $pair ? $pair->credit() : 0
            );
        }
        return $classified;
    }

    #[\Override]
    public function validate_can_regrade_with_other_version(question_definition $otherversion): ?string {
        $message = parent::validate_can_regrade_with_other_version($otherversion);
        if ($message !== null) {
            return $message;
        }
        $sametext = $this->sourcecontent === $otherversion->sourcecontent
            && $this->granularitymode === $otherversion->granularitymode
            && $this->config->usevariants === $otherversion->config->usevariants;
        if (!$sametext || count($this->annotatetags) !== count($otherversion->annotatetags)) {
            return get_string('error_regrade', 'qtype_annotate');
        }
        // Highlights hold the number of their tag, so a tag may be renamed but not moved.
        $labels = array_column($this->annotatetags, 'label');
        foreach (array_column($otherversion->annotatetags, 'label') as $index => $label) {
            $found = array_search($label, $labels, true);
            if ($found !== false && $found !== $index) {
                return get_string('error_regrade', 'qtype_annotate');
            }
        }
        return null;
    }
}
