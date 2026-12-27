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
 * Shared parts of the web services.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\external;

use core\context;
use core_external\external_api;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use qtype_annotate\local\document;
use qtype_annotate\local\options;

/**
 * Access check and structures used by several web services.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class helper {
    /**
     * Validates the context and checks that the user can write questions there.
     *
     * @param int $contextid Context id.
     * @return context
     * @throws \required_capability_exception When the user cannot write questions.
     */
    public static function author_context(int $contextid): context {
        $context = context::instance_by_id($contextid);
        external_api::validate_context($context);
        $capabilities = ['moodle/question:add', 'moodle/question:editmine', 'moodle/question:editall'];
        if (!has_any_capability($capabilities, $context)) {
            throw new \required_capability_exception($context, $capabilities[0], 'nopermissions', '');
        }
        return $context;
    }

    /**
     * Refuses texts that are far too long. Markup may take more room than the clean text.
     *
     * @param string $source Source text.
     * @throws \moodle_exception When the text is too long.
     */
    public static function check_length(string $source): void {
        if (\core_text::strlen($source) > 3 * options::max_source()) {
            throw new \moodle_exception('error_sourcelong', 'qtype_annotate', '', options::max_source());
        }
    }

    /**
     * Splits a source text into units.
     *
     * @param string $source Source text.
     * @param string $granularity Granularity mode.
     * @return document
     * @throws \moodle_exception When the text is too long.
     */
    public static function document(string $source, string $granularity): document {
        self::check_length($source);
        return new document(document::normalise($source), options::pick(options::GRANULARITY, $granularity));
    }

    /**
     * Structure of a tag list.
     *
     * @return external_multiple_structure
     */
    public static function tags(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'label' => new external_value(PARAM_RAW, 'Label, plain text'),
            'color' => new external_value(PARAM_TEXT, 'Colour as #rrggbb', VALUE_DEFAULT, ''),
            'pattern' => new external_value(PARAM_ALPHA, 'Underline pattern', VALUE_DEFAULT, ''),
        ]), 'Tags');
    }

    /**
     * Structure of a preset list.
     *
     * @return external_multiple_structure
     */
    public static function tagsets(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Preset id'),
            'name' => new external_value(PARAM_RAW, 'Name, plain text'),
            'canmanage' => new external_value(PARAM_BOOL, 'Whether the user can delete it'),
            'tags' => self::tags(),
        ]), 'Tag presets');
    }
}
