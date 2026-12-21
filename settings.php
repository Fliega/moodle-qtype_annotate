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
 * Site settings.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use qtype_annotate\local\options;

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'qtype_annotate/defaults',
        new lang_string('settings_defaults', 'qtype_annotate'),
        new lang_string('settings_defaults_desc', 'qtype_annotate')
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_annotate/defaultinteractionmode',
        new lang_string('interactionmode', 'qtype_annotate'),
        '',
        options::INTERACTION[0],
        options::menu('interaction', options::INTERACTION)
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_annotate/defaultgranularitymode',
        new lang_string('granularitymode', 'qtype_annotate'),
        '',
        options::GRANULARITY[0],
        options::menu('granularity', options::GRANULARITY)
    ));
    $settings->add(new admin_setting_configselect(
        'qtype_annotate/defaultgradingmethod',
        new lang_string('gradingmethod', 'qtype_annotate'),
        '',
        options::GRADING[0],
        options::menu('grading', options::GRADING)
    ));
    $settings->add(new admin_setting_heading(
        'qtype_annotate/limits',
        new lang_string('settings_limits', 'qtype_annotate'),
        ''
    ));
    $settings->add(new admin_setting_configtext(
        'qtype_annotate/maxsource',
        new lang_string('settings_maxsource', 'qtype_annotate'),
        new lang_string('settings_maxsource_desc', 'qtype_annotate'),
        20000,
        PARAM_INT
    ));
    $settings->add(new admin_setting_configtext(
        'qtype_annotate/maxhighlights',
        new lang_string('settings_maxhighlights', 'qtype_annotate'),
        new lang_string('settings_maxhighlights_desc', 'qtype_annotate'),
        200,
        PARAM_INT
    ));
}
