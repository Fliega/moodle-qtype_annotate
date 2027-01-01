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
 * The editing form: marks follow the text, tags, presets, markup and files, also when the server is away.
 *
 * @module     qtype_annotate/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import assert from 'node:assert/strict';
import {mock, test} from 'node:test';
import {choose, key, refusal, seen, send, server, settle, texts, type} from './kit/moodle.mjs';
import {author} from './annotate.mjs';

const TAGS = [{label: 'Logic', color: '#0072b2', pattern: 'solid'}];
const flaw = (from, to, more = {}) => ({from, to, type: 'target', tag: 'Logic', weight: 1, group: 0, fix: '', fixregex: false, feedback: '', ...more});
const places = (form) => form.data().spans.map((span) => [...form.source.value].slice(span.from, span.to).join(''));

/** Chooses a file for the import. */
const upload = async(form, content, size = content.length) => {
    globalThis.FileReader = class {
        readAsDataURL(file) {
            this.result = `data:text/csv;base64,${btoa(file.content)}`;
            queueMicrotask(() => this.onload());
        }
    };
    form.region('file').files = [{content, size}];
    send(form.region('file'), 'change');
    await settle();
};

test('A flaw is marked in the text, described in its card and stored in the form', async() => {
    const form = await author('if (p<0.05) { \u{1F600} stop }', {tags: TAGS, spans: []});
    assert.equal(form.region('next').textContent, texts.next_marks);
    form.pointer.drag(6, 6);
    assert.deepEqual(places(form), ['05']);
    const card = form.cards()[0];
    assert.ok(card.contains(document.activeElement));
    type(card.querySelector('[data-field="feedback"]'), 'p<0.05 & "so"');
    type(card.querySelector('[data-field="weight"]'), '2.5');
    assert.deepEqual([form.data().spans[0].feedback, form.data().spans[0].weight], ['p<0.05 & "so"', 2.5]);
    assert.equal(key(card.querySelector('[data-field="weight"]'), 'Enter'), false);
    choose(card.querySelector('[data-field="type"]'), 'distractor');
    assert.equal(form.cards()[0].querySelector('[data-field="weight"]'), null);
    form.cards()[0].querySelector('.btn-outline-danger').click();
    assert.deepEqual(form.data().spans, []);
});

test('Marks move with the text, and the form knows at once', async() => {
    const form = await author('one two three', {tags: TAGS, spans: [flaw(4, 7), flaw(8, 13)]});
    form.write('zero \u{1F600} one two three');
    assert.deepEqual(places(form), ['two', 'three']);
    // Deleted with the caret behind "one ". The next word begins with the same letter.
    form.write('zero \u{1F600} one three', 12);
    assert.deepEqual(places(form), ['three']);
    await new Promise((resolve) => setTimeout(resolve, 230));
    assert.equal(form.cards().length, 1);
    assert.deepEqual(seen.pending, []);
});

test('Byte order marks in a pasted text do not shift the flaws', async() => {
    const form = await author('one two', {tags: TAGS, spans: [flaw(4, 7)]});
    form.source.value = '\uFEFFone \uFEFFtwo';
    form.source.setSelectionRange(6, 6);
    send(form.source, 'input');
    assert.equal(form.source.value, 'one two');
    assert.equal(form.source.selectionStart, 4);
    assert.deepEqual(places(form), ['two']);
});

test('Tags are renamed in every flaw, and a removed tag becomes "any"', async() => {
    const form = await author('one two', {tags: [...TAGS, {label: 'Style', color: '#d55e00', pattern: 'wavy'}], spans: [flaw(0, 3)]});
    const label = (index) => form.region('tags').querySelectorAll('input[type="text"]')[index];
    type(label(0), 'p<0.05');
    assert.equal(key(label(0), 'Enter'), false);
    assert.deepEqual([form.data().tags[0].label, form.data().spans[0].tag], ['p<0.05', 'p<0.05']);
    type(label(1), 'p<0.05');
    send(label(1), 'change');
    assert.equal(form.data().tags[1].label, 'Style');
    form.region('tags').querySelector('button').click();
    assert.equal(form.data().spans[0].tag, '');
});

test('Markup is read by the server', async() => {
    const form = await author('a [[b::New::2]] c');
    assert.equal(form.region('next').textContent, texts.next_markup);
    server.answers({'parse_markup': {source: 'a b c', spans: JSON.stringify([{from: 2, to: 3, type: 'target', tag: 'New', weight: 2, feedback: ''}])}});
    form.press('parse');
    form.press('parse');
    await settle();
    assert.equal(server.named('parse_markup').length, 1);
    assert.deepEqual(places(form), ['b']);
    assert.ok(form.data().tags.some((tag) => tag.label === 'New'));
});

test('What is typed while the server reads the markup stays', async() => {
    const form = await author('a [[b::Logic]] c', {tags: TAGS, spans: []});
    let typed = false;
    server.answers({'parse_markup': ({source}) => {
        if (!typed) {
            typed = true;
            form.write(`${source} and more`);
        }
        return {source: source.replace('[[b::Logic]]', 'b'), spans: JSON.stringify([flaw(2, 3)])};
    }});
    form.press('parse');
    await settle();
    assert.equal(form.source.value, 'a b c and more');
    assert.deepEqual(places(form), ['b']);
});

