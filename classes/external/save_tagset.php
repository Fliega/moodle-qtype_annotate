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
 * Web service that saves a tag preset.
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
use core_external\external_value;
use qtype_annotate\local\tagset_manager;

/**
 * Saves the tags of the question being edited as a preset.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class save_tagset extends external_api {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'contextid' => new external_value(PARAM_INT, 'Context of the question'),
            'name' => new external_value(PARAM_RAW, 'Name of the preset, plain text'),
            'tags' => helper::tags(),
        ]);
    }

    /**
     * Saves the preset.
     *
     * @param int $contextid Context of the question.
     * @param string $name Name of the preset.
     * @param array $tags Tags.
     * @return array[] All presets available afterwards.
     */
    public static function execute(int $contextid, string $name, array $tags): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('contextid', 'name', 'tags'));
        $context = helper::author_context($params['contextid']);
        $owner = tagset_manager::owner($context);
        require_capability(tagset_manager::CAPABILITY, $owner);
        tagset_manager::save($owner, $params['name'], $params['tags']);
        return tagset_manager::available($context);
    }

    /**
     * Return value.
     *
     * @return external_multiple_structure
     */
    public static function execute_returns(): external_multiple_structure {
        return helper::tagsets();
    }
}
