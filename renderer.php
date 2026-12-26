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
 * Renderer class.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_annotate\grading\match_result;
use qtype_annotate\local\highlight;
use qtype_annotate\local\hint;
use qtype_annotate\local\response;
use qtype_annotate\local\span;
use qtype_annotate\output\mark;
use qtype_annotate\output\text_view;

/**
 * Generates the output for annotate questions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate_renderer extends qtype_renderer {
    /** @var string[] Badge symbol by highlight state. */
    private const SYMBOLS = [
        match_result::RIGHT => '✓',
        match_result::PARTIAL => '~',
        match_result::NEAR => '~',
        match_result::WRONG => '✗',
        match_result::DECOY => '✗',
        match_result::SPARE => '=',
        match_result::BLANK => '',
        'missed' => '!',
    ];

    #[\Override]
    public function formulation_and_controls(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $output = html_writer::div($question->format_questiontext($qa), 'qtext');
        $review = $options->correctness || $options->rightanswer || $this->hint_reveals($qa, $options);
        if ($options->readonly && $review) {
            $output .= $this->review($qa, $options);
        } else {
            $output .= $this->workspace($qa, (bool)$options->readonly);
        }
        if ($qa->get_state() === question_state::$invalid) {
            $error = $question->get_validation_error($qa->get_last_qt_data());
            $output .= html_writer::nonempty_tag('div', $error, ['class' => 'validationerror']);
        }
        return $output;
    }

    #[\Override]
    public function clear_wrong(question_attempt $qa) {
        $response = $qa->get_last_qt_data();
        if (!$response) {
            return '';
        }
        // The base class escapes twice, which breaks the JSON of the highlights.
        return html_writer::empty_tag('input', [
            'type' => 'hidden',
            'name' => $qa->get_qt_field_name('answer'),
            'value' => $qa->get_question()->clear_wrong_from_response($response)['answer'],
        ]);
    }

    /**
     * Whether the current hint reveals which highlights are right.
     *
     * @param question_attempt $qa Attempt.
     * @param question_display_options $options Display options.
     * @return bool
     */
    private function hint_reveals(question_attempt $qa, question_display_options $options): bool {
        $hint = $options->feedback ? $qa->get_applicable_hint() : null;
        return $hint instanceof hint && $hint->showspans;
    }

    /**
     * Renders the text with the student's highlights and, during the attempt, the tools.
     *
     * @param question_attempt $qa Attempt.
     * @param bool $readonly Whether the response is final.
     * @return string HTML.
     */
    private function workspace(question_attempt $qa, bool $readonly): string {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $highlights = $question->highlights($response);
        $view = new text_view($question->document(), $question->syntaxlang);
        $tags = $this->tags($question);
        $entries = [];
        $marks = [];
        foreach ($readonly ? $highlights : [] as $index => $highlight) {
            $tag = $tags[$highlight->tag - 1] ?? null;
            $marks[] = $this->tag_mark($highlight, $tag, $index + 1);
            $entries[] = $this->entry($question, $highlight, $index + 1);
        }
        $id = $qa->get_outer_question_div_unique_id() . '_qtann';
        $context = [
            'id' => $id,
            'readonly' => $readonly,
            'inputname' => $qa->get_qt_field_name('answer'),
            'value' => response::encode($highlights),
            'text' => $view->render($marks),
            'mode' => $question->interactionmode,
            'usetags' => (bool)$question->uses_tags(),
            'usefixes' => $question->uses_fixes(),
            'presegmented' => $question->interactionmode === 'presegmented',
            'tags' => $tags,
            'tagsjson' => json_encode($tags),
            'chunks' => $question->interactionmode === 'presegmented' && !$readonly ? json_encode($question->chunks()) : '',
            'maxhighlights' => response::limit(),
            'maxfix' => response::MAX_FIX,
            'help' => get_string('help_' . $question->interactionmode, 'qtype_annotate'),
            'targetcount' => $question->showtargetcount ? count($question->match([])->flaws) : 0,
            'entries' => $entries,
            'hasentries' => (bool)$entries,
        ];
        if (!$readonly) {
            $this->page->requires->js_call_amd('qtype_annotate/student_highlighter', 'init', [$id]);
        }
        return $this->render_from_template('qtype_annotate/workspace', $context);
    }

    /**
     * Tags prepared for output.
     *
     * @param qtype_annotate_question $question Question.
     * @return array[]
     */
    private function tags(qtype_annotate_question $question): array {
        $tags = [];
        foreach ($question->uses_tags() ? $question->annotatetags : [] as $number => $tag) {
            $tags[] = [
                'number' => $number,
                'label' => $this->label($question, $number),
                'color' => $tag['color'],
                'pattern' => $tag['pattern'],
                'hotkey' => $number <= 9 ? $number : '',
            ];
        }
        return $tags;
    }

    /**
     * Label of a tag as plain text.
     *
     * @param qtype_annotate_question $question Question.
     * @param int $number Tag number.
     * @return string Empty for no tag.
     */
    private function label(qtype_annotate_question $question, int $number): string {
        $tag = $question->annotatetags[$number] ?? null;
        $options = ['context' => $question->contextid, 'escape' => false];
        return $tag ? format_string($tag['label'], true, $options) : '';
    }

    /**
     * Mark of a highlight in the colour of its tag.
     *
     * @param highlight $highlight Highlight.
     * @param array|null $tag Tag.
     * @param int $reference Number in the list.
     * @return mark
     */
    private function tag_mark(highlight $highlight, ?array $tag, int $reference): mark {
        return new mark(
            $highlight->start,
            $highlight->end,
            'tag',
            $tag['label'] ?? '',
            $tag['color'] ?? '',
            $tag['pattern'] ?? 'solid',
            $reference
        );
    }

    /**
     * List entry of a highlight without any judgement.
     *
     * @param qtype_annotate_question $question Question.
     * @param highlight $highlight Highlight.
     * @param int $number Number in the list.
     * @return array
     */
    private function entry(qtype_annotate_question $question, highlight $highlight, int $number): array {
        return [
            'number' => $number,
            'text' => $question->document()->text_between($highlight->start, $highlight->end),
            'tag' => $question->uses_tags() ? $this->label($question, $highlight->tag) : '',
            'fix' => $highlight->fix === '' ? '' : get_string('yourfix', 'qtype_annotate', $highlight->fix),
        ];
    }

    /**
     * Renders the review: overlay, side-by-side comparison and the list of findings.
     *
     * @param question_attempt $qa Attempt.
     * @param question_display_options $options Display options.
     * @return string HTML.
     */
    private function review(question_attempt $qa, question_display_options $options): string {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        $highlights = $question->highlights($response);
        $match = $question->match($response);
        $showall = (bool)$options->rightanswer;
        $judge = $options->correctness || $this->hint_reveals($qa, $options);
        $view = new text_view($question->document(), $question->syntaxlang);
        $tags = $this->tags($question);

        $entries = [];
        $overlay = [];
        $student = [];
        foreach ($highlights as $index => $highlight) {
            $number = $index + 1;
            $state = $match->states[$index];
            $student[] = $this->tag_mark($highlight, $tags[$highlight->tag - 1] ?? null, $number);
            $overlay[] = $judge ? new mark($highlight->start, $highlight->end, $state, self::SYMBOLS[$state], '', '', $number)
                : end($student);
            $entry = $this->entry($question, $highlight, $number);
            $entries[] = $judge ? $this->judged($question, $entry, $match, $index, $options) : $entry;
        }
        foreach ($showall ? $match->missed() : [] as $alternatives) {
            $number = count($entries) + 1;
            $overlay[] = $this->missed_mark($alternatives[0], $number);
            $entries[] = $this->missed_entry($question, $alternatives[0], $number, (bool)$options->feedback);
        }
        $id = $qa->get_outer_question_div_unique_id() . '_qtann';
        $this->page->requires->js_call_amd('qtype_annotate/review', 'init', [$id]);
        return $this->render_from_template('qtype_annotate/review', [
            'id' => $id,
            'overlay' => $view->render($overlay, true),
            'sidebyside' => $showall,
            'student' => $showall ? $view->render($student, true) : '',
            'model' => $showall ? $view->render($this->model_marks($question, $tags), true) : '',
            'judged' => $judge,
            'entries' => $entries,
            'hasentries' => (bool)$entries,
        ]);
    }

    /**
     * Mark of a flaw the student missed.
     *
     * @param span $span Flaw.
     * @param int $reference Number in the list.
     * @return mark
     */
    private function missed_mark(span $span, int $reference): mark {
        return new mark($span->start, $span->end, 'missed', self::SYMBOLS['missed'], '', '', $reference);
    }

    /**
     * Marks of the model answer.
     *
     * @param qtype_annotate_question $question Question.
     * @param array[] $tags Tags prepared for output.
     * @return mark[]
     */
    private function model_marks(qtype_annotate_question $question, array $tags): array {
        $marks = [];
        foreach ($question->attempt_spans() as $span) {
            if ($span->is_target()) {
                $highlight = new highlight($span->start, $span->end, $span->tag);
                $marks[] = $this->tag_mark($highlight, $tags[$span->tag - 1] ?? null, 0);
            }
        }
        return $marks;
    }

    /**
     * Adds state, explanation and feedback to a list entry.
     *
     * @param qtype_annotate_question $question Question.
     * @param array $entry Entry.
     * @param match_result $match Match.
     * @param int $index Highlight index.
     * @param question_display_options $options Display options.
     * @return array
     */
    private function judged(
        qtype_annotate_question $question,
        array $entry,
        match_result $match,
        int $index,
        question_display_options $options
    ): array {
        $state = $match->states[$index];
        $span = $match->related[$index] ?? null;
        $notes = [];
        foreach ($match->pairs as $pair) {
            if (in_array($index, $pair->highlights, true)) {
                $notes = $this->pair_notes($question, $pair, (bool)$options->rightanswer);
            }
        }
        $explains = in_array($state, [match_result::RIGHT, match_result::PARTIAL, match_result::DECOY, match_result::SPARE], true);
        return $entry + [
            'state' => $state,
            'statetext' => get_string('state_' . $state, 'qtype_annotate'),
            'symbol' => self::SYMBOLS[$state],
            'notes' => $notes,
            'feedback' => $options->feedback && $explains && $span ? $this->feedback_text($span) : '',
        ];
    }

    /**
     * Explains why a match did not get full credit.
     *
     * @param qtype_annotate_question $question Question.
     * @param \qtype_annotate\grading\pair $pair Match.
     * @param bool $reveal Whether the right answer may be shown.
     * @return string[]
     */
    private function pair_notes(qtype_annotate_question $question, \qtype_annotate\grading\pair $pair, bool $reveal): array {
        $notes = [];
        if ($pair->iou < match_result::HIGH) {
            $notes[] = get_string('note_overlap', 'qtype_annotate', format_float($pair->iou * 100, 0) . '%');
        }
        if (!$pair->tagright) {
            $notes[] = $reveal ? get_string('note_expectedtag', 'qtype_annotate', $this->label($question, $pair->span->tag))
                : get_string('note_wrongtag', 'qtype_annotate');
        }
        if (!$pair->fixright) {
            $notes[] = get_string('note_wrongfix', 'qtype_annotate');
        }
        if ($reveal && $question->uses_fixes() && $pair->span->fix !== '' && !$pair->span->fixregex) {
            $notes[] = get_string('note_expectedfix', 'qtype_annotate', $pair->span->fix);
        }
        return $notes;
    }

    /**
     * List entry of a flaw the student missed.
     *
     * @param qtype_annotate_question $question Question.
     * @param span $span Flaw.
     * @param int $number Number in the list.
     * @param bool $feedback Whether feedback may be shown.
     * @return array
     */
    private function missed_entry(qtype_annotate_question $question, span $span, int $number, bool $feedback): array {
        $notes = [];
        if ($question->uses_fixes() && $span->fix !== '' && !$span->fixregex) {
            $notes[] = get_string('note_expectedfix', 'qtype_annotate', $span->fix);
        }
        return [
            'number' => $number,
            'text' => $question->document()->text_between($span->start, $span->end),
            'tag' => $question->uses_tags() ? $this->label($question, $span->tag) : '',
            'fix' => '',
            'state' => 'missed',
            'statetext' => get_string('state_missed', 'qtype_annotate'),
            'symbol' => self::SYMBOLS['missed'],
            'notes' => $notes,
            'feedback' => $feedback ? $this->feedback_text($span) : '',
        ];
    }

    /**
     * Feedback of a span as HTML.
     *
     * @param span $span Span.
     * @return string
     */
    private function feedback_text(span $span): string {
        return $span->feedback === '' ? '' : format_text($span->feedback, FORMAT_PLAIN);
    }

    #[\Override]
    public function specific_feedback(question_attempt $qa) {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        if ($question->gradingmethod === 'hybrid' || !$question->is_gradable_response($response)) {
            return '';
        }
        $match = $question->match($response);
        return get_string('resultsummary', 'qtype_annotate', [
            'found' => count($match->pairs),
            'total' => count($match->flaws),
            'wrong' => $match->wrong(),
        ]);
    }

    #[\Override]
    public function manual_comment(question_attempt $qa, question_display_options $options) {
        $question = $qa->get_question();
        $response = $qa->get_last_qt_data();
        if ($options->manualcomment !== question_display_options::EDITABLE || $question->gradingmethod !== 'hybrid') {
            return '';
        }
        $match = $question->match($response);
        $rows = [];
        foreach ($question->highlights($response) as $index => $highlight) {
            $rows[] = ['state' => $match->states[$index], 'symbol' => self::SYMBOLS[$match->states[$index]],
                'statetext' => get_string('state_' . $match->states[$index], 'qtype_annotate'), ]
                + $this->entry($question, $highlight, $index + 1);
        }
        $fraction = $question->calculate_fraction($response);
        return $this->render_from_template('qtype_annotate/grading_aid', [
            'suggestion' => get_string('suggestedmark', 'qtype_annotate', [
                'mark' => format_float($fraction * $qa->get_max_mark(), $options->markdp),
                'max' => $qa->format_max_mark($options->markdp),
            ]),
            'found' => get_string('resultsummary', 'qtype_annotate', [
                'found' => count($match->pairs),
                'total' => count($match->flaws),
                'wrong' => $match->wrong(),
            ]),
            'entries' => $rows,
            'hasentries' => (bool)$rows,
        ]);
    }
}
