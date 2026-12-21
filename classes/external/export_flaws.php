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
 * Web service that exports flaws.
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
use core_external\external_single_structure;
use core_external\external_value;
use qtype_annotate\local\transfer\flaw_exporter;
use qtype_annotate\local\transfer\flaw_file;

/**
 * Writes the marked spans of the editing form to a CSV or JSON file.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_flaws extends external_api {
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
            'spans' => new external_value(PARAM_RAW, 'JSON list of marked spans'),
            'format' => new external_value(PARAM_ALPHA, 'csv or json'),
        ]);
    }

    /**
     * Writes the file.
     *
     * @param int $contextid Context of the question.
     * @param string $source Source text.
     * @param string $granularity Granularity mode.
     * @param string $spans JSON list of spans.
     * @param string $format File format.
     * @return array
     * @throws \invalid_parameter_exception When the format is unknown.
     */
    public static function execute(int $contextid, string $source, string $granularity, string $spans, string $format): array {
        $params = self::validate_parameters(
            self::execute_parameters(),
            compact('contextid', 'source', 'granularity', 'spans', 'format')
        );
        helper::author_context($params['contextid']);
        if (!in_array($params['format'], [flaw_file::CSV, flaw_file::JSON], true)) {
            throw new \invalid_parameter_exception('Unknown format');
        }
        $document = helper::document($params['source'], $params['granularity']);
        $rows = flaw_exporter::rows($document, json_decode($params['spans'], true));
        return ['content' => flaw_file::write($rows, $params['format'])];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'content' => new external_value(PARAM_RAW, 'Content of the file'),
        ]);
    }
}
