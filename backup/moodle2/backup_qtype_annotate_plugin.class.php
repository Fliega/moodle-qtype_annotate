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
 * Backup support.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds the annotate data to the question element of a backup.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class backup_qtype_annotate_plugin extends backup_qtype_plugin {
    /**
     * Describes the data of a question.
     *
     * @return backup_plugin_element
     */
    protected function define_question_plugin_structure() {
        $plugin = $this->get_plugin_element(null, '../../qtype', 'annotate');
        $wrapper = new backup_nested_element($this->get_recommended_name());
        $plugin->add_child($wrapper);

        $options = new backup_nested_element('annotate', ['id'], ['sourcecontent', 'syntaxlang', 'granularitymode',
            'interactionmode', 'gradingmethod', 'gradingconfig', 'showtargetcount']);
        $tags = new backup_nested_element('annotatetags');
        $tag = new backup_nested_element('annotatetag', ['id'], ['label', 'colorhex', 'pattern', 'sortorder']);
        $spans = new backup_nested_element('annotatespans');
        $span = new backup_nested_element('annotatespan', ['id'], ['groupid', 'spantype', 'startindex', 'endindex',
            'tagid', 'weight', 'expectedfix', 'fixregex', 'feedback']);

        $wrapper->add_child($options);
        $wrapper->add_child($tags);
        $tags->add_child($tag);
        $wrapper->add_child($spans);
        $spans->add_child($span);

        $options->set_source_table('qtype_annotate_options', ['questionid' => backup::VAR_PARENTID]);
        $tag->set_source_table('qtype_annotate_tags', ['questionid' => backup::VAR_PARENTID], 'sortorder, id');
        $span->set_source_table('qtype_annotate_spans', ['questionid' => backup::VAR_PARENTID], 'startindex, endindex, id');

        return $plugin;
    }
}
