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
 * A flaw or decoy marked by the teacher.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * A marked range in the source text: something to find, or a decoy.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class span {
    /** @var string Flaw the student should find. */
    public const TARGET = 'target';
    /** @var string Decoy that only looks like a flaw. */
    public const DISTRACTOR = 'distractor';

    /**
     * Constructor.
     *
     * @param int $number Position in the question's span list, from 1.
     * @param string $type One of the class constants.
     * @param int $start First unit.
     * @param int $end Last unit.
     * @param int $tag Tag number, 0 when any tag is right.
     * @param float $weight Weight of the flaw.
     * @param int $group Flaws with the same group number are alternatives, 0 for none.
     * @param string $fix Expected correction.
     * @param bool $fixregex Whether the correction is a regular expression.
     * @param string $feedback Feedback in plain text.
     */
    public function __construct(
        /** @var int Position in the question's span list, from 1. */
        public readonly int $number,
        /** @var string Span type. */
        public readonly string $type,
        /** @var int First unit. */
        public readonly int $start,
        /** @var int Last unit. */
        public readonly int $end,
        /** @var int Tag number. */
        public readonly int $tag = 0,
        /** @var float Weight. */
        public readonly float $weight = 1.0,
        /** @var int Group of alternatives. */
        public readonly int $group = 0,
        /** @var string Expected correction. */
        public readonly string $fix = '',
        /** @var bool Whether the correction is a regular expression. */
        public readonly bool $fixregex = false,
        /** @var string Feedback. */
        public readonly string $feedback = ''
    ) {
    }

    /**
     * Whether this is a flaw to find.
     *
     * @return bool
     */
    public function is_target(): bool {
        return $this->type === self::TARGET;
    }

    /**
     * Copy of this span at another position.
     *
     * @param int $start First unit.
     * @param int $end Last unit.
     * @return self
     */
    public function at(int $start, int $end): self {
        return new self(
            $this->number,
            $this->type,
            $start,
            $end,
            $this->tag,
            $this->weight,
            $this->group,
            $this->fix,
            $this->fixregex,
            $this->feedback
        );
    }

    /**
     * Identifies the flaw: alternatives share one key.
     *
     * @return string
     */
    public function flaw(): string {
        return $this->group ? 'g' . $this->group : 's' . $this->number;
    }

    /**
     * Whether a proposed correction is acceptable.
     *
     * @param string $answer Correction written by the student.
     * @return bool True as well when no correction is expected.
     */
    public function accepts_fix(string $answer): bool {
        if ($this->fix === '') {
            return true;
        }
        $answer = self::squash($answer);
        if ($this->fixregex) {
            return @preg_match(self::regex($this->fix), $answer) === 1;
        }
        return $answer === self::squash($this->fix);
    }

    /**
     * Wraps a teacher's expression so that it has to match the whole correction.
     *
     * @param string $expression Expression without delimiters.
     * @return string
     */
    public static function regex(string $expression): string {
        return "\x01^(?:" . str_replace("\x01", '', $expression) . ")$\x01Du";
    }

    /**
     * Trims a text and collapses white space.
     *
     * @param string $text Text.
     * @return string
     */
    private static function squash(string $text): string {
        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }
}
