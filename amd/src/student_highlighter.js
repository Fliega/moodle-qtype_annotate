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
 * Lets students highlight, tag and correct parts of the text.
 *
 * @module     qtype_annotate/student_highlighter
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getStrings} from 'core/str';
import Pending from 'core/pending';
import {Highlighter, STRINGS} from 'qtype_annotate/highlighter';

/**
 * Starts the tools of one question.
 *
 * @param {String} id Id of the workspace.
 */
export const init = async(id) => {
    const root = document.getElementById(id);
    if (!root || root.dataset.ready) {
        return;
    }
    root.dataset.ready = '1';
    const pending = new Pending('qtype_annotate/student_highlighter:init');
    const values = await getStrings(STRINGS.map(key => ({key, component: 'qtype_annotate'})));
    const strings = Object.fromEntries(STRINGS.map((key, index) => [key, values[index]]));
    new Highlighter(root, strings);
    pending.resolve();
};
