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
use qtype_annotate\local\report\flaw_count;
use qtype_annotate\local\report\missed_flaws;

/**
 * Table of the flaws a class missed most often.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class missed_flaws_page implements \core\output\renderable, \core\output\templatable {
    /** @var int Longest excerpt of a flaw in characters. */
    private const EXCERPT = 120;

    /**
     * Constructor.
     *
     * @param answer_reader $reader Reader that fed the counter.
     * @param missed_flaws $report Counted flaws.
     */
    public function __construct(
        /** @var answer_reader Reader. */
        private readonly answer_reader $reader,
        /** @var missed_flaws Counted flaws. */
        private readonly missed_flaws $report
    ) {
    }

    #[\Override]
    public function export_for_template(renderer_base $output): array {
        $counts = $this->report->counts();
        $versions = self::versions($counts);
        $rows = array_map(
            fn(flaw_count $count): array => self::row($count, count($versions[$count->entryid]) > 1),
            $counts
        );
        return [
            'rows' => $rows,
            'hasrows' => (bool)$rows,
            'answers' => $this->reader->answers,
            'blank' => $this->reader->blank,
        ];
    }

    /**
     * Column names and rows for a CSV download.
     *
     * @return array[] Header and rows.
     */
    public function csv(): array {
        $header = [
            get_string('question'),
            get_string('version'),
            get_string('report_column_line', 'qtype_annotate'),
            get_string('type_target', 'qtype_annotate'),
            get_string('report_column_tags', 'qtype_annotate'),
            get_string('report_column_answers', 'qtype_annotate'),
            get_string('response_missed', 'qtype_annotate'),
            get_string('response_partial', 'qtype_annotate'),
            get_string('response_right', 'qtype_annotate'),
        ];
        $rows = array_map(fn(flaw_count $count): array => [
            format_string($count->question, true, ['escape' => false]),
            $count->version,
            $count->line,
            implode(' | ', $count->texts),
            implode(', ', $count->tags),
            $count->answers(),
            $count->missed,
            $count->partial,
            $count->found,
        ], $this->report->counts());
        return [$header, $rows];
    }

    /**
     * Versions seen of each question.
     *
     * @param object[] $counts Counts with the properties entryid and version.
     * @return array[] Versions by question bank entry id.
     */
    public static function versions(array $counts): array {
        $versions = [];
        foreach ($counts as $count) {
            $versions[$count->entryid][$count->version] = true;
        }
        return $versions;
    }

    /**
     * Template data of one flaw.
     *
     * @param flaw_count $count Counts.
     * @param bool $showversion Whether students saw different versions of the question.
     * @return array
     */
    private static function row(flaw_count $count, bool $showversion): array {
        $texts = array_map([self::class, 'excerpt'], $count->texts);
        return [
            'texts' => array_map(
                fn(string $text, int $index): array => ['text' => $text, 'first' => $index === 0],
                $texts,
                array_keys($texts)
            ),
            'line' => $count->line,
            'tags' => $count->tags,
            'question' => format_string($count->question),
            'version' => $showversion ? $count->version : 0,
            'missed' => self::cell($count, $count->missed),
            'partial' => self::cell($count, $count->partial),
            'found' => self::cell($count, $count->found),
        ];
    }

    /**
     * Template data of one outcome.
     *
     * @param flaw_count $count Counts.
     * @param int $number Answers with this outcome.
     * @return array
     */
    private static function cell(flaw_count $count, int $number): array {
        return [
            'count' => $number,
            'total' => $count->answers(),
            'percent' => (int)round(100 * $count->share($number)),
        ];
    }

    /**
     * Shortens a marked text to one line.
     *
     * @param string $text Marked text.
     * @return string
     */
    public static function excerpt(string $text): string {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        return \core_text::strlen($text) > self::EXCERPT ? \core_text::substr($text, 0, self::EXCERPT - 1) . '…' : $text;
    }
}
