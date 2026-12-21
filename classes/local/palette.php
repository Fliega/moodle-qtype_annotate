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
 * Tag colours, patterns and built-in tag presets.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Colour-blind safe tag styles and clean-up of tag lists.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class palette {
    /** @var string[] Okabe-Ito colours, assigned in this order. */
    public const COLORS = ['#0072b2', '#d55e00', '#009e73', '#cc79a7', '#e69f00', '#56b4e9', '#7b5ea7', '#8c564b'];

    /** @var string[] Underline patterns, assigned in this order so that colour is never the only cue. */
    public const PATTERNS = ['solid', 'dashed', 'dotted', 'double', 'wavy'];

    /** @var int Most tags in a question. */
    public const MAX_TAGS = 20;

    /** @var int Longest label in characters. */
    public const MAX_LABEL = 100;

    /** @var string[][] Built-in presets: language string suffixes by preset name. */
    private const PRESETS = [
        'code' => ['syntax', 'logic', 'security', 'style'],
        'language' => ['grammar', 'spelling', 'punctuation', 'wordchoice'],
        'legal' => ['ambiguity', 'missingterm', 'risk', 'inconsistency'],
        'media' => ['loadedwords', 'unsupported', 'omission', 'opinion'],
    ];

    /**
     * Default style of the nth tag.
     *
     * @param int $index Position in the list, from 0.
     * @return string[] Keys color and pattern.
     */
    public static function style(int $index): array {
        return [
            'color' => self::COLORS[$index % count(self::COLORS)],
            'pattern' => self::PATTERNS[$index % count(self::PATTERNS)],
        ];
    }

    /**
     * Cleans a list of tags: no empty or repeated labels, valid colours and patterns.
     *
     * @param mixed $rows Rows with the keys label, color and pattern.
     * @return array[] Clean rows, numbered from 0.
     */
    public static function clean(mixed $rows): array {
        $tags = [];
        foreach (is_array($rows) ? $rows : [] as $row) {
            $row = (array)$row;
            $label = self::label($row['label'] ?? '');
            if ($label === '' || isset($tags[$label]) || count($tags) >= self::MAX_TAGS) {
                continue;
            }
            $style = self::style(count($tags));
            $color = strtolower((string)($row['color'] ?? ''));
            $tags[$label] = [
                'label' => $label,
                'color' => preg_match('/^#[0-9a-f]{6}$/D', $color) ? $color : $style['color'],
                'pattern' => in_array($row['pattern'] ?? '', self::PATTERNS, true) ? $row['pattern'] : $style['pattern'],
            ];
        }
        return array_values($tags);
    }

    /**
     * Cleans a label.
     *
     * @param mixed $label Label.
     * @return string
     */
    public static function label(mixed $label): string {
        $label = is_scalar($label) ? trim(clean_param((string)$label, PARAM_TEXT)) : '';
        return trim(\core_text::substr($label, 0, self::MAX_LABEL));
    }

    /**
     * Built-in presets with translated labels.
     *
     * @return array[] Rows with the keys name and tags.
     */
    public static function presets(): array {
        $presets = [];
        foreach (self::PRESETS as $name => $labels) {
            $rows = array_map(fn(string $label): array => ['label' => get_string('tag_' . $label, 'qtype_annotate')], $labels);
            $presets[] = ['name' => get_string('preset_' . $name, 'qtype_annotate'), 'tags' => self::clean($rows)];
        }
        return $presets;
    }
}
