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

namespace qtype_annotate\output;

use core\output\renderer_base;
use qtype_annotate\local\report\answer_reader;
use qtype_annotate\local\report\heat_map;
use qtype_annotate\local\report\mistake_count;
use qtype_annotate\local\report\wrong_highlights;

/**
 * Tables and heat maps of what a class highlighted by mistake.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class wrong_highlights_page implements \core\output\renderable, \core\output\templatable {
    /** @var int Most places shown on the page; the download has all. */
    public const PLACES = 50;
    /** @var int Most heat maps shown on the page. */
    public const MAPS = 10;
    /** @var int Number of shades in a heat map. */
    private const LEVELS = 4;

    /**
     * Constructor.
     *
     * @param answer_reader $reader Reader that fed the counter.
     * @param wrong_highlights $report Counted mistakes.
     */
    public function __construct(
        /** @var answer_reader Reader. */
        private readonly answer_reader $reader,
        /** @var wrong_highlights Counted mistakes. */
        private readonly wrong_highlights $report
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $decoys = $this->report->decoys();
        $places = $this->report->places();
        $maps = $this->report->maps();
        $versions = missed_flaws_page::versions(array_merge($decoys, $places, $maps));
        $decoyrows = array_map(fn(mistake_count $count): array => $this->row($count, $versions), $decoys);
        $placerows = array_map(
            fn(mistake_count $count): array => $this->row($count, $versions),
            array_slice($places, 0, self::PLACES)
        );
        $maprows = array_map(fn(heat_map $map): array => $this->map($map, $versions), array_slice($maps, 0, self::MAPS));
        $tables = [];
        if ($decoyrows) {
            $tables[] = self::table('decoys', get_string('type_distractor', 'qtype_annotate'), $decoyrows);
        }
        if ($placerows) {
            $tables[] = self::table('places', get_string('report_column_text', 'qtype_annotate'), $placerows);
        }
        return [
            'answers' => $this->reader->answers,
            'blank' => $this->reader->blank,
            'tables' => $tables,
            'hastables' => (bool)$tables,
            'moreplaces' => max(0, count($places) - self::PLACES),
            'maps' => $maprows,
            'hasmaps' => (bool)$maprows,
        ];
    }

    /**
     * Template data of one table.
     *
     * @param string $region Name of the table: decoys or places.
     * @param string $first Header of the first column.
     * @param array[] $rows Rows.
     * @return array
     */
    private static function table(string $region, string $first, array $rows): array {
        return [
            'region' => $region,
            'heading' => get_string('report_' . $region, 'qtype_annotate'),
            'caption' => get_string('report_' . $region . '_caption', 'qtype_annotate'),
            'first' => $first,
            'rows' => $rows,
        ];
    }

    /**
     * Column names and rows for a CSV download, decoys first.
     *
     * @return array[] Header and rows.
     */
    public function csv(): array {
        $header = [
            get_string('report_column_kind', 'qtype_annotate'),
            get_string('question'),
            get_string('version'),
            get_string('report_column_variant', 'qtype_annotate'),
            get_string('report_column_line', 'qtype_annotate'),
            get_string('report_column_text', 'qtype_annotate'),
            get_string('report_column_chosen', 'qtype_annotate'),
            get_string('report_column_answers', 'qtype_annotate'),
            get_string('report_column_marked', 'qtype_annotate'),
        ];
        $rows = [];
        foreach (array_merge($this->report->decoys(), $this->report->places()) as $count) {
            $tags = [];
            foreach ($count->sorted_tags() as $label => $number) {
                $tags[] = $label . ' (' . $number . ')';
            }
            $rows[] = [
                get_string('report_kind_' . $count->kind, 'qtype_annotate'),
                format_string($count->question, true, ['escape' => false]),
                $count->version,
                $count->variant ?: '',
                $count->line,
                $count->text,
                implode(', ', $tags),
                $count->answers,
                $count->hits,
            ];
        }
        return [$header, $rows];
    }

    /**
     * Template data of one place.
     *
     * @param mistake_count $count Counts.
     * @param array[] $versions Versions seen by question bank entry id.
     * @return array
     */
    private function row(mistake_count $count, array $versions): array {
        $tags = [];
        foreach ($count->sorted_tags() as $label => $number) {
            $tags[] = ['label' => $label, 'count' => $number];
        }
        return [
            'text' => missed_flaws_page::excerpt($count->text),
            'line' => $count->line,
            'near' => $count->kind === mistake_count::NEAR,
            'question' => format_string($count->question),
            'version' => count($versions[$count->entryid]) > 1 ? $count->version : 0,
            'variant' => $count->variant && $this->report->variants($count->questionid) > 1 ? $count->variant : 0,
            'tags' => $tags,
            'hastags' => (bool)$tags,
            'count' => $count->hits,
            'total' => $count->answers,
            'percent' => (int)round(100 * $count->share()),
        ];
    }

    /**
     * Template data of one heat map. Every shade carries the number of answers as a badge.
     *
     * @param heat_map $map Counts by unit.
     * @param array[] $versions Versions seen by question bank entry id.
     * @return array
     */
    private function map(heat_map $map, array $versions): array {
        $peak = $map->peak();
        $marks = [];
        foreach ($map->runs() as [$start, $end, $count]) {
            $level = max(1, (int)ceil(self::LEVELS * $count / $peak));
            $marks[] = new mark($start, $end, 'heat' . $level, (string)$count);
        }
        return [
            'question' => format_string($map->question),
            'version' => count($versions[$map->entryid]) > 1 ? $map->version : 0,
            'variant' => $this->report->variants($map->questionid) > 1 ? $map->variant : 0,
            'answers' => $map->answers,
            'text' => (new text_view($map->document, $map->language))->render($marks, true),
        ];
    }
}
