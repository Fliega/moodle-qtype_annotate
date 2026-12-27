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
 * Tests for tag presets and web services.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\external;

use core_external\external_api;
use qtype_annotate\event\tagset_created;
use qtype_annotate\event\tagset_deleted;
use qtype_annotate\event\tagset_updated;
use qtype_annotate\local\tagset_manager;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\delete_tagset::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\helper::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\parse_markup::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\save_tagset::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\event\tagset_base::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\event\tagset_created::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\event\tagset_deleted::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\event\tagset_updated::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\palette::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\plain_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\tagset_manager::class)]
/**
 * Tests for saving, listing and deleting presets, and for parsing markup.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\external\delete_tagset
 * @covers     \qtype_annotate\external\helper
 * @covers     \qtype_annotate\external\parse_markup
 * @covers     \qtype_annotate\external\save_tagset
 * @covers     \qtype_annotate\event\tagset_base
 * @covers     \qtype_annotate\event\tagset_created
 * @covers     \qtype_annotate\event\tagset_deleted
 * @covers     \qtype_annotate\event\tagset_updated
 * @covers     \qtype_annotate\local\palette
 * @covers     \qtype_annotate\local\plain_text
 * @covers     \qtype_annotate\local\tagset_manager
 */
final class tagset_test extends \advanced_testcase {
    /** @var array Sample tags. */
    private const TAGS = [['label' => 'One', 'color' => '#111111', 'pattern' => 'dotted']];

    /**
     * Creates a course with a teacher and logs in as that teacher.
     *
     * @return \stdClass Course.
     */
    private function teach(): \stdClass {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'editingteacher'));
        return $course;
    }

    /**
     * Presets are created, replaced, listed and deleted, with an event each time.
     */
    public function test_life_cycle(): void {
        global $DB;
        $course = $this->teach();
        $contextid = \context_course::instance($course->id)->id;
        $sink = $this->redirectEvents();
        $list = save_tagset::execute($contextid, 'Mine', self::TAGS);
        $list = external_api::clean_returnvalue(save_tagset::execute_returns(), $list);
        $this->assertSame('Mine', $list[0]['name']);
        $this->assertTrue($list[0]['canmanage']);
        $this->assertEquals(self::TAGS, $list[0]['tags']);

        save_tagset::execute($contextid, 'Mine', [['label' => 'Two']]);
        $this->assertSame(1, $DB->count_records('qtype_annotate_tagsets'));
        $this->assertSame([], delete_tagset::execute($contextid, $list[0]['id']));

        $events = array_values(array_filter($sink->get_events(), fn($event): bool => $event->component === 'qtype_annotate'));
        $this->assertSame([tagset_created::class, tagset_updated::class, tagset_deleted::class], array_map('get_class', $events));
        foreach ($events as $event) {
            $this->assertSame($contextid, $event->contextid);
            $this->assertNotEmpty($event->get_description());
            $this->assertNotEmpty($event::get_name());
        }
    }

    /**
     * Names with a "<" are kept, tags in names are removed.
     */
    public function test_names_like_markup(): void {
        $course = $this->teach();
        $contextid = \context_course::instance($course->id)->id;
        $tags = [['label' => 'p<0.05'], ['label' => 'a<b'], ['label' => '<b>Bold</b> & "new"']];
        save_tagset::execute($contextid, 'a<b & c', $tags);
        $list = save_tagset::execute($contextid, '<<b>i>x</b>', $tags);
        $list = external_api::clean_returnvalue(save_tagset::execute_returns(), $list);
        $this->assertEqualsCanonicalizing(['a<b & c', 'x'], array_column($list, 'name'));
        $this->assertSame(['p<0.05', 'a<b', 'Bold & "new"'], array_column($list[0]['tags'], 'label'));
    }

    /**
     * Presets are visible below their context only and vanish with the course.
     */
    public function test_scope(): void {
        global $DB;
        $course = $this->teach();
        $this->setAdminUser();
        $context = \context_course::instance($course->id);
        $other = \context_course::instance($this->getDataGenerator()->create_course()->id);
        $quiz = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $module = \context_module::instance($quiz->cmid);
        $this->assertSame($context->id, tagset_manager::owner($module)->id);
        tagset_manager::save($context, 'Course', self::TAGS);
        tagset_manager::save(\context_system::instance(), 'Site', self::TAGS);
        $this->assertSame(['Course', 'Site'], array_column(tagset_manager::available($module), 'name'));
        $this->assertSame(['Site'], array_column(tagset_manager::available($other), 'name'));
        delete_course($course, false);
        $this->assertSame(1, $DB->count_records('qtype_annotate_tagsets'));
    }

    /**
     * Students cannot use the services.
     */
    public function test_students_refused(): void {
        $course = $this->teach();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, 'student'));
        $this->expectException(\required_capability_exception::class);
        save_tagset::execute(\context_course::instance($course->id)->id, 'Mine', self::TAGS);
    }

    /**
     * Teachers cannot delete presets of other courses.
     */
    public function test_foreign_preset(): void {
        $course = $this->teach();
        $id = tagset_manager::save(\context_system::instance(), 'Site', self::TAGS);
        $this->expectException(\required_capability_exception::class);
        delete_tagset::execute(\context_course::instance($course->id)->id, $id);
    }

    /**
     * Presets need a tag.
     */
    public function test_empty_preset(): void {
        $course = $this->teach();
        $this->expectException(\moodle_exception::class);
        save_tagset::execute(\context_course::instance($course->id)->id, 'Mine', []);
    }

    /**
     * Parsing keeps earlier spans in place.
     */
    public function test_parse_markup(): void {
        $course = $this->teach();
        $spans = json_encode([['from' => 13, 'to' => 14, 'type' => 'target', 'tag' => 'Old']]);
        $result = parse_markup::execute(\context_course::instance($course->id)->id, 'a [[b::New]] c', $spans);
        $result = external_api::clean_returnvalue(parse_markup::execute_returns(), $result);
        $this->assertSame('a b c', $result['source']);
        $spans = json_decode($result['spans'], true);
        $this->assertSame([['New', 2, 3], ['Old', 4, 5]], array_map(
            fn(array $span): array => [$span['tag'], $span['from'], $span['to']],
            $spans
        ));
    }
}
