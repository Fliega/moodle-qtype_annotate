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
 * Renders the source text as numbered lines of units.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\output;

use html_writer;
use qtype_annotate\local\document;
use qtype_annotate\local\syntax;

/**
 * Builds the HTML of a source text, optionally with marked ranges.
 *
 * Line numbers are drawn by CSS so that they never end up in a selection.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class text_view {
    /** @var array[] Coloured character ranges. */
    private readonly array $colours;

    /** @var int Index of the first coloured range that may still apply. */
    private int $cursor = 0;

    /**
     * Constructor.
     *
     * @param document $document Source text.
     * @param string $language Language for syntax colours.
     */
    public function __construct(
        /** @var document Source text. */
        private readonly document $document,
        string $language
    ) {
        $this->colours = syntax::ranges($document->text, $language);
    }

    /**
     * Renders the text.
     *
     * The compact form is for text that is only read: it joins the characters that look the same, so a long text
     * with many highlights stays small. It has no units to select and keeps only the numbers of the marks.
     *
     * @param mark[] $marks Ranges to mark; the first one wins where they overlap.
     * @param bool $compact Whether to join neighbouring units that look the same.
     * @return string HTML.
     */
    public function render(array $marks = [], bool $compact = false): string {
        $this->cursor = 0;
        if ($compact) {
            return $this->lines($this->runs($marks, $this->owners($marks)));
        }
        $owner = $this->owners($marks);
        $lines = [''];
        $position = 0;
        foreach ($this->document->units() as $index => $unit) {
            $previous = $owner[$index - 1] ?? null;
            $joined = $previous !== null && $previous === ($owner[$index] ?? null) ? $marks[$previous] : null;
            $this->add_gap($lines, $position, $unit['start'], $index - 1, $joined);
            $mark = isset($owner[$index]) ? $marks[$owner[$index]] : null;
            $last = $mark && ($owner[$index + 1] ?? null) !== $owner[$index];
            $lines[count($lines) - 1] .= $this->unit($index, $unit, $mark, $mark && $previous !== $owner[$index], $last);
            if ($unit['text'] === "\n") {
                $lines[] = '';
            }
            $position = $unit['start'] + $unit['length'];
        }
        $this->add_gap($lines, $position, \core_text::strlen($this->document->text), -1, null);
        return $this->lines($lines);
    }

    /**
     * Wraps lines with their numbers.
     *
     * @param string[] $lines HTML of each line.
     * @return string HTML.
     */
    private function lines(array $lines): string {
        $output = '';
        foreach ($lines as $number => $line) {
            $gutter = html_writer::span('', 'qtann-gutter', ['aria-hidden' => 'true', 'data-n' => $number + 1]);
            $output .= html_writer::div($gutter . html_writer::span($line, 'qtann-code'), 'qtann-line');
        }
        return $output;
    }

    /**
     * Builds the lines of the compact form.
     *
     * @param mark[] $marks Marks.
     * @param int[] $owner Mark index by unit.
     * @return string[] HTML of each line.
     */
    private function runs(array $marks, array $owner): array {
        // Pieces of text that look the same: start, end, and the mark index or null.
        $runs = [];
        $position = 0;
        foreach ($this->document->units() as $index => $unit) {
            $joined = isset($owner[$index - 1]) && $owner[$index - 1] === ($owner[$index] ?? null);
            $this->extend($runs, $position, $unit['start'], $joined ? $owner[$index] : null);
            $position = $unit['start'] + $unit['length'];
            $this->extend($runs, $unit['start'], $position, $owner[$index] ?? null);
        }
        $this->extend($runs, $position, \core_text::strlen($this->document->text), null);
        $lines = [''];
        foreach ($runs as [$from, $to, $owned]) {
            $pieces = explode("\n", \core_text::substr($this->document->text, $from, $to - $from));
            $mark = $owned === null ? null : $marks[$owned];
            foreach ($pieces as $number => $piece) {
                if ($number > 0) {
                    $lines[] = '';
                    $from++;
                }
                $html = $this->colour($from, $piece);
                if ($mark && $piece !== '') {
                    $last = $number === count($pieces) - 1;
                    $html = $this->run($html, $mark, $number === 0, $last);
                }
                $lines[count($lines) - 1] .= $html;
                $from += \core_text::strlen($piece);
            }
        }
        return $lines;
    }

    /**
     * Adds a piece of text to the runs, joining it to the last run when it looks the same.
     *
     * @param array[] $runs Runs so far.
     * @param int $from First character.
     * @param int $to Character after the last one.
     * @param int|null $owned Index of the mark on the piece.
     */
    private function extend(array &$runs, int $from, int $to, ?int $owned): void {
        if ($to <= $from) {
            return;
        }
        $last = count($runs) - 1;
        if ($last >= 0 && $runs[$last][2] === $owned && $runs[$last][1] === $from) {
            $runs[$last][1] = $to;
        } else {
            $runs[] = [$from, $to, $owned];
        }
    }

    /**
     * Wraps a marked piece of a line.
     *
     * @param string $html Coloured text.
     * @param mark $mark Mark.
     * @param bool $first Whether the mark starts here.
     * @param bool $last Whether the mark ends here.
     * @return string HTML.
     */
    private function run(string $html, mark $mark, bool $first, bool $last): string {
        $attributes = ['style' => $mark->style(), 'data-mark' => $mark->reference];
        if ($last && $mark->badge !== '') {
            $attributes['data-badge'] = $mark->badge;
        }
        $classes = 'qtann-u ' . $mark->classes() . ($first ? ' qtann-first' : '') . ($last ? ' qtann-last' : '');
        return html_writer::span($html, $classes, $attributes);
    }

    /**
     * Finds the mark shown on every unit.
     *
     * @param mark[] $marks Marks.
     * @return int[] Mark index by unit.
     */
    private function owners(array $marks): array {
        $owner = [];
        foreach ($marks as $index => $mark) {
            for ($unit = $mark->start; $unit <= $mark->end; $unit++) {
                $owner[$unit] ??= $index;
            }
        }
        return $owner;
    }

    /**
     * Adds the white space between two units, starting new lines where needed.
     *
     * @param string[] $lines Lines so far.
     * @param int $from First character.
     * @param int $to Character after the last one.
     * @param int $before Unit before the gap.
     * @param mark|null $mark Mark that covers both neighbours.
     */
    private function add_gap(array &$lines, int $from, int $to, int $before, ?mark $mark): void {
        if ($to <= $from) {
            return;
        }
        $pieces = explode("\n", \core_text::substr($this->document->text, $from, $to - $from));
        foreach ($pieces as $number => $piece) {
            if ($number > 0) {
                $lines[] = '';
            }
            if ($piece !== '') {
                $attributes = ['data-g' => $before] + ($mark ? ['style' => $mark->style()] : []);
                $class = 'qtann-g' . ($mark ? ' ' . $mark->classes() : '');
                $lines[count($lines) - 1] .= html_writer::span(s($piece), $class, $attributes);
            }
        }
    }

    /**
     * Renders one unit.
     *
     * @param int $index Unit index.
     * @param array $unit Unit.
     * @param mark|null $mark Mark on this unit.
     * @param bool $first Whether the mark starts here.
     * @param bool $last Whether the mark ends here.
     * @return string HTML.
     */
    private function unit(int $index, array $unit, ?mark $mark, bool $first, bool $last): string {
        $attributes = ['data-i' => $index];
        $classes = 'qtann-u';
        if ($mark) {
            $classes .= ' ' . $mark->classes() . ($first ? ' qtann-first' : '') . ($last ? ' qtann-last' : '');
            $attributes['style'] = $mark->style();
            $attributes['data-mark'] = $mark->reference;
            if ($last && $mark->badge !== '') {
                $attributes['data-badge'] = $mark->badge;
            }
        }
        $content = $unit['text'] === "\n" ? '' : $this->colour($unit['start'], $unit['text']);
        return html_writer::span($content, $classes, $attributes);
    }

    /**
     * Wraps the coloured parts of a text.
     *
     * @param int $from Position of the text in the source.
     * @param string $text Text.
     * @return string HTML.
     */
    private function colour(int $from, string $text): string {
        $to = $from + \core_text::strlen($text);
        while (isset($this->colours[$this->cursor]) && $this->colours[$this->cursor][1] <= $from) {
            $this->cursor++;
        }
        $output = '';
        $position = $from;
        for ($i = $this->cursor; isset($this->colours[$i]) && $this->colours[$i][0] < $to; $i++) {
            [$start, $end, $kind] = $this->colours[$i];
            $start = max($start, $from);
            $end = min($end, $to);
            $output .= s(\core_text::substr($text, $position - $from, $start - $position));
            $output .= html_writer::span(s(\core_text::substr($text, $start - $from, $end - $start)), 'qtann-' . $kind);
            $position = $end;
        }
        return $output . s(\core_text::substr($text, $position - $from, $to - $position));
    }
}
