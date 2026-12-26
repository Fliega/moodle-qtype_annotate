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
 * Upgrade steps.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrades the plugin.
 *
 * @param int $oldversion Installed version.
 * @return bool
 */
function xmldb_qtype_annotate_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026122601) {
        // Answers of "Try again" with "Clear incorrect responses" were saved with escaped quotation marks.
        $answers = $DB->get_recordset_sql(
            "SELECT d.id, d.value
               FROM {question} q
               JOIN {question_attempts} qa ON qa.questionid = q.id
               JOIN {question_attempt_steps} s ON s.questionattemptid = qa.id
               JOIN {question_attempt_step_data} d ON d.attemptstepid = s.id AND d.name = :name
              WHERE q.qtype = :qtype AND " . $DB->sql_like('d.value', ':value'),
            ['name' => 'answer', 'qtype' => 'annotate', 'value' => $DB->sql_like_escape('[{&quot;') . '%']
        );
        foreach ($answers as $answer) {
            $value = htmlspecialchars_decode($answer->value, ENT_QUOTES | ENT_HTML401);
            $DB->set_field('question_attempt_step_data', 'value', $value, ['id' => $answer->id]);
        }
        $answers->close();
        upgrade_plugin_savepoint(true, 2026122601, 'qtype', 'annotate');
    }

    return true;
}
