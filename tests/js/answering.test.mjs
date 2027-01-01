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
 * Answering: marks by mouse, touch and keyboard, tags, corrections, and steps back.
 *
 * @module     qtype_annotate/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {test} from 'node:test';
import {choose, key, send, texts, type} from './kit/moodle.mjs';
import {attempt} from './annotate.mjs';

const fixes = {more: {usefixes: true, mode: 'findfix'}};

test('A range is dragged, gets a tag, and the quiz hears of it', async() => {
    const question = await attempt();
    question.pointer.drag(2, 1);
    assert.deepEqual(question.answer(), []);
    question.pick('p<0.05 & <b>co</b>');
    assert.deepEqual(question.answer(), [{s: 1, e: 2, t: 2}]);
    assert.equal(question.heard.length, 1);
    assert.deepEqual(question.marked(), ['go', 'to']);
    assert.equal(question.popover(), null);
    assert.equal(question.root.querySelector('b'), null);
});

test('The mouse button may be let go beside the text', async() => {
    const question = await attempt({tags: []});
    question.pointer.down(5);
    question.pointer.over(7);
    question.pointer.up(-1, document.getElementById('elsewhere'));
    assert.deepEqual(question.answer(), [{s: 5, e: 7, t: 0}]);
    // Nothing goes on when the mouse comes back.
    question.pointer.over(9);
    assert.equal(question.region('text').querySelector('.qtann-preview'), null);
    question.pointer.up(9);
    assert.equal(question.answer().length, 1);
});

test('On a phone, two taps mark a range, and a tap on a mark opens it', async() => {
    const question = await attempt();
    question.pointer.tap(1);
    assert.equal(question.says(), texts.anchored);
    question.pointer.tap(3);
    question.pick('Grammar');
    assert.deepEqual(question.answer(), [{s: 1, e: 3, t: 1}]);
    question.pointer.tap(2);
    question.pick(texts.removehighlight);
    assert.deepEqual(question.answer(), []);
});

test('The keyboard marks, tags, changes the size and removes', async() => {
    const question = await attempt();
    const text = question.region('text');
    text.focus();
    key(text, 'ArrowRight');
    key(text, 'ArrowRight', {shiftKey: true});
    assert.equal(key(text, '2'), false);
    assert.deepEqual(question.answer(), [{s: 1, e: 2, t: 2}]);
    key(text, ']');
    key(text, '{');
    assert.deepEqual(question.answer(), [{s: 2, e: 3, t: 2}]);
    key(text, '1');
    assert.equal(question.answer()[0].t, 1);
    key(text, 'Delete');
    assert.deepEqual(question.answer(), []);
    // The tabulator leaves the text, and no other key is taken away.
    assert.equal(key(text, 'Tab'), true);
    assert.equal(key(text, '9'), true);
});

test('A new mark cuts back the ones below it', async() => {
    const question = await attempt({tags: [], value: [{s: 1, e: 6, t: 0}]});
    question.region('text').focus();
    question.pointer.drag(7, 3);
    assert.deepEqual(question.answer(), [{s: 1, e: 2, t: 0}, {s: 3, e: 7, t: 0}]);
});

test('A mark at the limit is refused, and nothing is lost', async() => {
    const question = await attempt({tags: [], value: [{s: 0, e: 0, t: 0}, {s: 2, e: 2, t: 0}], more: {maxhighlights: 2}});
    question.pointer.drag(5, 5);
    assert.equal(question.says(), texts.limitreached);
    assert.equal(question.answer().length, 2);
    assert.equal(question.heard.length, 0);
});

test('A correction closed with Enter comes back with "Redo"', async() => {
    const question = await attempt(fixes);
    question.pointer.drag(1, 1);
    question.pick('Grammar');
    const field = question.popover().querySelector('input');
    assert.ok(document.activeElement === field);
    type(field, 'goes');
    assert.equal(key(field, 'Enter'), false);
    assert.equal(question.popover(), null);
    assert.deepEqual(question.answer(), [{s: 1, e: 1, t: 1, f: 'goes'}]);
    question.press('undo');
    assert.deepEqual(question.answer(), [{s: 1, e: 1, t: 1}]);
    question.press('undo');
    assert.deepEqual(question.answer(), []);
    question.press('redo');
    question.press('redo');
    assert.deepEqual(question.answer(), [{s: 1, e: 1, t: 1, f: 'goes'}]);
});

