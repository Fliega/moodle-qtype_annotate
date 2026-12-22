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

declare(strict_types=1);

namespace qtype_annotate\local\report;

use qtype_annotate\grading\match_result;
use qtype_annotate\local\highlight;
use qtype_annotate_question;
use question_attempt_step;

/**
 * Reads the last finished attempt of each student in a quiz once and passes every answer to counters.
 *
 * Previews, attempts in progress and deleted users are left out. Blank answers say nothing about
 * a single place in the text, so they are only counted as blank.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class answer_reader {
    /** @var int Number of answers with at least one highlight. */
    public int $answers = 0;
    /** @var int Number of answers without a highlight. */
    public int $blank = 0;

    /**
     * Constructor.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Only read members of this group, 0 for everybody.
     */
    public function __construct(
        /** @var int Quiz id. */
        private readonly int $quizid,
        /** @var int Group id. */
        private readonly int $groupid = 0
    ) {
    }

    /**
     * Reads the answers and feeds the counters.
     *
     * @param counter ...$counters Counters, reset before reading.
     */
    public function read(counter ...$counters): void {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');

        $this->answers = 0;
        $this->blank = 0;
        foreach ($counters as $counter) {
            $counter->reset();
        }
        $question = null;
        $current = '';
        $results = [];
        $rows = $this->rows();
        foreach ($rows as $row) {
            if ($question === null || (int)$question->id !== (int)$row->questionid) {
                $question = \question_bank::load_question((int)$row->questionid, false);
            }
            // Rows are ordered, so each text is built once and equal answers are compared once.
            if ($current !== $row->questionid . '-' . $row->variant) {
                $current = $row->questionid . '-' . $row->variant;
                $question->apply_attempt_state(new question_attempt_step(['_variant' => $row->variant]));
                $results = [];
            }
            $answer = (string)$row->answer;
            $results[$answer] ??= $this->compare($question, $answer);
            if ($results[$answer] === null) {
                $this->blank++;
                continue;
            }
            $this->answers++;
            [$highlights, $result] = $results[$answer];
            foreach ($counters as $counter) {
                $counter->add($question, (int)$row->slot, (int)$row->variant, $highlights, $result);
            }
        }
        $rows->close();
    }

    /**
     * Last answer to each annotate question in the last finished attempt of each student.
     *
     * @return \moodle_recordset
     */
    private function rows(): \moodle_recordset {
        global $DB;
        $params = ['quiz' => $this->quizid, 'state' => 'finished', 'laterstate' => 'finished', 'qtype' => 'annotate'];
        $group = '';
        if ($this->groupid) {
            $group = 'AND EXISTS (SELECT 1 FROM {groups_members} gm WHERE gm.userid = a.userid AND gm.groupid = :groupid)';
            $params['groupid'] = $this->groupid;
        }
        return $DB->get_recordset_sql(
            "SELECT qa.id, qa.questionid, qa.variant, qa.slot, d.value AS answer
               FROM {quiz_attempts} a
               JOIN {user} u ON u.id = a.userid AND u.deleted = 0
               JOIN {question_attempts} qa ON qa.questionusageid = a.uniqueid
               JOIN {question} q ON q.id = qa.questionid AND q.qtype = :qtype
          LEFT JOIN (
                        SELECT s.questionattemptid, MAX(s.sequencenumber) AS sequencenumber
                          FROM {quiz_attempts} a2
                          JOIN {question_attempts} qa2 ON qa2.questionusageid = a2.uniqueid
                          JOIN {question_attempt_steps} s ON s.questionattemptid = qa2.id
                          JOIN {question_attempt_step_data} sd ON sd.attemptstepid = s.id AND sd.name = 'answer'
                         WHERE a2.quiz = :quiz2
                      GROUP BY s.questionattemptid
                    ) latest ON latest.questionattemptid = qa.id
          LEFT JOIN {question_attempt_steps} st ON st.questionattemptid = latest.questionattemptid
                    AND st.sequencenumber = latest.sequencenumber
          LEFT JOIN {question_attempt_step_data} d ON d.attemptstepid = st.id AND d.name = 'answer'
              WHERE a.quiz = :quiz AND a.preview = 0 AND a.state = :state $group
                    AND NOT EXISTS (
                        SELECT 1
                          FROM {quiz_attempts} later
                         WHERE later.quiz = a.quiz AND later.userid = a.userid AND later.preview = 0
                               AND later.state = :laterstate AND later.attempt > a.attempt
                    )
           ORDER BY qa.questionid, qa.variant, qa.id",
            $params + ['quiz2' => $this->quizid]
        );
    }

    /**
     * Compares an answer with the marked places of the current variant.
     *
     * @param qtype_annotate_question $question Question, prepared for the variant.
     * @param string $answer Answer as submitted.
     * @return array|null Highlights and match result, null when nothing was highlighted.
     */
    private function compare(qtype_annotate_question $question, string $answer): ?array {
        $response = ['answer' => $answer];
        if (!$question->is_gradable_response($response)) {
            return null;
        }
        return [$question->highlights($response), $question->match($response)];
    }
}
