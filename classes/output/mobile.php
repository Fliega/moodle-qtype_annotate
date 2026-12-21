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
 * Moodle app support.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\output;

use qtype_annotate\local\app_script;

/**
 * Content the Moodle app asks for through tool_mobile_get_content.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class mobile {
    /** @var string Angular template that shows the HTML the server renders for the question. */
    private const TEMPLATE = '<div class="qtann-app" *ngIf="question && question.text !== undefined">' .
        '<core-format-text [text]="question.text" [component]="component" [componentId]="componentId" ' .
        '[contextLevel]="contextLevel" [contextInstanceId]="contextInstanceId" [courseId]="courseId" ' .
        '(afterRender)="questionRendered()"></core-format-text></div>';

    /**
     * Template and script of the question handler.
     *
     * The result does not depend on the user, so the app may keep it for offline attempts.
     *
     * @param array $args Arguments from the app, applang among them.
     * @return array Templates, script and other data.
     */
    public static function mobile_get_annotate(array $args): array {
        return [
            'templates' => [['id' => 'main', 'html' => self::TEMPLATE]],
            'javascript' => app_script::build(self::language((string)($args['applang'] ?? ''))),
            'otherdata' => '',
        ];
    }

    /**
     * Installed language that matches the language of the app.
     *
     * @param string $applang Language code of the app, such as pt-br.
     * @return string Moodle language code.
     */
    public static function language(string $applang): string {
        $lang = clean_param(str_replace('-', '_', strtolower($applang)), PARAM_LANG);
        return $lang === '' ? current_language() : $lang;
    }
}
