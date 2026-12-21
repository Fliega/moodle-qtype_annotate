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
 * Shared parts of the grading strategies.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\grading;

use qtype_annotate\local\config;

/**
 * Base of all grading strategies.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base_grader implements grader_interface {
    /**
     * Constructor.
     *
     * @param matcher $matcher Pairs highlights with flaws.
     * @param config $config Grading parameters.
     */
    public function __construct(
        /** @var matcher Pairs highlights with flaws. */
        protected readonly matcher $matcher,
        /** @var config Grading parameters. */
        protected readonly config $config
    ) {
    }

    /**
     * Creates the grader for a grading method.
     *
     * @param string $method Grading method code.
     * @param matcher $matcher Matcher.
     * @param config $config Grading parameters.
     * @return grader_interface
     */
    public static function create(string $method, matcher $matcher, config $config): grader_interface {
        return match ($method) {
            'allornothing' => new strict_grader($matcher, $config),
            'kofn' => new kofn_grader($matcher, $config),
            'f1' => new f1_grader($matcher, $config),
            'hybrid' => new hybrid_grader($matcher, $config),
            default => new iou_grader($matcher, $config),
        };
    }

    /**
     * Limits points to a fraction of a total.
     *
     * @param float $points Points earned.
     * @param float $total Points available.
     * @param int $wrong Number of wrong highlights, which decides alone when there is nothing to find.
     * @return float
     */
    protected static function fraction(float $points, float $total, int $wrong): float {
        if ($total <= 0) {
            return $wrong ? 0.0 : 1.0;
        }
        return round(max(0.0, min(1.0, $points / $total)), 7);
    }
}