test('A preset is saved once, also with Enter and a double click', async() => {
    const form = await author('one', {tags: TAGS, spans: []});
    let sent = 0;
    form.form.addEventListener('submit', () => sent++);
    server.answers({'save_tagset': ({name, tags}) => [{id: 7, name, tags, canmanage: true}]});
    form.press('savepreset');
    const field = form.region('presetname');
    form.press('confirmpreset');
    await settle();
    type(field, 'Mine');
    assert.equal(key(field, 'Enter'), false);
    form.press('confirmpreset');
    await settle();
    assert.equal(server.named('save_tagset').length, 1);
    assert.equal(sent, 0);
    assert.equal(form.region('presets').value, 's0');
    assert.equal(form.region('savepreset').hidden, true);
});

test('A double click on "Delete" deletes one preset', async() => {
    const form = await author('one', {tags: TAGS, spans: []});
    server.answers({'save_tagset': [{id: 7, name: 'Mine', tags: TAGS, canmanage: true}], 'delete_tagset': []});
    type(form.region('presetname'), 'Mine');
    form.press('confirmpreset');
    await settle();
    form.press('deletepreset');
    form.press('deletepreset');
    await settle();
    assert.deepEqual(server.named('delete_tagset').map((one) => one.args.id), [7]);
    assert.deepEqual(seen.exceptions, []);
    assert.equal(form.root.querySelector('[data-action="deletepreset"]').hidden, true);
});

for (const state of ['refused', 'down', 'garbage']) {
    test(`Server ${state}: a clear message, and the work goes on`, async() => {
        const form = await author('a [[b::Logic]] c');
        server.state = state;
        form.press('parse');
        await settle();
        assert.deepEqual(seen.exceptions.map((error) => error.message), [texts.error_noreply]);
        assert.equal(form.source.value, 'a [[b::Logic]] c');
        await upload(form, 'text\nb');
        assert.equal(form.region('import').textContent, texts.error_noreply);
        server.state = 'ok';
        server.answers({'parse_markup': {source: 'a b c', spans: '[]'}});
        form.press('parse');
        await settle();
        assert.equal(form.source.value, 'a b c');
        assert.deepEqual(seen.pending, []);
    });
}

test('A server that never answers is given up after a minute', async() => {
    const form = await author('a [[b::Logic]] c');
    server.state = 'hanging';
    mock.timers.enable({apis: ['setTimeout']});
    try {
        form.press('parse');
        form.press('parse');
        mock.timers.tick(59000);
        assert.deepEqual(seen.exceptions, []);
        mock.timers.tick(1000);
    } finally {
        mock.timers.reset();
    }
    await settle();
    assert.deepEqual(seen.exceptions.map((error) => error.message), [texts.error_noreply]);
    assert.equal(server.requests.length, 1);
});

test('An ended session and a refusal say what the server says, and the form stays open', async() => {
    const form = await author('a [[b::Logic]] c');
    server.state = 'loggedout';
    form.press('parse');
    await settle();
    assert.match(seen.exceptions[0].message, /logged out/);
    assert.deepEqual([...seen.went, ...seen.signin], []);
    server.state = 'ok';
    server.answers({'parse_markup': () => {
        throw refusal('nopermissions', 'Sorry, no.');
    }});
    form.press('parse');
    await settle();
    assert.equal(seen.exceptions[1].message, 'Sorry, no.');
});

test('A file is checked first, and only "Add" changes the question', async() => {
    const form = await author('one two', {tags: TAGS, spans: []});
    const row = {number: 1, text: '<b>two</b>', line: 1, notes: ['p<0.05']};
    server.answers({'check_import': {rows: [{...row, status: 'matched'}, {...row, number: 2, line: 0, status: 'notfound'}],
        spans: JSON.stringify([flaw(4, 7, {tag: 'Fresh'})])}});
    await upload(form, 'text\ntwo');
    const area = form.region('import');
    assert.equal(area.querySelector('b'), null);
    assert.deepEqual([...area.querySelectorAll('tbody tr')].map((line) => line.dataset.status), ['notfound', 'matched']);
    assert.deepEqual(form.data().spans, []);
    area.querySelector('.btn-primary').click();
    assert.deepEqual(places(form), ['two']);
    assert.ok(form.data().tags.some((tag) => tag.label === 'Fresh'));
    assert.equal(area.hidden, true);
    // A preview fits only the text it was made for.
    await upload(form, 'text\ntwo');
    form.write('one two three');
    assert.equal(area.hidden, true);
});

test('A file above the limit is not sent', async() => {
    const form = await author('one two');
    await upload(form, 'x', 1025);
    assert.equal(form.region('import').textContent, texts.error_importsize.replace('{$a}', '1 KB'));
    assert.equal(server.requests.length, 0);
});

test('An export needs flaws and starts once', async() => {
    const form = await author('one two', {tags: TAGS, spans: []});
    form.press('exportcsv');
    assert.equal(form.region('import').textContent, texts.nospans);
    await settle();
    form.pointer.drag(0, 0);
    server.answers({'export_flaws': {content: 'text'}});
    form.press('exportcsv');
    form.press('exportcsv');
    await settle();
    assert.equal(server.named('export_flaws').length, 1);
});
