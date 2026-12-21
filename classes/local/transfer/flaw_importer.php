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
 * Matches the rows of a file with the source text of a question.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local\transfer;

use qtype_annotate\local\authoring;
use qtype_annotate\local\document;
use qtype_annotate\local\palette;
use qtype_annotate\local\span;

/**
 * Finds the place of each imported flaw and says what would happen to it. Changes nothing.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class flaw_importer {
    /** @var string Type of a flaw in a file. */
    public const FLAW = 'flaw';
    /** @var string Type of a decoy in a file. */
    public const DECOY = 'decoy';

    /** @var string The place is clear and the flaw can be added. */
    public const MATCHED = 'matched';
    /** @var string The text occurs more than once. */
    public const AMBIGUOUS = 'ambiguous';
    /** @var string The text does not occur. */
    public const NOTFOUND = 'notfound';
    /** @var string The same place is marked in the question. */
    public const EXISTS = 'exists';
    /** @var string A value makes no sense. */
    public const INVALID = 'invalid';

    /** @var text_locator Finds texts. */
    private readonly text_locator $locator;

    /** @var int[][] Character ranges marked in the question. */
    private readonly array $marked;

    /** @var int[][] Character ranges marked in the question or added so far. */
    private array $taken;

    /** @var bool[] Alternative groups of the question, as keys. */
    private readonly array $groups;

    /** @var string[] Labels of the question and those added so far. */
    private array $labels;

    /** @var array[] Spans to add. */
    private array $spans = [];

    /**
     * Constructor.
     *
     * @param document $document Source text.
     * @param mixed $spans Spans of the question with character positions, as the marking panel keeps them.
     * @param mixed $tags Tags of the question.
     */
    public function __construct(document $document, mixed $spans, mixed $tags) {
        $this->locator = new text_locator($document);
        $marked = [];
        $groups = [];
        foreach (authoring::clean_rows($spans) as $span) {
            $units = $document->units_in($span['from'], $span['to']);
            if ($units) {
                $marked[] = $document->characters(...$units);
                $groups[(int)($span['group'] ?? 0)] = true;
            }
        }
        unset($groups[0]);
        $this->marked = $marked;
        $this->taken = $marked;
        $this->groups = $groups;
        $this->labels = array_column(palette::clean($tags), 'label');
    }

    /**
     * Spans that can be added, in the format of the marking panel.
     *
     * @return array[]
     */
    public function spans(): array {
        return $this->spans;
    }

    /**
     * Checks the rows of a file.
     *
     * @param string[][] $rows Rows as read by flaw_file.
     * @return array[] Rows with the keys number, text, line (0 when unknown), status and notes.
     */
    public function check(array $rows): array {
        $results = [];
        foreach ($rows as $number => $row) {
            $results[] = ['number' => $number, 'text' => $row['text']] + $this->check_row($row);
        }
        return $results;
    }

    /**
     * Checks one row and keeps its span if it can be added.
     *
     * @param string[] $row Values by field name.
     * @return array Keys line, status and notes.
     */
    private function check_row(array $row): array {
        try {
            $values = $this->values($row);
            $places = $this->places($row);
        } catch (\moodle_exception $e) {
            return self::result(self::INVALID, 0, [$e->getMessage()]);
        }
        if (!$places) {
            return self::result(self::NOTFOUND, 0, [self::text('import_notfound_help')]);
        }
        $line = $this->locator->line($places[0][0]);
        if (count($places) > 1) {
            $help = trim($row['line']) === '' ? 'import_ambiguous_help' : 'import_ambiguousline_help';
            return self::result(self::AMBIGUOUS, 0, [self::text($help, count($places))]);
        }
        if (in_array($places[0], $this->marked, true)) {
            return self::result(self::EXISTS, $line, [self::text('import_exists_help')]);
        }
        $label = $this->known_label($values['tag']);
        if ($label === null && count($this->labels) >= palette::MAX_TAGS) {
            $a = ['tag' => $values['tag'], 'max' => palette::MAX_TAGS];
            return self::result(self::INVALID, $line, [self::text('import_toomanytags', $a)]);
        }
        $notes = $this->notes($places[0], $values, $label === null);
        if ($label === null) {
            $this->labels[] = $values['tag'];
        }
        $this->taken[] = $places[0];
        $this->spans[] = ['from' => $places[0][0], 'to' => $places[0][1], 'tag' => $label ?? $values['tag']] + $values;
        return self::result(self::MATCHED, $line, $notes);
    }

    /**
     * Things the teacher should know before adding a flaw.
     *
     * @param int[] $place Character range.
     * @param array $values Values of the span.
     * @param bool $newtag Whether the tag is new.
     * @return string[]
     */
    private function notes(array $place, array $values, bool $newtag): array {
        $notes = [];
        if ($newtag) {
            $notes[] = self::text('import_newtag', $values['tag']);
        }
        if (array_filter($this->taken, fn(array $other): bool => $other[0] < $place[1] && $place[0] < $other[1])) {
            $notes[] = self::text('import_overlap');
        }
        if (isset($this->groups[$values['group']])) {
            $notes[] = self::text('import_joinsgroup', $values['group']);
        }
        return $notes;
    }

    /**
     * Places a row may mean. The occurrence is counted within the line, if one is given.
     *
     * @param string[] $row Values by field name.
     * @return int[][] Character ranges.
     * @throws \moodle_exception When the line or the occurrence is not a number.
     */
    private function places(array $row): array {
        $line = self::whole_number($row, 'line', 1);
        $occurrence = self::whole_number($row, 'occurrence', 1);
        $places = $this->locator->find($row['text']);
        if ($line !== null) {
            $places = array_values(array_filter(
                $places,
                fn(array $place): bool => $this->locator->line($place[0]) === $line
            ));
        }
        return $occurrence === null ? $places : array_slice($places, $occurrence - 1, 1);
    }

    /**
     * Reads the values that do not depend on the place.
     *
     * @param string[] $row Values by field name.
     * @return array Keys type, tag, weight, group, fix, fixregex and feedback.
     * @throws \moodle_exception When a value makes no sense.
     */
    private function values(array $row): array {
        if ($row['text'] === '') {
            throw new \moodle_exception('import_notext', 'qtype_annotate');
        }
        $weight = self::weight($row);
        $decoy = self::is_decoy($row, $weight);
        if (!$decoy && ($weight <= 0 || $weight > 1000)) {
            throw self::bad_value('weight', $row);
        }
        $fix = trim($row['correction']);
        $regex = self::is_regex($row);
        if ($regex && $fix !== '' && @preg_match(span::regex($fix), '') === false) {
            throw new \moodle_exception('error_regex', 'qtype_annotate', '', $fix);
        }
        return [
            'type' => $decoy ? span::DISTRACTOR : span::TARGET,
            'tag' => palette::label($row['tag']),
            'weight' => $decoy ? 0 : $weight,
            'group' => $decoy ? 0 : (int)self::whole_number($row, 'group', 0),
            'fix' => $fix,
            'fixregex' => $regex,
            'feedback' => trim($row['feedback']),
        ];
    }

    /**
     * Reads the weight. Decimal commas are fine.
     *
     * @param string[] $row Values by field name.
     * @return float 1 when the cell is empty.
     * @throws \moodle_exception When it is not a number.
     */
    private static function weight(array $row): float {
        $weight = str_replace(',', '.', trim($row['weight']));
        if ($weight === '') {
            return 1.0;
        }
        if (!preg_match('/^\d{1,9}(\.\d+)?$/D', $weight)) {
            throw self::bad_value('weight', $row);
        }
        return (float)$weight;
    }

    /**
     * Whether a row is a decoy. Without a type, a weight of 0 makes one, as in quick-tag markup.
     *
     * @param string[] $row Values by field name.
     * @param float $weight Weight.
     * @return bool
     * @throws \moodle_exception When the type is unknown.
     */
    private static function is_decoy(array $row, float $weight): bool {
        $type = \core_text::strtolower(trim($row['type']));
        return match (true) {
            $type === '' => $weight === 0.0,
            in_array($type, [self::FLAW, span::TARGET], true) => false,
            in_array($type, [self::DECOY, span::DISTRACTOR], true) => true,
            default => throw self::bad_value('type', $row),
        };
    }

    /**
     * Whether the correction is a regular expression.
     *
     * @param string[] $row Values by field name.
     * @return bool
     * @throws \moodle_exception When the value is neither yes nor no.
     */
    private static function is_regex(array $row): bool {
        return match (\core_text::strtolower(trim($row['regex']))) {
            '', '0', 'no', 'false' => false,
            '1', 'yes', 'true' => true,
            default => throw self::bad_value('regex', $row),
        };
    }

    /**
     * Reads a whole number.
     *
     * @param string[] $row Values by field name.
     * @param string $field Field name.
     * @param int $min Smallest value.
     * @return int|null Null when the cell is empty.
     * @throws \moodle_exception When it is not such a number.
     */
    private static function whole_number(array $row, string $field, int $min): ?int {
        $value = trim($row[$field]);
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^\d{1,9}$/D', $value) || (int)$value < $min) {
            throw self::bad_value($field, $row);
        }
        return (int)$value;
    }

    /**
     * Label of a tag as the question spells it. Upper and lower case do not matter.
     *
     * @param string $label Label in the file.
     * @return string|null Null when the tag is new.
     */
    private function known_label(string $label): ?string {
        if ($label === '' || in_array($label, $this->labels, true)) {
            return $label;
        }
        foreach ($this->labels as $known) {
            if (\core_text::strtolower($known) === \core_text::strtolower($label)) {
                return $known;
            }
        }
        return null;
    }

    /**
     * Error about a value.
     *
     * @param string $field Field name.
     * @param string[] $row Values by field name.
     * @return \moodle_exception
     */
    private static function bad_value(string $field, array $row): \moodle_exception {
        $a = ['field' => $field, 'value' => shorten_text(trim($row[$field]), 40)];
        return new \moodle_exception('import_badvalue', 'qtype_annotate', '', $a);
    }

    /**
     * Language string of this plugin.
     *
     * @param string $key Key.
     * @param mixed $a Placeholder values.
     * @return string
     */
    private static function text(string $key, mixed $a = null): string {
        return get_string($key, 'qtype_annotate', $a);
    }

    /**
     * Result of a row.
     *
     * @param string $status One of the class constants.
     * @param int $line Line, 0 when unknown.
     * @param string[] $notes Explanations.
     * @return array
     */
    private static function result(string $status, int $line, array $notes): array {
        return ['line' => $line, 'status' => $status, 'notes' => $notes];
    }
}
