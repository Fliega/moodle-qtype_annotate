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
 * Maps character positions from one text to a rewritten copy of it.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Maps character ranges of a text to a copy in which some parts were left out.
 *
 * Built by copying the kept parts in order; both the markup parser and the
 * variant picker use it to move marked ranges along with their text.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class position_map {
    /** @var string Text copied so far. */
    private string $text = '';

    /** @var int Length of the copied text. */
    private int $length = 0;

    /** @var int[][] Kept parts as old start, length and new start. */
    private array $pieces = [];

    /**
     * Constructor.
     *
     * @param string $source Text to copy from.
     */
    public function __construct(
        /** @var string Text to copy from. */
        private readonly string $source
    ) {
    }

    /**
     * Copies a part of the source.
     *
     * @param int $from First character.
     * @param int $to Character after the last one.
     */
    public function keep(int $from, int $to): void {
        if ($to <= $from) {
            return;
        }
        $this->pieces[] = [$from, $to - $from, $this->length];
        $this->text .= \core_text::substr($this->source, $from, $to - $from);
        $this->length += $to - $from;
    }

    /**
     * Text assembled from the kept parts.
     *
     * @return string
     */
    public function text(): string {
        return $this->text;
    }

    /**
     * Length of the assembled text in characters.
     *
     * @return int
     */
    public function length(): int {
        return $this->length;
    }

    /**
     * New position of a range.
     *
     * @param int $from First character in the source.
     * @param int $to Character after the last one.
     * @return int[]|null Range in the new text, null when nothing of it was kept.
     */
    public function map(int $from, int $to): ?array {
        $start = null;
        $end = null;
        foreach ($this->pieces as [$old, $length, $new]) {
            $first = max($from, $old);
            $last = min($to, $old + $length);
            if ($first < $last) {
                $start ??= $new + $first - $old;
                $end = $new + $last - $old;
            }
        }
        return $start === null ? null : [$start, $end];
    }
}
