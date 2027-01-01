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
 * Prepares a question written by a teacher for storage.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Normalises source text, tags and marked spans from the form or an import, and checks them.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class authoring {
    /** @var string Clean source text. */
    public readonly string $source;

    /** @var document Source text split into units. */
    public readonly document $document;

    /** @var array[] Tags with the keys label, color and pattern. */
    public readonly array $tags;

    /** @var span[] Marked spans in order of position. */
    public readonly array $spans;

    /**
     * Constructor.
     *
     * @param string $source Source text.
     * @param string $granularity Granularity mode.
     * @param mixed $tags Tag rows.
     * @param array[] $rows Span rows with character positions from and to.
     */
    private function __construct(string $source, string $granularity, mixed $tags, array $rows) {
        $this->source = $source;
        $this->document = new document($source, $granularity);
        $tags = is_array($tags) ? array_values($tags) : [];
        foreach ($rows as $row) {
            $tags[] = ['label' => $row['tag'] ?? ''];
        }
        $this->tags = palette::clean($tags);
        $numbers = array_flip(array_column($this->tags, 'label'));
        $spans = [];
        usort($rows, fn(array $a, array $b): int => [$a['from'], $a['to']] <=> [$b['from'], $b['to']]);
        foreach ($rows as $row) {
            $range = $this->document->units_in($row['from'], $row['to']);
            if ($range) {
                $tag = $numbers[palette::label($row['tag'] ?? '')] ?? null;
                $spans[] = self::make_span(count($spans) + 1, $range, $tag === null ? 0 : $tag + 1, $row);
            }
        }
        $this->spans = $spans;
    }

    /**
     * Reads the question object given to save_question_options() or the form data.
     *
     * The form sends annotationdata (JSON with character positions). Text that was
     * never marked visually may carry quick-tag markup instead. Imports provide the
     * tags and spans as they are stored.
     *
     * @param \stdClass $question Form data or imported question.
     * @return self
     */
    public static function from_question(\stdClass $question): self {
        $source = document::normalise((string)($question->sourcecontent ?? ''));
        $granularity = options::pick(options::GRANULARITY, $question->granularitymode ?? null);
        if (!isset($question->annotationdata)) {
            $rows = self::to_characters(new document($source, $granularity), $question->annotatespans ?? []);
            return new self($source, $granularity, $question->annotatetags ?? [], $rows);
        }
        $data = json_decode((string)$question->annotationdata, true);
        $rows = self::clean_rows($data['spans'] ?? []);
        if (!$rows) {
            $markup = new markup($source);
            $source = $markup->map->text();
            $rows = $markup->spans;
        }
        return new self($source, $granularity, $data['tags'] ?? [], $rows);
    }

    /**
     * Parses markup in a text that may already have marked spans.
     *
     * @param string $source Text with markup.
     * @param mixed $rows Spans already marked.
     * @return array Keys source and spans (character positions).
     */
    public static function parse_markup(string $source, mixed $rows): array {
        $source = document::normalise($source);
        $markup = new markup($source);
        $spans = $markup->spans;
        foreach (self::clean_rows($rows) as $row) {
            $range = $markup->map->map($row['from'], $row['to']);
            if ($range) {
                $spans[] = ['from' => $range[0], 'to' => $range[1]] + $row;
            }
        }
        usort($spans, fn(array $a, array $b): int => $a['from'] <=> $b['from']);
        return ['source' => $markup->map->text(), 'spans' => $spans];
    }

    /**
     * Keeps rows with a usable character range.
     *
     * @param mixed $rows Decoded rows.
     * @return array[]
     */
    public static function clean_rows(mixed $rows): array {
        return array_values(array_filter(
            is_array($rows) ? $rows : [],
            fn($row): bool => is_array($row) && is_int($row['from'] ?? null) && is_int($row['to'] ?? null)
                && $row['from'] >= 0 && $row['to'] > $row['from']
        ));
    }

    /**
     * Converts stored spans to rows with character positions.
     *
     * @param document $document Source text.
     * @param array $spans Stored spans; tag is the label.
     * @return array[]
     */
    public static function to_characters(document $document, array $spans): array {
        $rows = [];
        foreach ($spans as $span) {
            $span = (array)$span;
            $start = (int)$span['startindex'];
            $end = (int)$span['endindex'];
            if ($start < 0 || $end < $start || $end >= $document->count()) {
                continue;
            }
            [$from, $to] = $document->characters($start, $end);
            $rows[] = [
                'from' => $from,
                'to' => $to,
                'type' => $span['spantype'],
                'tag' => (string)($span['tag'] ?? ''),
                'weight' => (float)$span['weight'],
                'group' => (int)($span['groupid'] ?? 0),
                'fix' => (string)($span['expectedfix'] ?? ''),
                'fixregex' => (bool)($span['fixregex'] ?? false),
                'feedback' => (string)($span['feedback'] ?? ''),
            ];
        }
        return $rows;
    }

    /**
     * Creates a span from a row.
     *
     * @param int $number Number of the span.
     * @param int[] $range Unit range.
     * @param int $tag Tag number.
     * @param array $row Row.
     * @return span
     */
    private static function make_span(int $number, array $range, int $tag, array $row): span {
        $decoy = ($row['type'] ?? '') === span::DISTRACTOR;
        $weight = min(1000.0, max(0.0, (float)($row['weight'] ?? 1)));
        return new span(
            $number,
            $decoy ? span::DISTRACTOR : span::TARGET,
            $range[0],
            $range[1],
            $tag,
            $decoy ? 0.0 : ($weight ?: 1.0),
            $decoy ? 0 : max(0, (int)($row['group'] ?? 0)),
            trim(clean_param((string)($row['fix'] ?? ''), PARAM_RAW)),
            !empty($row['fixregex']),
            trim(clean_param((string)($row['feedback'] ?? ''), PARAM_RAW))
        );
    }

    /**
     * Checks the question.
     *
     * @param string $interaction Interaction mode.
     * @param config $config Grading parameters.
     * @param bool $kofn Whether the K of N method is used.
     * @return string[] Messages by form field.
     */
    public function errors(string $interaction, config $config, bool $kofn): array {
        $errors = [];
        $source = $this->source_error($config);
        if ($source) {
            $errors['sourcecontent'] = $source;
        }
        $marks = $source ? '' : $this->marks_error($interaction, $config);
        if ($marks) {
            $errors['annotationpanel'] = $marks;
        }
        $flaws = array_unique(array_map(fn(span $span): string => $span->flaw(), $this->targets()));
        if ($kofn && $flaws && $config->targetk > count($flaws)) {
            $errors['targetk'] = get_string('error_targetk', 'qtype_annotate', count($flaws));
        }
        return $errors;
    }

    /**
     * Checks the source text.
     *
     * @param config $config Grading parameters.
     * @return string Message, empty when all is well.
     */
    private function source_error(config $config): string {
        if (trim($this->source) === '') {
            return get_string('error_nosource', 'qtype_annotate');
        }
        if (\core_text::strlen($this->source) > options::max_source()) {
            return get_string('error_sourcelong', 'qtype_annotate', options::max_source());
        }
        if ($config->usevariants && (new variants($this->source))->count() > variants::MAX) {
            return get_string('error_variants', 'qtype_annotate', variants::MAX);
        }
        return '';
    }

    /**
     * Checks the marked spans.
     *
     * @param string $interaction Interaction mode.
     * @param config $config Grading parameters.
     * @return string Message, empty when all is well.
     */
    private function marks_error(string $interaction, config $config): string {
        $targets = $this->targets();
        if (!$targets) {
            return get_string('error_notargets', 'qtype_annotate');
        }
        if ($interaction === 'presegmented' && $this->has_overlap()) {
            return get_string('error_overlap', 'qtype_annotate');
        }
        $places = [];
        foreach ($targets as $span) {
            $flaw = $places[$span->start . '-' . $span->end] ??= $span->flaw();
            if ($flaw !== $span->flaw()) {
                return get_string('error_sameplace', 'qtype_annotate');
            }
        }
        foreach ($targets as $span) {
            if ($span->fixregex && $span->fix !== '' && @preg_match(span::regex($span->fix), '') === false) {
                return get_string('error_regex', 'qtype_annotate', s($span->fix));
            }
        }
        $ranges = array_map(fn(span $span): array => $this->document->characters($span->start, $span->end), $targets);
        if ($config->usevariants && !(new variants($this->source))->always_keeps_one($ranges)) {
            return get_string('error_varianttargets', 'qtype_annotate');
        }
        return '';
    }

    /**
     * Flaws among the marked spans.
     *
     * @return span[]
     */
    private function targets(): array {
        return array_values(array_filter($this->spans, fn(span $span): bool => $span->is_target()));
    }

    /**
     * Whether two marked spans share a unit.
     *
     * @return bool
     */
    private function has_overlap(): bool {
        $end = -1;
        foreach ($this->spans as $span) {
            if ($span->start <= $end) {
                return true;
            }
            $end = max($end, $span->end);
        }
        return false;
    }
}
