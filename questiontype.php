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
 * Question type class.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

use qtype_annotate\local\authoring;
use qtype_annotate\local\config;
use qtype_annotate\local\document;
use qtype_annotate\local\hint;
use qtype_annotate\local\options;
use qtype_annotate\local\palette;
use qtype_annotate\local\span;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/type/questiontypebase.php');
require_once($CFG->dirroot . '/question/type/annotate/question.php');

/**
 * Stores, loads, imports and exports annotate questions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate extends question_type {
    /** @var string[] Columns of qtype_annotate_spans that are exported, besides the tag. */
    private const SPAN_FIELDS = ['spantype', 'startindex', 'endindex', 'groupid', 'weight', 'expectedfix', 'fixregex',
        'feedback'];

    #[\Override]
    public function extra_question_fields() {
        return ['qtype_annotate_options', 'sourcecontent', 'syntaxlang', 'granularitymode', 'interactionmode',
            'gradingmethod', 'gradingconfig', 'showtargetcount'];
    }

    #[\Override]
    public function is_question_manual_graded($question, $otherquestionsinuse) {
        global $DB;
        $method = $question->options->gradingmethod
            ?? $DB->get_field('qtype_annotate_options', 'gradingmethod', ['questionid' => $question->id]);
        return $method === 'hybrid';
    }

    #[\Override]
    public function save_defaults_for_new_questions(stdClass $fromform): void {
        parent::save_defaults_for_new_questions($fromform);
        foreach (['granularitymode', 'interactionmode', 'gradingmethod', 'syntaxlang'] as $name) {
            $this->set_default_value($name, (string)$fromform->$name);
        }
    }

    #[\Override]
    public function save_question_options($question) {
        global $DB;
        $data = clone $question;
        $data->granularitymode = options::pick(options::GRANULARITY, $question->granularitymode ?? null);
        $data->interactionmode = options::pick(options::INTERACTION, $question->interactionmode ?? null);
        $data->gradingmethod = options::pick(options::GRADING, $question->gradingmethod ?? null);
        $data->syntaxlang = options::pick(options::LANGUAGE, $question->syntaxlang ?? null);
        $data->showtargetcount = (int)!empty($question->showtargetcount);
        $config = isset($question->gradingconfig)
            ? config::from_json((string)$question->gradingconfig) : config::from_form($question);
        $data->gradingconfig = $config->to_json();
        $authoring = authoring::from_question($data);
        $data->sourcecontent = $authoring->source;

        $transaction = $DB->start_delegated_transaction();
        parent::save_question_options($data);
        $tagset = (int)($question->tagsetid ?? 0);
        $DB->set_field('qtype_annotate_options', 'tagsetid', $tagset, ['questionid' => $question->id]);
        $this->save_children((int)$question->id, $authoring);
        $this->save_hints($question, true);
        $transaction->allow_commit();
        return null;
    }

    /**
     * Replaces the tags and spans of a question.
     *
     * @param int $questionid Question id.
     * @param authoring $authoring Normalised input.
     */
    private function save_children(int $questionid, authoring $authoring): void {
        global $DB;
        $DB->delete_records('qtype_annotate_spans', ['questionid' => $questionid]);
        $DB->delete_records('qtype_annotate_tags', ['questionid' => $questionid]);
        $tagids = [0 => 0];
        foreach ($authoring->tags as $index => $tag) {
            $tagids[$index + 1] = $DB->insert_record('qtype_annotate_tags', [
                'questionid' => $questionid,
                'label' => $tag['label'],
                'colorhex' => $tag['color'],
                'pattern' => $tag['pattern'],
                'sortorder' => $index + 1,
            ]);
        }
        foreach ($authoring->spans as $span) {
            $DB->insert_record('qtype_annotate_spans', [
                'questionid' => $questionid,
                'groupid' => $span->group ?: null,
                'spantype' => $span->type,
                'startindex' => $span->start,
                'endindex' => $span->end,
                'tagid' => $tagids[$span->tag],
                'weight' => $span->weight,
                'expectedfix' => $span->fix,
                'fixregex' => (int)$span->fixregex,
                'feedback' => $span->feedback,
            ]);
        }
    }

    #[\Override]
    protected function save_hint_options($formdata, $number, $withparts) {
        return self::reveals_spans($formdata, (int)$number) ? '1' : null;
    }

    #[\Override]
    protected function is_hint_empty_in_form_data($formdata, $number, $withparts) {
        return parent::is_hint_empty_in_form_data($formdata, $number, $withparts)
            && !self::reveals_spans($formdata, (int)$number);
    }

    /**
     * Whether a hint reveals the state of the highlights. The form and the XML import name the field differently.
     *
     * @param stdClass $formdata Form data or imported question.
     * @param int $number Index of the hint.
     * @return bool
     */
    private static function reveals_spans(stdClass $formdata, int $number): bool {
        return !empty($formdata->hintspans[$number]) || (isset($formdata->hintoptions) && is_array($formdata->hintoptions)
            && !empty($formdata->hintoptions[$number]));
    }

    #[\Override]
    protected function make_hint($hint) {
        return hint::load_from_record($hint);
    }

    #[\Override]
    public function get_question_options($question) {
        global $DB;
        parent::get_question_options($question);
        foreach (array_slice($this->extra_question_fields(), 1) as $field) {
            $question->options->$field ??= '';
        }
        $question->options->annotatetags = array_values(
            $DB->get_records('qtype_annotate_tags', ['questionid' => $question->id], 'sortorder, id')
        );
        $question->options->annotatespans = array_values(
            $DB->get_records('qtype_annotate_spans', ['questionid' => $question->id], 'startindex, endindex, id')
        );
        return true;
    }

    #[\Override]
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        $options = $questiondata->options;
        $question->sourcecontent = (string)($options->sourcecontent ?? '');
        $question->syntaxlang = options::pick(options::LANGUAGE, $options->syntaxlang ?? null);
        $question->granularitymode = options::pick(options::GRANULARITY, $options->granularitymode ?? null);
        $question->interactionmode = options::pick(options::INTERACTION, $options->interactionmode ?? null);
        $question->gradingmethod = options::pick(options::GRADING, $options->gradingmethod ?? null);
        $question->config = config::from_json($options->gradingconfig ?? null);
        $numbers = [];
        foreach (array_values($options->annotatetags) as $index => $tag) {
            $numbers[$tag->id] = $index + 1;
            $question->annotatetags[$index + 1] = [
                'label' => $tag->label,
                'color' => $tag->colorhex,
                'pattern' => $tag->pattern,
            ];
        }
        $units = (new document($question->sourcecontent, $question->granularitymode))->count();
        foreach (array_values($options->annotatespans) as $index => $row) {
            if ((int)$row->endindex < $units) {
                $question->spans[] = self::make_span($index + 1, $row, $numbers[$row->tagid] ?? 0);
            }
        }
    }

    /**
     * Creates a span from a database row.
     *
     * @param int $number Number of the span.
     * @param stdClass $row Row of qtype_annotate_spans.
     * @param int $tag Tag number.
     * @return span
     */
    private static function make_span(int $number, stdClass $row, int $tag): span {
        return new span(
            $number,
            $row->spantype,
            (int)$row->startindex,
            (int)$row->endindex,
            $tag,
            (float)$row->weight,
            (int)$row->groupid,
            (string)$row->expectedfix,
            (bool)$row->fixregex,
            (string)$row->feedback
        );
    }

    #[\Override]
    public function delete_question($questionid, $contextid) {
        global $DB;
        $DB->delete_records('qtype_annotate_spans', ['questionid' => $questionid]);
        $DB->delete_records('qtype_annotate_tags', ['questionid' => $questionid]);
        parent::delete_question($questionid, $contextid);
    }

    #[\Override]
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $this->move_files_in_hints($questionid, $oldcontextid, $newcontextid);
    }

    #[\Override]
    protected function delete_files($questionid, $contextid) {
        parent::delete_files($questionid, $contextid);
        $this->delete_files_in_hints($questionid, $contextid);
    }

    #[\Override]
    public function get_random_guess_score($questiondata) {
        return 0;
    }

    #[\Override]
    public function get_possible_responses($questiondata) {
        $question = $this->make_question($questiondata);
        $responses = [];
        foreach ($question->spans as $span) {
            if ($span->is_target()) {
                $responses[$span->flaw()] = [
                    'right' => new question_possible_response(get_string('response_right', 'qtype_annotate'), 1),
                    'partial' => new question_possible_response(get_string('response_partial', 'qtype_annotate'), 0.5),
                    'missed' => new question_possible_response(get_string('response_missed', 'qtype_annotate'), 0),
                    null => question_possible_response::no_response(),
                ];
            }
        }
        return $responses;
    }

    #[\Override]
    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        $output = parent::export_to_xml($question, $format, $extra);
        $labels = [];
        foreach ($question->options->annotatetags as $tag) {
            $labels[$tag->id] = $tag->label;
            $output .= '    <annotatetag color="' . s($tag->colorhex) . '" pattern="' . s($tag->pattern) . "\">\n"
                . '      <label>' . $format->xml_escape($tag->label) . "</label>\n    </annotatetag>\n";
        }
        foreach ($question->options->annotatespans as $span) {
            $output .= "    <annotatespan>\n";
            foreach (self::SPAN_FIELDS as $field) {
                $output .= "      <$field>" . $format->xml_escape((string)$span->$field) . "</$field>\n";
            }
            $output .= '      <tag>' . $format->xml_escape($labels[$span->tagid] ?? '') . "</tag>\n    </annotatespan>\n";
        }
        return $output;
    }

    #[\Override]
    public function import_from_xml($data, $question, qformat_xml $format, $extra = null) {
        if (($data['@']['type'] ?? '') !== $this->name()) {
            return false;
        }
        $data['#']['answer'] ??= [];
        $result = parent::import_from_xml($data, $question, $format, $extra);
        $result->annotatetags = [];
        foreach ($data['#']['annotatetag'] ?? [] as $tag) {
            $result->annotatetags[] = [
                'label' => $format->getpath($tag, ['#', 'label', 0, '#'], ''),
                'color' => $tag['@']['color'] ?? '',
                'pattern' => $tag['@']['pattern'] ?? '',
            ];
        }
        $result->annotatespans = [];
        foreach ($data['#']['annotatespan'] ?? [] as $span) {
            $row = ['tag' => $format->getpath($span, ['#', 'tag', 0, '#'], '')];
            foreach (self::SPAN_FIELDS as $field) {
                $row[$field] = $format->getpath($span, ['#', $field, 0, '#'], '');
            }
            $result->annotatespans[] = $row;
        }
        $format->import_hints($result, $data, true, true, $format->get_format($result->questiontextformat));
        return $result;
    }
}
