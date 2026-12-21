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
 * Script of the Moodle app handler.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

/**
 * Builds the script the Moodle app runs for this question type.
 *
 * The app cannot load AMD modules, so the modules the browser shares with the app are turned into plain
 * scripts here. They import nothing outside this plugin, which keeps the conversion small: imports become
 * reads from an object that holds every module, and exports become the return value of a function.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class app_script {
    /** @var string[] Shared modules in amd/src, each after the ones it imports. */
    public const MODULES = ['dom', 'surface', 'highlighter', 'review'];

    /** @var string Name of the object that holds the modules. */
    private const HOLDER = 'qtann';

    /**
     * The whole script: strings, modules and the handler.
     *
     * @param string $lang Language of the strings.
     * @return string JavaScript whose last statement yields the handler.
     */
    public static function build(string $lang): string {
        $strings = json_encode(self::strings($lang), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $parts = ['var that = this;', 'var strings = ' . $strings . ';', 'var ' . self::HOLDER . ' = {};'];
        foreach (self::MODULES as $name) {
            $parts[] = self::module($name, self::read('amd/src/' . $name . '.js'));
        }
        $parts[] = self::strip_header(self::read('mobile/question.js'));
        return implode("\n", $parts);
    }

    /**
     * Strings the highlighter asks for, in one language.
     *
     * @param string $lang Language.
     * @return string[] Raw strings by key, placeholders left in.
     */
    public static function strings(string $lang): array {
        $manager = get_string_manager();
        $strings = [];
        foreach (self::string_keys() as $key) {
            $strings[$key] = $manager->get_string($key, 'qtype_annotate', null, $lang);
        }
        return $strings;
    }

    /**
     * Keys of the strings the highlighter uses, read from its source so the list exists once.
     *
     * @return string[]
     * @throws \coding_exception If the list cannot be found.
     */
    public static function string_keys(): array {
        $source = self::read('amd/src/highlighter.js');
        if (!preg_match('/^export const STRINGS = \[(.*?)\];/ms', $source, $match)) {
            throw new \coding_exception('The string list of the highlighter was not found.');
        }
        preg_match_all("/'([a-z0-9_]+)'/", $match[1], $keys);
        return $keys[1];
    }

    /**
     * Turns one ES module of this plugin into a plain script.
     *
     * @param string $name Module name.
     * @param string $source Module source.
     * @return string Script that stores the exports of the module.
     * @throws \coding_exception If the module uses syntax this conversion does not handle.
     */
    public static function module(string $name, string $source): string {
        $exports = [];
        $lines = [];
        foreach (explode("\n", self::strip_header($source)) as $line) {
            if (str_starts_with($line, 'import ')) {
                $lines[] = self::import_line($line);
            } else if (str_starts_with($line, 'export ')) {
                $lines[] = self::export_line($line, $exports);
            } else {
                $lines[] = $line;
            }
        }
        if (isset($exports['default']) && count($exports) > 1) {
            // The AMD build then returns only the default export, and the named ones are lost in the browser.
            throw new \coding_exception('Module ' . $name . ' mixes a default export with named exports.');
        }
        $returned = [];
        foreach ($exports as $exported => $local) {
            $returned[] = $exported . ': ' . $local;
        }
        return self::HOLDER . '.' . $name . " = (function() {\n'use strict';\n" . trim(implode("\n", $lines)) .
            "\nreturn {" . implode(', ', $returned) . "};\n})();";
    }

    /**
     * Converts an import of another module of this plugin.
     *
     * @param string $line Import statement.
     * @return string Statement that reads from the holder.
     * @throws \coding_exception For imports from other components.
     */
    private static function import_line(string $line): string {
        $pattern = "~^import (?:([A-Za-z_]\w*)(?:, )?)?(?:\{([\w ,]+)\})? from 'qtype_annotate/(\w+)';$~";
        if (!preg_match($pattern, $line, $match) || !in_array($match[3], self::MODULES, true)) {
            throw new \coding_exception('The Moodle app cannot load this import: ' . $line);
        }
        $from = self::HOLDER . '.' . $match[3];
        $statements = [];
        if ($match[1] !== '') {
            $statements[] = 'const ' . $match[1] . ' = ' . $from . '.default;';
        }
        if (($match[2] ?? '') !== '') {
            $names = preg_replace('/\s+as\s+/', ': ', trim($match[2]));
            $statements[] = 'const {' . $names . '} = ' . $from . ';';
        }
        return implode(' ', $statements);
    }

    /**
     * Converts an export and records its name.
     *
     * @param string $line Line that starts with export.
     * @param string[] $exports Local names by exported name, updated.
     * @return string Line without the export keyword.
     * @throws \coding_exception For forms of export this conversion does not handle.
     */
    private static function export_line(string $line, array &$exports): string {
        if (preg_match('/^export default class ([A-Za-z_]\w*)/', $line, $match)) {
            $exports['default'] = $match[1];
            return substr($line, strlen('export default '));
        }
        if (preg_match('/^export (?:const|class) ([A-Za-z_]\w*)/', $line, $match)) {
            $exports[$match[1]] = $match[1];
            return substr($line, strlen('export '));
        }
        throw new \coding_exception('The Moodle app cannot use this export: ' . $line);
    }

    /**
     * Removes the licence comment at the top of a script.
     *
     * @param string $source Source.
     * @return string
     */
    private static function strip_header(string $source): string {
        return ltrim((string)preg_replace('~\A(?://[^\n]*\n)+~', '', $source));
    }

    /**
     * Reads a file of this plugin.
     *
     * @param string $path Path inside the plugin.
     * @return string
     * @throws \coding_exception If the file is missing.
     */
    private static function read(string $path): string {
        $file = \core_component::get_plugin_directory('qtype', 'annotate') . '/' . $path;
        $source = is_readable($file) ? file_get_contents($file) : false;
        if ($source === false) {
            throw new \coding_exception('Missing file of the Moodle app script: ' . $path);
        }
        return str_replace("\r\n", "\n", $source);
    }
}
