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
 * Restore support.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Restores the annotate data of a question.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class restore_qtype_annotate_plugin extends restore_qtype_plugin {
    /**
     * Paths handled by this plugin.
     *
     * @return restore_path_element[]
     */
    protected function define_question_plugin_structure() {
        return [
            new restore_path_element('annotate', $this->get_pathfor('/annotate')),
            new restore_path_element('annotatetag', $this->get_pathfor('/annotatetags/annotatetag')),
            new restore_path_element('annotatespan', $this->get_pathfor('/annotatespans/annotatespan')),
        ];
    }

    /**
     * Id of the new question, if this restore created it.
     *
     * @return int|null
     */
    private function created_question() {
        $oldid = $this->get_old_parentid('question');
        return $this->get_mappingid('question_created', $oldid) ? $this->get_new_parentid('question') : null;
    }

    /**
     * Restores the options.
     *
     * @param array $data Data from the backup.
     */
    public function process_annotate($data) {
        global $DB;
        $data = (object)$data;
        $data->questionid = $this->created_question();
        if ($data->questionid) {
            $DB->insert_record('qtype_annotate_options', $data);
        }
    }

    /**
     * Restores a tag.
     *
     * @param array $data Data from the backup.
     */
    public function process_annotatetag($data) {
        global $DB;
        $data = (object)$data;
        $data->questionid = $this->created_question();
        if ($data->questionid) {
            $this->set_mapping('qtype_annotate_tag', $data->id, $DB->insert_record('qtype_annotate_tags', $data));
        }
    }

    /**
     * Restores a marked span.
     *
     * @param array $data Data from the backup.
     */
    public function process_annotatespan($data) {
        global $DB;
        $data = (object)$data;
        $data->questionid = $this->created_question();
        if ($data->questionid) {
            $data->tagid = $data->tagid ? $this->get_mappingid('qtype_annotate_tag', $data->tagid, 0) : 0;
            $DB->insert_record('qtype_annotate_spans', $data);
        }
    }

    /**
     * Converts the backup data to the shape of get_question_options(), to recognise existing questions.
     *
     * @param array $backupdata Data from the backup.
     * @return stdClass
     */
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $own = $backupdata['plugin_qtype_annotate_question'] ?? [];
        $questiondata->options->answers = [];
        $questiondata->options->annotatetags = array_map(
            fn($tag) => (object)$tag,
            $own['annotatetags']['annotatetag'] ?? []
        );
        $questiondata->options->annotatespans = array_map(
            fn($span) => (object)$span,
            $own['annotatespans']['annotatespan'] ?? []
        );
        return $questiondata;
    }

    /**
     * Fields that differ between sites and must not count when comparing questions.
     *
     * @return string[]
     */
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/options/annotatetags/id',
            '/options/annotatetags/questionid',
            '/options/annotatespans/id',
            '/options/annotatespans/questionid',
            '/options/annotatespans/tagid',
        ];
    }
}
