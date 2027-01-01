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
 * Every module loads, and the review links the text with the list.
 *
 * @module     qtype_annotate/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {load, modules, page, send, template} from './kit/moodle.mjs';

for (const name of modules()) {
    test(`${name} loads and exports something`, async() => {
        page();
        assert.ok(Object.keys(await load(name)).length);
    });
}

test('In the review, a click on a mark points to its entry, and the two views change places', async() => {
    const entries = [1, 2].map((number) => ({number, text: `Word ${number}`, state: 'right', statetext: 'Right', symbol: '✓', notes: [], feedback: ''}));
    page(template('review', {id: 'r1', overlay: '<span data-mark="1">one</span> <span data-mark="2">two</span>', sidebyside: true, student: '', model: '',
        judged: true, entries, hasentries: true}));
    const {init} = await load('review');
    init('r1');
    init('r1');
    const pointed = () => [...document.querySelectorAll('.qtann-pointed')].map((entry) => entry.dataset.entry);
    document.querySelector('[data-mark="2"]').click();
    assert.deepEqual(pointed(), ['2']);
    send(document.querySelector('[data-mark="1"]'), 'mouseover');
    assert.deepEqual(pointed(), ['1']);
    document.querySelector('[data-view="compare"]').click();
    assert.deepEqual([...document.querySelectorAll('[data-panel]')].map((panel) => panel.hidden), [true, false]);
    assert.equal(document.querySelector('[data-view="compare"]').getAttribute('aria-pressed'), 'true');
});
