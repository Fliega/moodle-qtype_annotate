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
 * Web service that previews an import of flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_annotate\local\transfer\flaw_file;
use qtype_annotate\local\transfer\flaw_importer;

/**
 * Matches a CSV or JSON file with the source text of the editing form. Nothing is stored.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_import extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'source' => new external_value(PARAM_RAW, 'Source text'),
            'granularity' => new external_value(PARAM_ALPHA, 'Granularity mode'),
            'spans' => new external_value(PARAM_RAW, 'JSON list of spans already marked'),
            'tags' => new external_value(PARAM_RAW, 'JSON list of the tags of the question'),
            'file' => new external_value(PARAM_RAW, 'Content of the file, base64 encoded'),
        ]);
    }

    /**
     * Checks the file.
     *
     * @param int $contextid Context of the question.
     * @param string $source Source text.
     * @param string $granularity Granularity mode.
     * @param string $spans JSON list of spans.
     * @param string $tags JSON list of tags.
     * @param string $file Content of the file, base64 encoded.
     * @return array
     * @throws \moodle_exception When the file is too large or cannot be read.
     */
    public static function execute(
        int $contextid,
        string $source,
        string $granularity,
        string $spans,
        string $tags,
        string $file
    ): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            compact('contextid', 'source', 'granularity', 'spans', 'tags', 'file')
        );
        helper::author_context($params['contextid']);
        $document = helper::document($params['source'], $params['granularity']);
        // Base64 needs four characters for three bytes. One group more lets flaw_file report the size.
        $bytes = base64_decode(substr($params['file'], 0, 4 * intdiv(flaw_file::MAX_BYTES, 3) + 8), true);
        if ($bytes === false) {
            throw new \invalid_parameter_exception('The file is not base64 encoded');
        }
        $rows = flaw_file::read($bytes);
        $importer = new flaw_importer($document, json_decode($params['spans'], true), json_decode($params['tags'], true));
        $results = $importer->check($rows);
        return ['rows' => $results, 'spans' => json_encode($importer->spans(), JSON_UNESCAPED_UNICODE)];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'rows' => new external_multiple_structure(new external_single_structure([
                'number' => new external_value(PARAM_INT, 'Row in the file'),
                'text' => new external_value(PARAM_RAW, 'Text to find'),
                'line' => new external_value(PARAM_INT, 'Line in the source text, 0 when unknown'),
                'status' => new external_value(PARAM_ALPHA, 'matched, ambiguous, notfound, exists or invalid'),
                'notes' => new external_multiple_structure(new external_value(PARAM_RAW, 'Explanation in plain text')),
            ])),
            'spans' => new external_value(PARAM_RAW, 'JSON list of the spans to add'),
        ]);
    }
}
