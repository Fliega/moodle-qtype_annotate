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
 * Web service that parses quick-tag markup.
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
use qtype_annotate\local\authoring;
use qtype_annotate\local\options;

/**
 * Turns quick-tag markup into clean text and spans, keeping spans that were marked before.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class parse_markup extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'source' => new external_value(PARAM_RAW, 'Source text with markup'),
            'spans' => new external_value(PARAM_RAW, 'JSON list of spans already marked', VALUE_DEFAULT, '[]'),
        ]);
    }

    /**
     * Parses the markup.
     *
     * @param int $contextid Context of the question.
     * @param string $source Source text.
     * @param string $spans JSON list of spans.
     * @return array
     * @throws \moodle_exception When the text is far too long.
     */
    public static function execute(int $contextid, string $source, string $spans = '[]'): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('contextid', 'source', 'spans'));
        helper::author_context($params['contextid']);
        if (\core_text::strlen($params['source']) > 3 * options::max_source()) {
            throw new \moodle_exception('error_sourcelong', 'qtype_annotate', '', options::max_source());
        }
        $result = authoring::parse_markup($params['source'], json_decode($params['spans'], true));
        return ['source' => $result['source'], 'spans' => json_encode($result['spans'], JSON_UNESCAPED_UNICODE)];
    }

    /**
     * Return value.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'source' => new external_value(PARAM_RAW, 'Text without markup'),
            'spans' => new external_value(PARAM_RAW, 'JSON list of all spans'),
        ]);
    }
}
