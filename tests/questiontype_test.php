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
 * Tests for the question type class.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate;

use qtype_annotate\local\authoring;
use qtype_annotate\local\config;
use qtype_annotate\privacy\provider;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/edit_question_form.php');
require_once($CFG->dirroot . '/question/type/annotate/edit_annotate_form.php');
require_once($CFG->dirroot . '/question/type/annotate/tests/helper.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate_edit_form::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\authoring::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\privacy\provider::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\backup_qtype_annotate_plugin::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_qtype_annotate_plugin::class)]
/**
 * Tests for saving, exporting, importing, backup and deletion.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate
 * @covers     \qtype_annotate_edit_form
 * @covers     \qtype_annotate\local\authoring
 * @covers     \qtype_annotate\privacy\provider
 * @covers     \backup_qtype_annotate_plugin
 * @covers     \restore_qtype_annotate_plugin
 */
final class questiontype_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
    }

    /**
     * Parts of a question that must survive every kind of copy.
     *
     * @param int $id Question id.
     * @return array
     */
    private static function essence(int $id): array {
        $question = \question_bank::load_question($id);
        $hints = array_map(fn($hint): array => [$hint->hint, $hint->showspans, (bool)$hint->clearwrong], $question->hints);
        return [$question->sourcecontent, $question->granularitymode, $question->interactionmode, $question->gradingmethod,
            $question->syntaxlang, $question->config, $question->annotatetags, $question->spans, array_values($hints), ];
    }

    /**
     * Markup is stored as tags and spans, and deletion leaves nothing behind.
     */
    public function test_save_and_delete(): void {
        global $DB;
        $question = \qtype_annotate_test_helper::create('sql');
        $this->assertStringNotContainsString('[[', $question->sourcecontent);
        $this->assertSame(['Security', 'Logic'], array_column($question->annotatetags, 'label'));
        $this->assertCount(3, $question->spans);
        $this->assertSame([7, 8, 1, 3.0], [$question->spans[0]->start, $question->spans[0]->end, $question->spans[0]->tag,
            $question->spans[0]->weight]);
        $this->assertFalse($question->spans[2]->is_target());

        question_delete_question($question->id);
        foreach (['qtype_annotate_options', 'qtype_annotate_tags', 'qtype_annotate_spans'] as $table) {
            $this->assertSame(0, $DB->count_records($table));
        }
    }

    /**
     * The marking panel's data round-trips through the form.
     */
    public function test_visual_data(): void {
        $data = ['tags' => [['label' => 'T', 'color' => '#123456', 'pattern' => 'wavy']], 'spans' => [
            ['from' => 2, 'to' => 3, 'type' => 'target', 'tag' => 'T', 'weight' => 2, 'group' => 1, 'fix' => 'x',
                'fixregex' => true, 'feedback' => '[[a::b::1]]'],
        ]];
        $overrides = ['sourcecontent' => 'a b [[c::d::1]]', 'annotationdata' => json_encode($data)];
        $question = \qtype_annotate_test_helper::create('sql', $overrides);
        // With spans from the panel, brackets in the text are left alone.
        $this->assertSame('a b [[c::d::1]]', $question->sourcecontent);
        $this->assertCount(1, $question->spans);
        $this->assertSame([1, 1, 1, 'x', true], [$question->spans[0]->start, $question->spans[0]->tag, $question->spans[0]->group,
            $question->spans[0]->fix, $question->spans[0]->fixregex]);
        $method = new \ReflectionMethod(\qtype_annotate_edit_form::class, 'annotation_data');
        $options = \question_bank::load_question_data($question->id)->options;
        $this->assertEquals($data, json_decode($method->invoke(null, $options), true));
    }

    /**
     * Invalid input is reported on the right field.
     */
    public function test_errors(): void {
        $check = function (
            string $source,
            array $config = [],
            string $mode = 'freeform',
            bool $kofn = false,
            string $by = 'token'
        ): array {
            $form = (object)['sourcecontent' => $source, 'annotationdata' => '', 'granularitymode' => $by];
            return array_keys(authoring::from_question($form)->errors($mode, new config($config), $kofn));
        };
        $this->assertSame(['sourcecontent'], $check(" \n"));
        $this->assertSame(['annotationpanel'], $check('no flaws'));
        $this->assertSame([], $check('a [[b::T]] c'));
        // By lines, both flaws are the same line, and only one of them could be found.
        $this->assertSame([], $check("[[a::T]] and [[b::T]]\nc"));
        $this->assertSame(['annotationpanel'], $check("[[a::T]] and [[b::T]]\nc", [], 'freeform', false, 'line'));
        $this->assertSame(['targetk'], $check('a [[b::T]] c', ['target_k' => 2], 'freeform', true));
        $this->assertSame(['annotationpanel'], $check('{[[a::T]] | b}', ['use_variants' => true]));
        $this->assertSame(['sourcecontent'], $check(str_repeat('{a|b}', 11) . '[[c::T]]', ['use_variants' => true]));
        set_config('maxsource', 5, 'qtype_annotate');
        $this->assertSame(['sourcecontent'], $check('longer than five'));
    }

    /**
     * XML export and import keep everything.
     */
    public function test_xml(): void {
        $question = \qtype_annotate_test_helper::create('sql');
        $this->assertEquals(self::essence((int)$question->id), self::essence($this->copy_by_xml($question)));
    }

    /**
     * Signs that mean something in XML or HTML, colour codes of a log and numbers as tags survive an export.
     */
    public function test_xml_with_unusual_text(): void {
        $source = "  if (x[y[0]]>1) { p<0.05 & q }\n\n\t<b>\u{1F600}</b> ]]> \x1B[31mred\x1B[0m";
        $spans = [
            ['from' => 19, 'to' => 25, 'type' => 'target', 'tag' => '2', 'weight' => 1.5, 'fix' => 'p < 0.05',
                'feedback' => 'A & B ]]>'],
            ['from' => 37, 'to' => 38, 'type' => 'distractor', 'tag' => 'p<0.05'],
        ];
        $question = \qtype_annotate_test_helper::create('sql', [
            'sourcecontent' => $source,
            'annotationdata' => json_encode(['tags' => [['label' => 'p<0.05'], ['label' => '2']], 'spans' => $spans]),
            'granularitymode' => 'char',
        ]);
        $texts = fn($question): array => array_map(
            fn($span): string => $question->document()->text_between($span->start, $span->end),
            $question->spans
        );
        $this->assertSame(['p<0.05', "\u{1F600}"], $texts($question));
        $copy = $this->copy_by_xml($question);
        $this->assertEquals(self::essence((int)$question->id), self::essence($copy));
        $this->assertSame($texts($question), $texts(\question_bank::load_question($copy)));
    }

    /**
     * Exports a question as XML and imports it again.
     *
     * @param \qtype_annotate_question $question Question.
     * @return int Id of the copy.
     */
    private function copy_by_xml(\qtype_annotate_question $question): int {
        $format = new \qformat_xml();
        $xml = $format->writequestion(\question_bank::load_question_data($question->id));
        [$imported] = $format->readquestions(['<?xml version="1.0" encoding="UTF-8"?>' . "\n", "<quiz>$xml</quiz>"]);
        $imported->category = $question->category . ',' . $question->contextid;
        $imported->context = \context::instance_by_id($question->contextid);
        $imported->status = \core_question\local\bank\question_version_status::QUESTION_STATUS_READY;
        $new = \question_bank::get_qtype('annotate')->save_question((object)['category' => $question->category,
            'qtype' => 'annotate', 'createdby' => 2], $imported);
        $this->assertNotEquals($question->id, $new->id);
        return (int)$new->id;
    }

    /**
     * A course backup keeps everything, and restoring next to the original reuses the question.
     */
    public function test_backup(): void {
        global $CFG, $DB, $USER;
        $CFG->backup_file_logger_level = \backup::LOG_NONE;
        $course = $this->getDataGenerator()->create_course();
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $course->id]);
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $generator->create_question_category(['contextid' => \context_module::instance($quiz->cmid)->id]);
        $question = $generator->create_question('annotate', 'sql', ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);

        $backup = new \backup_controller(
            \backup::TYPE_1COURSE,
            $course->id,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $backup->get_backupid();
        $backup->execute_plan();
        $backup->destroy();
        question_delete_question($question->id);
        $newcourse = $this->getDataGenerator()->create_course();
        $before = $DB->get_fieldset_select('question', 'id', "qtype = 'annotate'");
        $restore = new \restore_controller(
            $backupid,
            $newcourse->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_NEW_COURSE
        );
        $restore->execute_precheck();
        $restore->execute_plan();
        $restore->destroy();
        $this->assertNotEmpty($before);
        foreach ($DB->get_fieldset_select('question', 'id', "qtype = 'annotate'") as $id) {
            $this->assertEquals(self::essence((int)$question->id), self::essence((int)$id));
        }
    }

    /**
     * The data built from a backup matches the data from the database.
     */
    public function test_backup_identity(): void {
        global $CFG;
        if (!method_exists(\restore_qtype_plugin::class, 'convert_backup_to_questiondata')) {
            $this->markTestSkipped('Older Moodle versions compare questions by stamp.');
        }
        require_once($CFG->dirroot . '/question/type/annotate/backup/moodle2/restore_qtype_annotate_plugin.class.php');
        $question = \qtype_annotate_test_helper::create('sql');
        $options = \question_bank::load_question_data($question->id)->options;
        $own = array_diff_key((array)$options, array_flip(['answers', 'annotatetags', 'annotatespans']));
        $backup = ['qtype' => 'annotate', 'plugin_qtype_annotate_question' => [
            'annotate' => [$own],
            'annotatetags' => ['annotatetag' => array_map(fn($tag): array => (array)$tag, $options->annotatetags)],
            'annotatespans' => ['annotatespan' => array_map(fn($span): array => (array)$span, $options->annotatespans)],
        ]];
        $converted = \restore_qtype_annotate_plugin::convert_backup_to_questiondata($backup);
        $this->assertEquals($options, $converted->options);
    }

    /**
     * Only hybrid questions need manual grading.
     */
    public function test_manual_grading(): void {
        $qtype = \question_bank::get_qtype('annotate');
        $hybrid = \question_bank::load_question_data(\qtype_annotate_test_helper::create('contract')->id);
        $auto = \question_bank::load_question_data(\qtype_annotate_test_helper::create('sql')->id);
        $this->assertTrue($qtype->is_question_manual_graded($hybrid, ''));
        $this->assertFalse($qtype->is_question_manual_graded($auto, ''));
        $this->assertTrue($qtype->can_analyse_responses());
    }

    /**
     * Author preferences are described and exported.
     */
    public function test_privacy(): void {
        global $USER;
        $form = (object)['defaultmark' => 2, 'penalty' => 0.5, 'granularitymode' => 'line', 'interactionmode' => 'brush',
            'gradingmethod' => 'f1', 'syntaxlang' => 'php'];
        \question_bank::get_qtype('annotate')->save_defaults_for_new_questions($form);
        $metadata = provider::get_metadata(new \core_privacy\local\metadata\collection('qtype_annotate'));
        $this->assertCount(count(provider::PREFERENCES), $metadata->get_collection());
        provider::export_user_preferences((int)$USER->id);
        $writer = \core_privacy\local\request\writer::with_context(\context_system::instance());
        $this->assertSame('brush', $writer->get_user_preferences('qtype_annotate')->interactionmode->value);
    }
}