test('A correction that is still open is part of the steps', async() => {
    const question = await attempt(fixes);
    question.pointer.drag(1, 1);
    question.pick('Grammar');
    type(question.popover().querySelector('input'), 'goes');
    key(question.region('text'), 'z', {ctrlKey: true});
    assert.deepEqual(question.answer(), [{s: 1, e: 1, t: 1}]);
    key(question.region('text'), 'y', {ctrlKey: true});
    assert.equal(question.answer()[0].f, 'goes');
});

test('A correction is a step of its own, also as the first change of a saved answer', async() => {
    const question = await attempt({...fixes, value: [{s: 1, e: 1, t: 1, f: 'go'}]});
    question.pointer.drag(1, 1);
    type(question.popover().querySelector('input'), 'goes');
    key(question.region('text'), 'z', {ctrlKey: true});
    assert.equal(question.answer()[0].f, 'go');
    question.pointer.drag(1, 1);
    const field = question.popover().querySelector('input');
    type(field, 'went');
    key(field, 'Enter');
    question.pointer.drag(5, 5);
    question.pick('Grammar');
    question.press('undo');
    assert.deepEqual(question.answer(), [{s: 1, e: 1, t: 1, f: 'went'}]);
});

test('The list below the text does everything too, and keeps the focus', async() => {
    const question = await attempt({...fixes, value: [{s: 1, e: 1, t: 0}, {s: 6, e: 6, t: 1, f: 'likes'}]});
    const [first, second] = question.rows();
    assert.equal(second.querySelector('input').value, 'likes');
    choose(first.querySelector('select'), '2');
    assert.equal(question.answer()[0].t, 2);
    assert.ok(document.activeElement === question.rows()[0].querySelector('select'));
    const field = question.rows()[0].querySelector('input');
    type(field, '<img src=x onerror=alert(1)>');
    assert.equal(key(field, 'Enter'), false);
    assert.equal(question.root.querySelector('img'), null);
    assert.equal(question.answer()[0].f, '<img src=x onerror=alert(1)>');
    question.rows()[0].querySelector('[data-remove]').focus();
    question.rows()[0].querySelector('[data-remove]').click();
    assert.deepEqual(question.answer(), [{s: 6, e: 6, t: 1, f: 'likes'}]);
});

test('A saved answer that was only looked at is not sent again', async() => {
    const value = [{s: 1, e: 1, t: 1}];
    const question = await attempt({value});
    question.pointer.drag(1, 1);
    key(question.popover().querySelector('button'), 'Escape');
    assert.deepEqual(question.answer(), value);
    assert.equal(question.heard.length, 0);
    assert.equal(question.root.querySelector('[data-action="undo"]').disabled, true);
});

test('Prepared places change through the tags and back to none', async() => {
    const question = await attempt({more: {mode: 'presegmented', presegmented: true, chunks: JSON.stringify([[1, 1], [5, 7]])}});
    const tags = [];
    for (let click = 0; click < 3; click++) {
        question.pointer.drag(6, 6);
        tags.push(question.answer().map((item) => [item.s, item.e, item.t]));
    }
    assert.deepEqual(tags, [[[5, 7, 1]], [[5, 7, 2]], []]);
    question.pointer.drag(3, 3);
    assert.deepEqual(question.answer(), []);
});

test('The brush paints with the tag in use, and the filter fades the others', async() => {
    const brush = await attempt({more: {mode: 'brush'}});
    brush.pointer.drag(0, 1);
    brush.root.querySelector('[data-tag="2"]').click();
    brush.pointer.drag(3, 3);
    assert.deepEqual(brush.answer(), [{s: 0, e: 1, t: 1}, {s: 3, e: 3, t: 2}]);
    const filter = await attempt({value: brush.answer()});
    filter.root.querySelector('[data-tag="2"]').click();
    assert.equal(filter.region('text').querySelectorAll('[data-i].qtann-dim').length, 2);
    filter.root.querySelector('[data-tag="2"]').click();
    assert.equal(filter.region('text').querySelectorAll('.qtann-dim').length, 0);
});

test('"Reset" can be taken back, and a click beside an open window closes it', async() => {
    const question = await attempt({value: [{s: 1, e: 1, t: 1}]});
    question.press('reset');
    assert.equal(question.region('input').value, '');
    question.press('undo');
    assert.equal(question.answer().length, 1);
    question.pointer.drag(4, 5);
    assert.ok(question.popover());
    send(document.getElementById('elsewhere'), 'pointerdown');
    assert.equal(question.popover(), null);
    assert.equal(question.answer().length, 1);
});

test('A second start of the same question changes nothing', async() => {
    const question = await attempt({tags: []});
    await question.module.init('q1');
    await question.module.init('missing');
    question.pointer.drag(1, 1);
    assert.equal(question.heard.length, 1);
});
