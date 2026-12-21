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
 * Allowed values of the question options.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Allowed values for the question options and their menus.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class options {
    /** @var string[] Interaction modes, default first. */
    public const INTERACTION = ['freeform', 'notags', 'presegmented', 'brush', 'findfix'];
    /** @var string[] Granularity modes, default first. */
    public const GRANULARITY = [document::TOKEN, document::LINE, document::CHAR];
    /** @var string[] Grading methods, default first. */
    public const GRADING = ['iou', 'allornothing', 'kofn', 'f1', 'hybrid'];
    /** @var string[] Languages for syntax colours, default first. */
    public const LANGUAGE = ['plain', 'bash', 'clike', 'css', 'markup', 'php', 'python', 'sql'];

    /**
     * Returns a value if it is allowed, the default otherwise.
     *
     * @param string[] $allowed One of the class constants.
     * @param mixed $value Value to check.
     * @return string
     */
    public static function pick(array $allowed, mixed $value): string {
        return in_array($value, $allowed, true) ? $value : $allowed[0];
    }

    /**
     * Menu for a select element.
     *
     * @param string $prefix Prefix of the language strings.
     * @param string[] $allowed One of the class constants.
     * @return string[]
     */
    public static function menu(string $prefix, array $allowed): array {
        $menu = [];
        foreach ($allowed as $value) {
            $menu[$value] = get_string($prefix . '_' . $value, 'qtype_annotate');
        }
        return $menu;
    }

    /**
     * Longest source text in characters.
     *
     * @return int
     */
    public static function max_source(): int {
        return (int)get_config('qtype_annotate', 'maxsource') ?: 20000;
    }
}
