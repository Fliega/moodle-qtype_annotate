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
use qtype_annotate\local\document;
use qtype_annotate\local\span;
use qtype_annotate_question;
use question_attempt_step;

/**
 * Counts over the last finished attempt of each student in a quiz which flaws were missed.
 *
 * Answers are compared with the marked flaws of the question version the student saw.
 * Blank answers say nothing about a single flaw, so they are only counted as blank.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class missed_flaws {
    /** @var int Number of answers with at least one highlight. */
    public int $answers = 0;
    /** @var int Number of answers without a highlight. */
    public int $blank = 0;

    /** @var flaw_count[] Counts by question id and flaw key. */
    private array $counts = [];

    /**
     * Constructor.
     *
     * @param int $quizid Quiz id.
     * @param int $groupid Only count members of this group, 0 for everybody.
     */
    public function __construct(
        /** @var int Quiz id. */
        private readonly int $quizid,
        /** @var int Group id. */
        private readonly int $groupid = 0
    ) {
    }

    /**
     * Reads the answers and counts.
     *
     * @return flaw_count[] Most often missed first.
     */
    public function collect(): array {
        global $CFG;
        require_once($CFG->libdir . '/questionlib.php');

        $this->answers = 0;
        $this->blank = 0;
        $this->counts = [];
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
            $this->add($question, (int)$row->slot, $results[$answer]);
        }
        $rows->close();
        $counts = array_values($this->counts);
        usort($counts, [flaw_count::class, 'compare']);
        return $counts;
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
     * Compares an answer with the flaws of the current variant.
     *
     * @param qtype_annotate_question $question Question, prepared for the variant.
     * @param string $answer Answer as submitted.
     * @return match_result|null Null when nothing was highlighted.
     */
    private function compare(qtype_annotate_question $question, string $answer): ?match_result {
        $response = ['answer' => $answer];
        return $question->is_gradable_response($response) ? $question->match($response) : null;
    }

    /**
     * Adds the outcome of one answer.
     *
     * @param qtype_annotate_question $question Question.
     * @param int $slot Slot in the quiz.
     * @param match_result|null $result Outcome, null for a blank answer.
     */
    private function add(qtype_annotate_question $question, int $slot, ?match_result $result): void {
        if ($result === null) {
            $this->blank++;
            return;
        }
        $this->answers++;
        foreach (array_keys($result->flaws) as $flaw) {
            $count = $this->counts[$question->id . '-' . $flaw] ??= self::describe($question, $slot, (string)$flaw);
            $pair = $result->pairs[$flaw] ?? null;
            if (!$pair) {
                $count->missed++;
            } else if ($pair->is_exact()) {
                $count->found++;
            } else {
                $count->partial++;
            }
        }
    }

    /**
     * Describes a flaw by its place in the source text, which is the same for all variants.
     *
     * @param qtype_annotate_question $question Question.
     * @param int $slot Slot in the quiz.
     * @param string $flaw Flaw key.
     * @return flaw_count
     */
    private static function describe(qtype_annotate_question $question, int $slot, string $flaw): flaw_count {
        $document = new document($question->sourcecontent, $question->granularitymode);
        $spans = array_values(array_filter(
            $question->spans,
            fn(span $span): bool => $span->is_target() && $span->flaw() === $flaw
        ));
        $tags = $question->uses_tags()
            ? array_map(fn(span $span): string => $question->annotatetags[$span->tag]['label'] ?? '', $spans) : [];
        $before = \core_text::substr($document->text, 0, $document->characters($spans[0]->start, $spans[0]->end)[0]);
        return new flaw_count(
            (int)$question->id,
            $slot,
            $question->name,
            (int)$question->version,
            (int)$question->questionbankentryid,
            substr_count($before, "\n") + 1,
            array_map(fn(span $span): string => $document->text_between($span->start, $span->end), $spans),
            array_values(array_unique(array_filter($tags, fn(string $tag): bool => $tag !== '')))
        );
    }
}
