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
 * An annotate question on the page of a quiz and in the editing form, for the tests.
 *
 * @module     qtype_annotate/tests
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {load, page, send, settle, stub, template, texts} from './kit/moodle.mjs';

const escaped = (text) => text.replace(/[&<>"]/g, (sign) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;'}[sign]));

/** The text as the server prints it, with one unit per word. Words are parted by single spaces. */
const words = (text) => {
    let number = 0;
    return text.split('\n').map((line) => {
        const units = line.split(' ').map((word) => `<span class="qtann-u" data-i="${number++}">${escaped(word)}</span>`);
        const gap = (index) => `<span class="qtann-g" data-g="${number - units.length + index}"> </span>`;
        return `<div class="qtann-line"><span class="qtann-code">${units.map((unit, index) => unit + (index + 1 < units.length
            ? gap(index) : '')).join('')}</span></div>`;
    }).join('');
};

const TAGS = [
    {number: 1, label: 'Grammar', color: '#0072b2', pattern: 'solid', hotkey: 1},
    {number: 2, label: 'p<0.05 & <b>co</b>', color: '#d55e00', pattern: 'dashed', hotkey: 2},
];

/** The modules ask for all texts once, without values, and put the values in themselves. */
const plainTexts = () => stub('core/str', {getStrings: async(list) => list.map(({key}) => {
    if (!(key in texts)) {
        throw new Error(`The language file has no text "${key}"`);
    }
    return texts[key];
})});

/** Lets the pointer find units: clientX is the number of a unit, anything else is beside the text. */
const pointing = (text) => {
    document.elementFromPoint = (x) => text().querySelector(`[data-i="${x}"]`);
    return {
        down: (unit, more = {}) => send(text().querySelector(`[data-i="${unit}"]`), 'pointerdown', {clientX: unit, ...more}),
        over: (unit) => send(text(), 'pointermove', {clientX: unit}),
        up: (unit, target = text()) => send(target, 'pointerup', {clientX: unit}),
        drag(from, to) {
            this.down(from);
            this.over(to);
            this.up(to);
        },
        tap(unit) {
            this.down(unit, {pointerType: 'touch'});
            send(text().querySelector(`[data-i="${unit}"]`), 'click', {clientX: unit, pointerType: 'touch'});
        },
    };
};

/**
 * Opens an attempt with one question.
 *
 * @param {Object} [options]
 * @param {String} [options.text]
 * @param {Object[]} [options.value] Highlights saved before
 * @param {Object} [options.more] Other values for the template
 * @returns {Promise<Object>}
 */
export const attempt = async({text = 'She go to school\nand he like it a lot', value = null, tags = TAGS, more = {}} = {}) => {
    page(`<form id="responseform">${template('workspace', {
        id: 'q1', readonly: false, inputname: 'q7:1_answer', value: value ? JSON.stringify(value) : '', text: words(text), mode: 'freeform',
        usetags: tags.length > 0, usefixes: false, presegmented: false, tags, tagsjson: JSON.stringify(tags), chunks: '', maxhighlights: 200,
        maxfix: 1000, help: '', targetcount: 0, entries: [], hasentries: false, ...more,
    })}</form><button id="elsewhere"></button>`);
    plainTexts();
    const module = await load('student_highlighter');
    await module.init('q1');
    await settle();
    const root = document.getElementById('q1');
    const region = (name) => root.querySelector(`[data-region="${name}"]`);
    const heard = [];
    region('input').addEventListener('change', () => heard.push(region('input').value));
    return {
        root, region, heard, module,
        pointer: pointing(() => region('text')),
        answer: () => JSON.parse(region('input').value || '[]'),
        rows: () => [...region('list').querySelectorAll('li')],
        press: (action) => root.querySelector(`[data-action="${action}"]`).click(),
        popover: () => (region('popover').hidden ? null : region('popover')),
        pick: (label) => [...region('popover').querySelectorAll('button')].find((one) => one.textContent.includes(label)).click(),
        says: () => region('live').textContent,
        marked: () => [...region('text').querySelectorAll('[data-i].qtann-on')].map((unit) => unit.textContent),
    };
};

/**
 * Opens the editing form with a text.
 *
 * @param {String} source
 * @param {Object} [data] Tags and flaws saved before
 * @returns {Promise<Object>}
 */
export const author = async(source, data = null) => {
    const builtin = [{name: 'Code', tags: [{label: 'Syntax', color: '#0072b2', pattern: 'solid'}]}, {name: 'Language', tags: [
        {label: 'Grammar', color: '#0072b2', pattern: 'solid'}, {label: 'Spelling', color: '#d55e00', pattern: 'dashed'}]}, {name: 'Legal', tags: []}];
    const menu = (name, values) => `<select name="${name}">${values.map((value) => `<option value="${value}">${value}</option>`).join('')}</select>`;
    page(`<form id="mform"><textarea name="sourcecontent"></textarea>${menu('syntaxlang', ['plain', 'sql'])}
        ${menu('granularitymode', ['token', 'line', 'char'])}${menu('interactionmode', ['freeform', 'notags', 'brush', 'findfix'])}
        ${menu('gradingmethod', ['iou', 'f1', 'hybrid'])}<input type="hidden" name="annotationdata"><input type="hidden" name="tagsetid" value="0">
        ${template('author', {id: 'panel', contextid: 5, canmanage: true, builtin: JSON.stringify(builtin), saved: '[]',
        colors: '["#0072b2","#d55e00"]', patterns: '["solid","dashed","dotted","double","wavy"]', maxtags: 20, maxbytes: 1024})}
        <button type="submit">${texts.save}</button></form>`);
    const form = document.getElementById('mform');
    form.elements.sourcecontent.value = source;
    form.elements.annotationdata.value = data ? JSON.stringify(data) : '';
    plainTexts();
    const module = await load('author_selector');
    await module.init('panel');
    await settle();
    const root = document.getElementById('panel');
    const region = (name) => root.querySelector(`[data-region="${name}"]`);
    return {
        root, form, region,
        source: form.elements.sourcecontent,
        pointer: pointing(() => region('text')),
        data: () => JSON.parse(form.elements.annotationdata.value),
        press: (action) => root.querySelector(`[data-action="${action}"]`).click(),
        write(value, caret = value.length) {
            this.source.value = value;
            this.source.setSelectionRange(caret, caret);
            send(this.source, 'input');
        },
        cards: () => [...region('spans').querySelectorAll('li')],
    };
};
