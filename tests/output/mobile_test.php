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
 * Tests for the Moodle app handler.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\output;

use qtype_annotate\local\app_script;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\output\mobile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_annotate\local\app_script::class)]
/**
 * Tests for the Moodle app handler.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_annotate\output\mobile
 * @covers     \qtype_annotate\local\app_script
 */
final class mobile_test extends \advanced_testcase {
    /**
     * The handler is declared for the question delegate and works offline.
     */
    public function test_addon_declaration(): void {
        global $CFG;
        $addons = [];
        require($CFG->dirroot . '/question/type/annotate/db/mobile.php');
        $handler = $addons['qtype_annotate']['handlers']['annotate'];
        $this->assertSame('CoreQuestionDelegate', $handler['delegate']);
        $this->assertTrue(method_exists(mobile::class, $handler['method']));
        $this->assertArrayHasKey($handler['method'], $handler['offlinefunctions']);
        $this->assertStringEndsWith('/question/type/annotate/styles.css', $handler['styles']['url']);
    }

    /**
     * The content has the template and a script that ends with the handler.
     */
    public function test_content(): void {
        $content = mobile::mobile_get_annotate(['applang' => 'en', 'userid' => 2]);
        $this->assertCount(1, $content['templates']);
        $this->assertStringContainsString('(afterRender)="questionRendered()"', $content['templates'][0]['html']);
        $this->assertStringContainsString('class="qtann-app"', $content['templates'][0]['html']);
        $script = $content['javascript'];
        $this->assertStringStartsWith('var that = this;', $script);
        $this->assertStringEndsWith("result;\n", $script);
        $this->assertDoesNotMatchRegularExpression('/^\s*(import|export)\s/m', $script);
        foreach (app_script::MODULES as $module) {
            $this->assertStringContainsString('qtann.' . $module . ' = (function() {', $script);
        }
        $this->assertStringContainsString('return {STRINGS: STRINGS, Highlighter: Highlighter};', $script);
        $this->assertStringContainsString('return {start: start, init: init};', $script);
    }

    /**
     * Every string the highlighter needs exists and goes out without placeholders filled in.
     */
    public function test_strings(): void {
        $keys = app_script::string_keys();
        $this->assertContains('chooseatag', $keys);
        $this->assertContains('unitselected', $keys);
        $strings = app_script::strings('en');
        $this->assertSame($keys, array_keys($strings));
        foreach ($keys as $key) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'qtype_annotate'), $key);
        }
        $this->assertStringContainsString('{$a}', $strings['highlightcount']);
    }

    /**
     * App language codes map to installed languages, with the current one as fallback.
     */
    public function test_language(): void {
        $this->assertSame('en', mobile::language('en'));
        $this->assertSame('en', mobile::language('EN'));
        $this->assertSame(current_language(), mobile::language('xx-yy'));
        $this->assertSame(current_language(), mobile::language(''));
        $this->assertSame(current_language(), mobile::language('../en'));
    }

    /**
     * Imports and exports of plugin modules become plain statements.
     */
    public function test_module(): void {
        $source = "// Licence.\n\nimport Surface, {a as b, c} from 'qtype_annotate/surface';\n" .
            "export const x = 1;\nexport class Thing {\n}\n";
        $this->assertSame(
            "qtann.demo = (function() {\n'use strict';\n" .
            "const Surface = qtann.surface.default; const {a: b, c} = qtann.surface;\n" .
            "const x = 1;\nclass Thing {\n}\nreturn {x: x, Thing: Thing};\n})();",
            app_script::module('demo', $source)
        );
    }

    /**
     * Imports from outside the plugin are refused.
     */
    public function test_module_refuses_core_import(): void {
        $this->expectException(\coding_exception::class);
        app_script::module('demo', "import {getStrings} from 'core/str';\n");
    }

    /**
     * A default export next to named ones is refused, because the AMD build would lose the named ones.
     */
    public function test_module_refuses_mixed_exports(): void {
        $this->expectException(\coding_exception::class);
        app_script::module('demo', "export const x = 1;\nexport default class Thing {\n}\n");
    }

    /**
     * A default export alone becomes the default of the module.
     */
    public function test_module_default_export(): void {
        $script = app_script::module('demo', "export default class Thing {\n}\n");
        $this->assertStringEndsWith("return {default: Thing};\n})();", $script);
    }

    /**
     * Exports the conversion does not know are refused.
     */
    public function test_module_refuses_unknown_export(): void {
        $this->expectException(\coding_exception::class);
        app_script::module('demo', "export function go() {}\n");
    }
}
