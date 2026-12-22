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
 * Editing form.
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
use qtype_annotate\local\options;
use qtype_annotate\local\palette;
use qtype_annotate\local\tagset_manager;
use qtype_annotate\local\transfer\flaw_file;

/**
 * Form for writing annotate questions.
 *
 * Tags and spans are edited in the marking panel, which keeps them as JSON in the
 * hidden annotationdata field. Without JavaScript, quick-tag markup does the job.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class qtype_annotate_edit_form extends question_edit_form {
    #[\Override]
    protected function definition_inner($mform) {
        $this->add_source_fields($mform);
        $this->add_answering_fields($mform);
        $this->add_grading_fields($mform);
        $this->add_interactive_settings(true, true);
    }

    /**
     * Adds the source text and the marking panel.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_source_fields(MoodleQuickForm $mform): void {
        global $OUTPUT, $PAGE;
        $mform->addElement('header', 'sourceheader', get_string('sourceheader', 'qtype_annotate'));
        $mform->setExpanded('sourceheader');

        $attributes = ['rows' => 12, 'cols' => 80, 'class' => 'qtann-source', 'spellcheck' => 'false'];
        $mform->addElement('textarea', 'sourcecontent', get_string('sourcecontent', 'qtype_annotate'), $attributes);
        $mform->setType('sourcecontent', PARAM_RAW);
        $mform->addHelpButton('sourcecontent', 'sourcecontent', 'qtype_annotate');

        $this->add_menu($mform, 'syntaxlang', 'syntaxlang', options::LANGUAGE);
        $this->add_menu($mform, 'granularitymode', 'granularity', options::GRANULARITY);

        $id = html_writer::random_id('qtann');
        $context = $this->categorycontext;
        $owner = tagset_manager::owner($context);
        $panel = $OUTPUT->render_from_template('qtype_annotate/author', [
            'id' => $id,
            'contextid' => $context->id,
            'canmanage' => has_capability(tagset_manager::CAPABILITY, $owner),
            'builtin' => json_encode(palette::presets()),
            'saved' => json_encode(tagset_manager::available($context)),
            'colors' => json_encode(palette::COLORS),
            'patterns' => json_encode(palette::PATTERNS),
            'maxtags' => palette::MAX_TAGS,
            'maxbytes' => flaw_file::MAX_BYTES,
        ]);
        $mform->addElement('static', 'annotationpanel', get_string('markflaws', 'qtype_annotate'), $panel);
        $mform->addElement('hidden', 'annotationdata', '', ['id' => 'id_annotationdata']);
        $mform->setType('annotationdata', PARAM_RAW);
        $mform->addElement('hidden', 'tagsetid', 0, ['id' => 'id_tagsetid']);
        $mform->setType('tagsetid', PARAM_INT);
        $PAGE->requires->js_call_amd('qtype_annotate/author_selector', 'init', [$id]);

        $mform->addElement('advcheckbox', 'usevariants', get_string('usevariants', 'qtype_annotate'));
        $mform->addHelpButton('usevariants', 'usevariants', 'qtype_annotate');
    }

    /**
     * Adds the settings for the student's side.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_answering_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'answeringheader', get_string('answeringheader', 'qtype_annotate'));
        $mform->setExpanded('answeringheader');
        $this->add_menu($mform, 'interactionmode', 'interaction', options::INTERACTION);
        $mform->addElement('advcheckbox', 'showtargetcount', get_string('showtargetcount', 'qtype_annotate'));
        $mform->addHelpButton('showtargetcount', 'showtargetcount', 'qtype_annotate');
    }

    /**
     * Adds the grading settings.
     *
     * @param MoodleQuickForm $mform Form.
     */
    private function add_grading_fields(MoodleQuickForm $mform): void {
        $mform->addElement('header', 'gradingheader', get_string('gradingheader', 'qtype_annotate'));
        $mform->setExpanded('gradingheader');
        $this->add_menu($mform, 'gradingmethod', 'grading', options::GRADING);

        $mform->addElement('text', 'targetk', get_string('targetk', 'qtype_annotate'), ['size' => 4]);
        $mform->setType('targetk', PARAM_INT);
        $mform->setDefault('targetk', config::DEFAULTS['target_k']);
        $mform->addHelpButton('targetk', 'targetk', 'qtype_annotate');
        $mform->hideIf('targetk', 'gradingmethod', 'neq', 'kofn');

        $this->add_number($mform, 'tag_multiplier', [0, 0.25, 0.5, 0.75, 1], true);
        $mform->hideIf('tagmultiplier', 'gradingmethod', 'eq', 'allornothing');
        $mform->hideIf('tagmultiplier', 'interactionmode', 'eq', 'notags');
        $this->add_number($mform, 'fix_multiplier', [0, 0.25, 0.5, 0.75, 1], true);
        $mform->hideIf('fixmultiplier', 'interactionmode', 'neq', 'findfix');
        $mform->hideIf('fixmultiplier', 'gradingmethod', 'in', ['allornothing', 'f1', 'hybrid']);

        $modes = [config::PENALTY_LINEAR, config::PENALTY_PROGRESSIVE, config::PENALTY_NONE];
        $this->add_menu($mform, 'fppenaltymode', 'fppenaltymode', $modes);
        $mform->hideIf('fppenaltymode', 'gradingmethod', 'in', ['allornothing', 'f1']);
        $this->add_number($mform, 'fp_penalty', [0.1, 0.25, 0.5, 1, 2], false);
        $mform->hideIf('fppenalty', 'gradingmethod', 'in', ['allornothing', 'f1']);
        $mform->hideIf('fppenalty', 'fppenaltymode', 'eq', config::PENALTY_NONE);

        $this->add_number($mform, 'min_iou', [0.25, 0.5, 0.6, 0.75, 0.9, 1], true);
        $mform->setAdvanced('miniou');
        $mform->addElement(
            'select',
            'tolerancetokens',
            get_string('tolerancetokens', 'qtype_annotate'),
            [0 => '0', 1 => '±1', 2 => '±2']
        );
        $mform->addHelpButton('tolerancetokens', 'tolerancetokens', 'qtype_annotate');
        $mform->setAdvanced('tolerancetokens');
        $mform->addElement('advcheckbox', 'ignorepunctuation', get_string('ignorepunctuation', 'qtype_annotate'));
        $mform->setDefault('ignorepunctuation', 1);
        $mform->addHelpButton('ignorepunctuation', 'ignorepunctuation', 'qtype_annotate');
        $mform->setAdvanced('ignorepunctuation');
    }

    /**
     * Adds a select element with a help button. The default follows the author's last choice.
     *
     * @param MoodleQuickForm $mform Form.
     * @param string $name Field name, also its label string.
     * @param string $prefix Prefix of the option strings.
     * @param string[] $allowed Allowed values.
     */
    private function add_menu(MoodleQuickForm $mform, string $name, string $prefix, array $allowed): void {
        $mform->addElement('select', $name, get_string($name, 'qtype_annotate'), options::menu($prefix, $allowed));
        $mform->addHelpButton($name, $name, 'qtype_annotate');
        $site = get_config('qtype_annotate', 'default' . $name) ?: $allowed[0];
        $mform->setDefault($name, options::pick($allowed, $this->get_default_value($name, $site)));
    }

    /**
     * Adds a select element with numbers, including the stored one if it is unusual.
     *
     * @param MoodleQuickForm $mform Form.
     * @param string $key Key in the grading parameters.
     * @param float[] $values Values on offer.
     * @param bool $percent Whether to show percentages.
     */
    private function add_number(MoodleQuickForm $mform, string $key, array $values, bool $percent): void {
        $name = config::field($key);
        $values[] = config::from_json($this->question->options->gradingconfig ?? null)->to_array()[$key];
        $values = array_unique(array_map('floatval', $values));
        sort($values);
        $menu = [];
        foreach ($values as $value) {
            $menu[(string)$value] = $percent ? format_float($value * 100, 2, true, true) . '%'
                : format_float($value, 4, true, true);
        }
        $mform->addElement('select', $name, get_string($name, 'qtype_annotate'), $menu);
        $mform->setDefault($name, (string)config::DEFAULTS[$key]);
        $mform->addHelpButton($name, $name, 'qtype_annotate');
    }

    #[\Override]
    protected function get_hint_fields($withclearwrong = false, $withshownumpartscorrect = false) {
        [$repeated, $options] = parent::get_hint_fields($withclearwrong, $withshownumpartscorrect);
        $label = get_string('hintshowspans', 'qtype_annotate');
        $repeated[] = $this->_form->createElement('advcheckbox', 'hintspans', '', $label);
        return [$repeated, $options];
    }

    #[\Override]
    protected function data_preprocessing($question) {
        global $DB;
        $question = parent::data_preprocessing($question);
        $question = $this->data_preprocessing_hints($question, true, true);
        foreach (array_values($question->hints ?? []) as $index => $hint) {
            $question->hintspans[$index] = (int)!empty($hint->options);
        }
        if (empty($question->options->annotatetags) && empty($question->options->annotatespans)) {
            return $question;
        }
        foreach (config::from_json($question->options->gradingconfig)->to_array() as $key => $value) {
            $field = config::field($key);
            $question->$field = is_bool($value) ? (int)$value : (string)$value;
        }
        $question->annotationdata = self::annotation_data($question->options);
        $tagset = $DB->get_field('qtype_annotate_options', 'tagsetid', ['questionid' => $question->id ?? 0]);
        $question->tagsetid = (int)$tagset;
        return $question;
    }

    /**
     * Encodes stored tags and spans for the marking panel.
     *
     * @param stdClass $options Question options.
     * @return string JSON.
     */
    private static function annotation_data(stdClass $options): string {
        $labels = array_column($options->annotatetags, 'label', 'id');
        $spans = [];
        foreach ($options->annotatespans as $span) {
            $spans[] = ['tag' => $labels[$span->tagid] ?? ''] + (array)$span;
        }
        $tags = [];
        foreach ($options->annotatetags as $tag) {
            $tags[] = ['label' => $tag->label, 'color' => $tag->colorhex, 'pattern' => $tag->pattern];
        }
        $document = new document($options->sourcecontent, $options->granularitymode);
        return json_encode(
            ['tags' => $tags, 'spans' => authoring::to_characters($document, $spans)],
            JSON_UNESCAPED_UNICODE
        );
    }

    #[\Override]
    public function validation($fromform, $files) {
        $errors = parent::validation($fromform, $files);
        $form = (object)$fromform;
        $checks = authoring::from_question($form)
            ->errors($form->interactionmode, config::from_form($form), $form->gradingmethod === 'kofn');
        return $errors + $checks;
    }

    #[\Override]
    public function qtype() {
        return 'annotate';
    }
}
