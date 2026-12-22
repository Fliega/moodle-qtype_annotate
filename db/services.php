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
 * Web service definitions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'qtype_annotate_check_import' => [
        'classname' => 'qtype_annotate\external\check_import',
        'description' => 'Matches a file with flaws with a source text, without storing anything.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_annotate_delete_tagset' => [
        'classname' => 'qtype_annotate\external\delete_tagset',
        'description' => 'Deletes a tag preset.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'qtype/annotate:managetagsets',
    ],
    'qtype_annotate_export_flaws' => [
        'classname' => 'qtype_annotate\external\export_flaws',
        'description' => 'Writes marked spans to a CSV or JSON file.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_annotate_parse_markup' => [
        'classname' => 'qtype_annotate\external\parse_markup',
        'description' => 'Turns quick-tag markup into clean text and marked spans.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'moodle/question:add',
    ],
    'qtype_annotate_save_tagset' => [
        'classname' => 'qtype_annotate\external\save_tagset',
        'description' => 'Saves a tag preset for the course or category of a question.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'qtype/annotate:managetagsets',
    ],
];
