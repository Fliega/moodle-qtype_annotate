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
 * Tests for the web services that import and export flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\external;

use core_external\external_api;
use qtype_annotate\local\options;
use qtype_annotate\local\transfer\flaw_file;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\check_import::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\export_flaws::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\external\helper::class)]
/**
 * Tests for the web services that import and export flaws.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\external\check_import
 * @covers     \qtype_annotate\external\export_flaws
 * @covers     \qtype_annotate\external\helper
 */
final class transfer_test extends \advanced_testcase {
    /** @var string Marked spans of the text "a b a". */
    private const SPANS = '[{"from":4,"to":5,"type":"target","tag":"X","weight":2,"feedback":"é"}]';

    /**
     * Creates a course and logs in as a user with a role in it.
     *
     * @param string $role Role.
     * @return int Context id.
     */
    private function enter(string $role = 'editingteacher'): int {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_and_enrol($course, $role));
        return \context_course::instance($course->id)->id;
    }

    /**
     * An exported file can be imported.
     */
    public function test_round_trip(): void {
        $contextid = $this->enter();
        foreach ([flaw_file::CSV, flaw_file::JSON] as $format) {
            $file = export_flaws::execute($contextid, 'a b a', 'token', self::SPANS, $format);
            $file = external_api::clean_returnvalue(export_flaws::execute_returns(), $file);
            $result = check_import::execute($contextid, 'a b a', 'token', '[]', '[]', base64_encode($file['content']));
            $result = external_api::clean_returnvalue(check_import::execute_returns(), $result);
            $this->assertSame('matched', $result['rows'][0]['status']);
            $this->assertSame(1, $result['rows'][0]['line']);
            $span = json_decode($result['spans'], true)[0];
            $expected = ['from' => 4, 'to' => 5, 'tag' => 'X', 'weight' => 2, 'feedback' => 'é'];
            $this->assertEquals($expected, array_intersect_key($span, $expected));
        }
    }

    /**
     * A file that is too large is reported as such.
     */
    public function test_large_file(): void {
        $contextid = $this->enter();
        $this->expectExceptionMessage(get_string('error_importsize', 'qtype_annotate', display_size(flaw_file::MAX_BYTES)));
        check_import::execute($contextid, 'a', 'token', '[]', '[]', base64_encode(str_repeat('a', 2 * flaw_file::MAX_BYTES)));
    }

    /**
     * A source text that is far too long is refused.
     */
    public function test_long_source(): void {
        $contextid = $this->enter();
        $this->expectExceptionMessage(get_string('error_sourcelong', 'qtype_annotate', options::max_source()));
        export_flaws::execute($contextid, str_repeat('a', 3 * options::max_source() + 1), 'token', '[]', 'csv');
    }

    /**
     * The file has to be base64.
     */
    public function test_bad_encoding(): void {
        $contextid = $this->enter();
        $this->expectException(\invalid_parameter_exception::class);
        check_import::execute($contextid, 'a', 'token', '[]', '[]', '***');
    }

    /**
     * Only two formats exist.
     */
    public function test_unknown_format(): void {
        $contextid = $this->enter();
        $this->expectException(\invalid_parameter_exception::class);
        export_flaws::execute($contextid, 'a', 'token', '[]', 'xml');
    }

    /**
     * Students cannot import.
     */
    public function test_import_refused(): void {
        $contextid = $this->enter('student');
        $this->expectException(\required_capability_exception::class);
        check_import::execute($contextid, 'a', 'token', '[]', '[]', '');
    }

    /**
     * Students cannot export.
     */
    public function test_export_refused(): void {
        $contextid = $this->enter('student');
        $this->expectException(\required_capability_exception::class);
        export_flaws::execute($contextid, 'a', 'token', '[]', 'csv');
    }
}
