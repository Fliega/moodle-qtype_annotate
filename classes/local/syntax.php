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
 * Small syntax colouring without third-party code.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Finds comments, strings, numbers and keywords so that code is easier to read.
 *
 * This is a reading aid, not a parser: it never changes the text or the units.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syntax {
    /** @var string Strings in double or single quotes on one line. */
    private const STRINGS = '"(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'';

    /** @var string[] Comment patterns by language. */
    private const COMMENTS = [
        'bash' => '(?<![\w$])\#[^\n]*',
        'clike' => '\/\/[^\n]*|\/\*.*?\*\/',
        'css' => '\/\*.*?\*\/',
        'markup' => '<!--.*?-->',
        'php' => '\/\/[^\n]*|\#(?!\[)[^\n]*|\/\*.*?\*\/',
        'python' => '\#[^\n]*',
        'sql' => '--[^\n]*|\/\*.*?\*\/',
    ];

    /** @var string[] Keywords by language, separated by spaces. */
    private const KEYWORDS = [
        'bash' => 'case do done elif else esac exit export fi for function if in local read return set shift then until while',
        'clike' => 'abstract async await bool boolean break byte case catch char class const continue default delete do double '
            . 'else enum export extends extern false final finally float fn for foreach func function if implements import '
            . 'in include int interface let long mut namespace new null nullptr package private protected public return '
            . 'short signed sizeof static string struct super switch template this throw true try type typedef typeof '
            . 'undefined unsigned using var virtual void while yield',
        'css' => 'important inherit initial media none supports unset',
        'markup' => '',
        'php' => 'abstract and array as break case catch class clone const continue declare default do echo else elseif empty '
            . 'enum extends false final finally fn for foreach function global if implements include instanceof interface '
            . 'isset match namespace new null or print private protected public readonly require require_once return static '
            . 'switch throw trait true try unset use var while yield',
        'python' => 'and as assert async await break class continue def del elif else except False finally for from global if '
            . 'import in is lambda None nonlocal not or pass raise return self True try while with yield',
        'sql' => 'add all alter and as asc between by case check constraint create default delete desc distinct drop else end '
            . 'exists foreign from full group having in index inner insert into is join key left like limit not null on or '
            . 'order outer primary references right select set table then union unique update values view when where',
    ];

    /**
     * Finds the coloured ranges of a text.
     *
     * @param string $text Source text.
     * @param string $language Language code from options::LANGUAGE.
     * @return array[] Arrays with first character, character after the last one and class suffix.
     */
    public static function ranges(string $text, string $language): array {
        if (!isset(self::COMMENTS[$language])) {
            return [];
        }
        $groups = ['(?<comment>' . self::COMMENTS[$language] . ')', '(?<string>' . self::STRINGS . ')'];
        if ($language === 'markup') {
            $groups[] = '(?<keyword><\/?[A-Za-z][\w:-]*)';
        }
        $words = str_replace(' ', '|', self::KEYWORDS[$language]);
        if ($words !== '') {
            $groups[] = '(?<keyword>(?<![\w$])(?:' . $words . ')(?!\w))';
        }
        $groups[] = '(?<number>(?<![\w.])\d[\w.]*)';
        $flags = $language === 'sql' ? 'sui' : 'su';
        if (!preg_match_all('/' . implode('|', $groups) . '/' . $flags, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $ranges = [];
        $byte = 0;
        $position = 0;
        foreach ($matches as $match) {
            [$found, $offset] = $match[0];
            $position += \core_text::strlen(substr($text, $byte, $offset - $byte));
            $end = $position + \core_text::strlen($found);
            $ranges[] = [$position, $end, self::kind($match)];
            $byte = $offset + strlen($found);
            $position = $end;
        }
        return $ranges;
    }

    /**
     * Name of the group that matched.
     *
     * @param array $match One match with offsets.
     * @return string
     */
    private static function kind(array $match): string {
        foreach (['comment', 'string', 'keyword', 'number'] as $kind) {
            if (($match[$kind][0] ?? '') !== '' && $match[$kind][1] >= 0) {
                return $kind;
            }
        }
        return 'keyword';
    }
}
