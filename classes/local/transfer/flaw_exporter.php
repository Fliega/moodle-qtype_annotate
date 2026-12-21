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
 * Exports the flaws of a question.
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
use qtype_annotate\local\span;

/**
 * Describes marked spans by their text and place, without raw positions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class flaw_exporter {
    /**
     * Rows for a file.
     *
     * @param document $document Source text.
     * @param mixed $spans Spans with character positions, as the marking panel keeps them.
     * @return array[] Values by the field names of flaw_file.
     */
    public static function rows(document $document, mixed $spans): array {
        $locator = new text_locator($document);
        $rows = [];
        foreach (authoring::clean_rows($spans) as $span) {
            $units = $document->units_in($span['from'], $span['to']);
            if (!$units) {
                continue;
            }
            [$from] = $document->characters(...$units);
            $text = $document->text_between(...$units);
            $line = $locator->line($from);
            $before = array_filter(
                $locator->find($text),
                fn(array $place): bool => $place[0] <= $from && $locator->line($place[0]) === $line
            );
            $decoy = ($span['type'] ?? '') === span::DISTRACTOR;
            $rows[] = [
                'text' => $text,
                'occurrence' => count($before),
                'line' => $line,
                'tag' => (string)($span['tag'] ?? ''),
                'type' => $decoy ? flaw_importer::DECOY : flaw_importer::FLAW,
                'weight' => $decoy ? 0 : (float)($span['weight'] ?? 1),
                'group' => $decoy ? 0 : (int)($span['group'] ?? 0),
                'correction' => (string)($span['fix'] ?? ''),
                'regex' => !empty($span['fixregex']),
                'feedback' => (string)($span['feedback'] ?? ''),
            ];
        }
        return $rows;
    }
}
