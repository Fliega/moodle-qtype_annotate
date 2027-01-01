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
 * Marking panel of the editing form: tags, flaws and decoys.
 *
 * @module     qtype_annotate/author_selector
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {exception as showException} from 'core/notification';
import {getStrings} from 'core/str';
import Pending from 'core/pending';
import Surface from 'qtype_annotate/surface';
import {request} from 'qtype_annotate/request';
import {QUOTE, button, el, resizers, select, shorten} from 'qtype_annotate/dom';

/** Language strings used by the script. */
const STRINGS = [
    'alternatives', 'anchored', 'anytag', 'builtinpresets', 'endearlier', 'endlater', 'error_importsize', 'error_noreply',
    'expectedfix',
    'feedback', 'fixregex', 'import_add', 'import_added', 'import_ambiguous', 'import_cancel', 'import_caption',
    'import_exists', 'import_invalid', 'import_matched', 'import_notfound', 'import_result', 'import_row', 'import_summary',
    'import_text', 'newtag', 'next_marks', 'next_markup', 'next_ready', 'next_source', 'nospans', 'pattern',
    'pattern_dashed', 'pattern_dotted', 'pattern_double', 'pattern_solid', 'pattern_wavy', 'removespan', 'removetag',
    'report_line', 'savedpresets', 'spanadded', 'spanremoved', 'spantype', 'startearlier', 'startlater', 'tag', 'tagcolor',
    'taglabel', 'type_distractor', 'type_target', 'weight',
];

/** White space as defined by the PHP class document. */
const SPACE = ' \\t\\n\\r\\f\\u000B\\u00A0\\u1680\\u2000-\\u200A\\u2028\\u2029\\u202F\\u205F\\u3000';

/** Pieces of a text in token mode: white space, words and single characters. */
const TOKENS = new RegExp(`[${SPACE}]+|[\\p{L}\\p{N}\\p{M}_]+|[^]`, 'gu');

/** Text made of white space only. */
const BLANK = new RegExp(`^[${SPACE}]*$`, 'u');

/** Something that looks like quick-tag markup. */
const MARKUP = /\[\[[^]+?::[^]+?\]\]/;

/** Order in which the results of an import are listed: what needs attention comes first. */
const RESULTS = ['ambiguous', 'notfound', 'invalid', 'exists', 'matched'];

/** Form values set by the one-click recipes; tags is the number of a built-in preset. */
const RECIPES = {
    code: {interactionmode: 'freeform', granularitymode: 'token', gradingmethod: 'iou', tags: 0},
    reading: {interactionmode: 'notags', granularitymode: 'token', gradingmethod: 'iou', syntaxlang: 'plain', tags: null},
    grammar: {interactionmode: 'brush', granularitymode: 'token', gradingmethod: 'f1', syntaxlang: 'plain', tags: 1},
    contract: {interactionmode: 'findfix', granularitymode: 'token', gradingmethod: 'hybrid', syntaxlang: 'plain', tags: 2},
};

/**
 * Splits a text into units like the PHP class document does.
 *
 * @param {String} text Text.
 * @param {String} granularity Granularity mode.
 * @returns {Object[]} Pieces with text, start and unit (false for the space between units).
 */
const split = (text, granularity) => {
    if (granularity === 'line') {
        let start = 0;
        return text.split('\n').flatMap((line, index) => {
            const pieces = index ? [{text: '\n', start: start++, unit: false}] : [];
            pieces.push({text: line, start, unit: true});
            start += Array.from(line).length;
            return pieces;
        });
    }
    const parts = granularity === 'char' ? Array.from(text) : text.match(TOKENS) || [];
    let start = 0;
    return parts.map(part => {
        const piece = {text: part, start, unit: granularity === 'char' || !BLANK.test(part)};
        start += Array.from(part).length;
        return piece;
    });
};

/**
 * Reads a file as base64, so that the server can check its encoding.
 *
 * @param {File} file File.
 * @returns {Promise<String>}
 */
const readFile = file => new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result.split(',')[1] || '');
    reader.onerror = () => reject(reader.error);
    reader.readAsDataURL(file);
});

class Author {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Marking panel.
     * @param {Object} strings Language strings.
     */
    constructor(root, strings) {
        this.root = root;
        this.strings = strings;
        this.form = root.closest('form');
        this.source = this.form.elements.sourcecontent;
        this.data = this.form.elements.annotationdata;
        this.builtin = JSON.parse(root.dataset.builtin);
        this.stored = JSON.parse(root.dataset.saved);
        this.colors = JSON.parse(root.dataset.colors);
        this.patterns = JSON.parse(root.dataset.patterns);
        const data = JSON.parse(this.data.value || '{}');
        this.tags = data.tags || this.builtin[0].tags.map(tag => ({...tag}));
        this.spans = data.spans || [];
        this.dropMarks();
        this.text = this.source.value;
        this.active = null;
        this.running = new Set();
        this.surface = new Surface(this.region('text'), {
            select: (start, end) => this.mark(start, end),
            isMarked: index => this.spanAt(index) !== null,
            open: index => this.focusSpan(this.spanAt(index)),
            key: event => this.key(event),
            moved: (start, end) => this.announce(shorten(this.surface.text(start, end, QUOTE))),
            anchored: () => this.announce(strings.anchored),
        });
        this.listen();
        this.renderText();
        this.renderTags();
        this.renderPresets();
        this.renderSpans();
    }

    /**
     * Finds a named part of the panel.
     *
     * @param {String} name Name.
     * @returns {HTMLElement}
     */
    region(name) {
        return this.root.querySelector(`[data-region="${name}"]`);
    }

    /**
     * Tells screen readers what happened.
     *
     * @param {String} text Message.
     */
    announce(text) {
        this.region('live').textContent = text;
    }

    /**
     * Current value of a select element of the form.
     *
     * @param {String} name Field name.
     * @returns {String}
     */
    setting(name) {
        return this.form.elements[name] ? this.form.elements[name].value : '';
    }

    /**
     * Connects the form fields and buttons.
     */
    listen() {
        let timer = null;
        let pending = null;
        this.source.addEventListener('input', () => {
            this.dropMarks();
            this.follow();
            // At once, because the form may be sent before the list below is drawn again.
            this.store();
            this.closeImport();
            pending = pending || new Pending('qtype_annotate/author_selector:text');
            clearTimeout(timer);
            timer = setTimeout(() => {
                this.renderText();
                this.renderSpans();
                pending.resolve();
                pending = null;
            }, 200);
        });
        this.form.elements.granularitymode.addEventListener('change', () => {
            this.closeImport();
            this.renderText();
            this.renderSpans();
        });
        this.form.elements.interactionmode.addEventListener('change', () => this.renderSpans());
        this.root.addEventListener('click', event => {
            const target = event.target.closest('[data-action], [data-recipe]');
            if (target && target.dataset.recipe) {
                this.useRecipe(RECIPES[target.dataset.recipe]);
            } else if (target) {
                this.run(target.dataset.action);
            }
        });
        this.root.addEventListener('keydown', event => {
            // Enter in the name of a preset saves the preset, not the whole question.
            if (event.key === 'Enter' && event.target === this.region('presetname')) {
                event.preventDefault();
                this.run('confirmpreset');
            }
        });
        this.region('presets').addEventListener('change', () => this.toggleDelete());
        this.region('file').addEventListener('change', event => this.openImport(event.target));
    }

    /**
     * Runs the action of a button. A second click waits until the first one is done.
     *
     * @param {String} name Name of the action.
     * @returns {Promise<void>}
     */
    async run(name) {
        if (this.running.has(name) || !this[`${name}Action`]) {
            return;
        }
        this.running.add(name);
        try {
            await this[`${name}Action`]();
        } finally {
            this.running.delete(name);
        }
    }

    /**
     * Drops byte order marks that came along with pasted text. The server drops them too, and every mark behind one would
     * be off by a character.
     */
    dropMarks() {
        const {value, selectionStart} = this.source;
        if (value.includes('\uFEFF')) {
            const caret = value.slice(0, selectionStart).replaceAll('\uFEFF', '').length;
            this.source.value = value.replaceAll('\uFEFF', '');
            this.source.setSelectionRange(caret, caret);
        }
    }

    /**
     * Moves the spans along while the source text is edited.
     */
    follow() {
        const before = Array.from(this.text);
        const after = Array.from(this.source.value);
        // What stands behind the caret was there before. Without this, a removed word takes a letter of the next one along
        // when both begin with the same letter.
        const behind = Array.from(this.source.value.slice(this.source.selectionEnd)).length;
        let head = 0;
        let tail = 0;
        const follows = () => tail < before.length - head && tail < after.length - head
            && before[before.length - 1 - tail] === after[after.length - 1 - tail];
        while (tail < behind && follows()) {
            tail++;
        }
        while (head < before.length - tail && head < after.length - tail && before[head] === after[head]) {
            head++;
        }
        while (follows()) {
            tail++;
        }
        const end = before.length - tail;
        const shift = after.length - before.length;
        this.spans = this.spans.map(span => ({
            ...span,
            from: span.from >= end ? span.from + shift : Math.min(span.from, head),
            to: span.to >= end ? span.to + shift : Math.min(span.to, head),
        })).filter(span => span.to > span.from);
        this.text = this.source.value;
    }

    /**
     * Writes tags and spans to the hidden form field.
     */
    store() {
        const value = JSON.stringify({tags: this.tags, spans: this.spans});
        if (this.data.value !== value) {
            this.data.value = value;
            this.closeImport();
            this.data.dispatchEvent(new Event('change', {bubbles: true}));
        }
        this.renderNext();
    }

    /**
     * Rebuilds the text.
     */
    renderText() {
        const lines = [[]];
        this.units = [];
        split(this.text, this.setting('granularitymode')).forEach(piece => {
            if (piece.unit) {
                const content = piece.text === '\n' ? '' : piece.text;
                lines[lines.length - 1].push(el('span', {'class': 'qtann-u', 'data-i': this.units.length, text: content}));
                this.units.push({from: piece.start, to: piece.start + Array.from(piece.text).length});
                if (piece.text === '\n') {
                    lines.push([]);
                }
                return;
            }
            piece.text.split('\n').forEach((part, index) => {
                if (index) {
                    lines.push([]);
                }
                if (part) {
                    lines[lines.length - 1].push(el('span',
                        {'class': 'qtann-g', 'data-g': this.units.length - 1, text: part}));
                }
            });
        });
        this.region('text').replaceChildren(...lines.map((line, index) => el('div', {'class': 'qtann-line'}, [
            el('span', {'class': 'qtann-gutter', 'aria-hidden': 'true', 'data-n': index + 1}),
            el('span', {'class': 'qtann-code'}, line),
        ])));
        this.surface.refresh();
    }

    /**
     * Units covered by a span.
     *
     * @param {Object} span Span.
     * @returns {Number[]|null} First and last unit.
     */
    range(span) {
        const start = this.units.findIndex(unit => unit.to > span.from && unit.from < span.to);
        if (start < 0) {
            return null;
        }
        let end = start;
        while (end + 1 < this.units.length && this.units[end + 1].from < span.to) {
            end++;
        }
        return [start, end];
    }

    /**
     * Span at a unit.
     *
     * @param {Number} index Unit.
     * @returns {Number|null} Index in the list.
     */
    spanAt(index) {
        const found = this.spans.findIndex(span => {
            const range = this.range(span);
            return range && range[0] <= index && index <= range[1];
        });
        return found < 0 ? null : found;
    }

    /**
     * Marks a selection as a flaw.
     *
     * @param {Number} start First unit.
     * @param {Number} end Last unit.
     */
    mark(start, end) {
        const from = this.units[start].from;
        const to = this.units[end].to;
        this.surface.clearRange();
        if (to <= from) {
            return;
        }
        const last = this.spans[this.active] || {};
        const tag = last.tag || (this.tags.length ? this.tags[0].label : '');
        const span = {from, to, type: 'target', tag, weight: 1, group: 0, fix: '', fixregex: false, feedback: ''};
        this.spans = [...this.spans, span].sort((a, b) => a.from - b.from);
        this.renderSpans();
        this.announce(this.strings.spanadded);
        this.focusSpan(this.spans.indexOf(span));
    }

    /**
     * Shows a span in the list.
     *
     * @param {Number} index Index in the list.
     */
    focusSpan(index) {
        this.active = index;
        this.paint();
        const card = this.region('spans').querySelector(`[data-row="${index}"]`);
        if (card) {
            card.scrollIntoView({block: 'nearest'});
            card.querySelector('select').focus({preventScroll: true});
        }
    }

    /**
     * Handles keys in the text that do not move the cursor.
     *
     * @param {KeyboardEvent} event Event.
     * @returns {Boolean} Whether the key was used.
     */
    key(event) {
        const index = this.spanAt(this.surface.cursor);
        if (event.key === 'Escape') {
            this.surface.clearRange();
            return true;
        }
        if (index !== null && (event.key === 'Delete' || event.key === 'Backspace')) {
            this.removeSpan(index);
            return true;
        }
        return false;
    }

    /**
     * Removes a span.
     *
     * @param {Number} index Index in the list.
     */
    removeSpan(index) {
        this.spans.splice(index, 1);
        this.active = null;
        this.renderSpans();
        this.announce(this.strings.spanremoved);
        this.region('text').focus({preventScroll: true});
    }

    /**
     * Moves the ends of a span by whole units.
     *
     * @param {Number} index Index in the list.
     * @param {Number} start Change at the start.
     * @param {Number} end Change at the end.
     */
    resize(index, start, end) {
        const range = this.range(this.spans[index]);
        const first = this.units[range[0] + start];
        const last = this.units[range[1] + end];
        if (first && last && last.to > first.from) {
            Object.assign(this.spans[index], {from: first.from, to: last.to});
            this.active = index;
            this.renderSpans(`[data-row="${index}"] [data-resize="${start},${end}"]`);
        }
    }

    /**
     * Shows the spans in the text.
     */
    paint() {
        const marks = this.spans.map((span, index) => {
            const range = this.range(span);
            const tag = this.tags.find(candidate => candidate.label === span.tag);
            const decoy = span.type === 'distractor';
            const classes = ['qtann-on', decoy ? 'qtann-is-decoy' : 'qtann-is-tag', `qtann-p-${tag ? tag.pattern : 'solid'}`];
            if (index === this.active) {
                classes.push('qtann-active');
            }
            return range && {
                start: range[0],
                end: range[1],
                classes,
                color: tag && !decoy ? tag.color : null,
                badge: decoy ? this.strings.type_distractor : span.tag,
            };
        });
        this.surface.paint(marks.filter(Boolean));
    }

    /**
     * Rebuilds the list of spans.
     *
     * @param {String} focus Selector of the control to focus afterwards.
     */
    renderSpans(focus = '') {
        const cards = this.spans.map((span, index) => this.card(span, index));
        const empty = el('p', {'class': 'text-body-secondary', text: this.strings.nospans});
        this.region('spans').replaceChildren(...(cards.length ? [el('ol', {'class': 'qtann-entries'}, cards)] : [empty]));
        this.paint();
        this.store();
        const target = focus ? this.region('spans').querySelector(focus) : null;
        if (target) {
            target.focus({preventScroll: true});
        }
    }

    /**
     * Builds the editor of one span.
     *
     * @param {Object} span Span.
     * @param {Number} index Index in the list.
     * @returns {HTMLElement}
     */
    card(span, index) {
        const strings = this.strings;
        const range = this.range(span);
        const update = (key, value) => {
            span[key] = value;
            this.active = index;
            this.paint();
            this.store();
        };
        const labelled = (label, control) => el('label', {'class': 'qtann-field'}, [el('span', {text: label}), control]);
        const input = (key, attributes) => {
            const field = el(attributes.rows ? 'textarea' : 'input', {
                'class': 'form-control form-control-sm',
                'data-field': key,
                oninput: event => update(key, attributes.type === 'number' ? Number(event.target.value) : event.target.value),
                onkeydown: event => {
                    if (event.key === 'Enter' && !attributes.rows) {
                        event.preventDefault();
                    }
                },
                ...attributes,
            });
            field.value = span[key];
            return field;
        };
        const types = ['target', 'distractor'].map(value => ({value, label: strings[`type_${value}`]}));
        const target = span.type !== 'distractor';
        const main = [labelled(strings.spantype, select(types, span.type, {
            'data-field': 'type',
            onchange: event => {
                update('type', event.target.value);
                this.renderSpans(`[data-row="${index}"] [data-field="type"]`);
            },
        }))];
        if (target) {
            const options = [{value: '', label: strings.anytag}, ...this.tags.map(tag => ({value: tag.label, label: tag.label}))];
            main.push(
                labelled(strings.tag, select(options, span.tag, {
                    'data-field': 'tag',
                    onchange: event => update('tag', event.target.value),
                })),
                labelled(strings.weight, input('weight', {type: 'number', min: 0.1, step: 'any'})),
                labelled(strings.alternatives, input('group', {type: 'number', min: 0, step: 1})),
            );
        }
        const body = [el('div', {'class': 'qtann-fields'}, main)];
        if (target && this.setting('interactionmode') === 'findfix') {
            const regex = el('input', {
                type: 'checkbox',
                'class': 'form-check-input position-static',
                checked: span.fixregex,
                onchange: event => update('fixregex', event.target.checked),
            });
            body.push(el('div', {'class': 'qtann-fields'}, [
                labelled(strings.expectedfix, input('fix', {type: 'text'})),
                el('label', {'class': 'qtann-check'}, [regex, el('span', {text: strings.fixregex})]),
            ]));
        }
        body.push(labelled(strings.feedback, input('feedback', {rows: 2})));
        return el('li', {'class': 'qtann-entry', 'data-row': index}, [
            el('div', {'class': 'qtann-row'}, [
                el('code', {'class': 'qtann-quote', text: range ? shorten(this.surface.text(...range, QUOTE)) : ''}),
                resizers(strings, (start, end) => this.resize(index, start, end)),
                button(strings.removespan, () => this.removeSpan(index), {'class': 'btn btn-sm btn-outline-danger'}),
            ]),
            ...body,
        ]);
    }

    /**
     * Rebuilds the tag editor.
     */
    renderTags() {
        const patterns = this.patterns.map(value => ({value, label: this.strings[`pattern_${value}`]}));
        this.region('tags').replaceChildren(...this.tags.map((tag, index) => {
            const swatch = el('span', {'class': `qtann-swatch qtann-p-${tag.pattern}`, color: tag.color, 'aria-hidden': 'true'});
            const label = el('input', {
                type: 'text',
                'class': 'form-control form-control-sm',
                maxlength: 100,
                'aria-label': this.strings.taglabel,
                onchange: event => this.rename(index, event.target.value.trim()),
                onkeydown: event => {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        event.target.dispatchEvent(new Event('change'));
                    }
                },
            });
            label.value = tag.label;
            const color = el('input', {
                type: 'color',
                'class': 'form-control form-control-sm form-control-color qtann-color',
                'aria-label': this.strings.tagcolor,
                value: tag.color,
                oninput: event => this.restyle(index, swatch, {color: event.target.value}),
            });
            const pattern = select(patterns, tag.pattern, {
                'aria-label': this.strings.pattern,
                onchange: event => this.restyle(index, swatch, {pattern: event.target.value}),
            });
            const remove = button(this.strings.removetag, () => this.removeTag(index));
            return el('div', {'class': 'qtann-row qtann-tagrow'}, [swatch, label, color, pattern, remove]);
        }));
    }

    /**
     * Changes the look of a tag.
     *
     * @param {Number} index Index of the tag.
     * @param {HTMLElement} swatch Sample next to the label.
     * @param {Object} style New color or pattern.
     */
    restyle(index, swatch, style) {
        Object.assign(this.tags[index], style);
        swatch.className = `qtann-swatch qtann-p-${this.tags[index].pattern}`;
        swatch.style.setProperty('--qtann-tag', this.tags[index].color);
        this.paint();
        this.store();
    }

    /**
     * Renames a tag and everything marked with it. Empty and repeated names are refused.
     *
     * @param {Number} index Index of the tag.
     * @param {String} label New name.
     */
    rename(index, label) {
        const old = this.tags[index].label;
        if (label && !this.tags.some((tag, i) => i !== index && tag.label === label)) {
            this.tags[index].label = label;
            this.spans.filter(span => span.tag === old).forEach(span => {
                span.tag = label;
            });
        }
        this.renderTags();
        this.renderSpans();
    }

    /**
     * Removes a tag. Flaws marked with it accept any tag afterwards.
     *
     * @param {Number} index Index of the tag.
     */
    removeTag(index) {
        const [removed] = this.tags.splice(index, 1);
        this.spans.filter(span => span.tag === removed.label).forEach(span => {
            span.tag = '';
        });
        this.renderTags();
        this.renderSpans();
    }

    /**
     * Style of the next tag.
     *
     * @param {Number} index Position of the tag.
     * @returns {Object}
     */
    style(index) {
        return {color: this.colors[index % this.colors.length], pattern: this.patterns[index % this.patterns.length]};
    }

    /**
     * Adds an empty tag.
     */
    addtagAction() {
        if (this.tags.length >= Number(this.root.dataset.maxtags)) {
            return;
        }
        const labels = this.tags.map(tag => tag.label);
        let number = labels.length + 1;
        while (labels.includes(`${this.strings.newtag} ${number}`)) {
            number++;
        }
        this.tags.push({label: `${this.strings.newtag} ${number}`, ...this.style(labels.length)});
        this.renderTags();
        this.renderSpans();
        const field = this.region('tags').lastElementChild.querySelector('input');
        field.focus();
        field.select();
    }

    /**
     * Fills the preset menu.
     */
    renderPresets() {
        const group = (label, presets, prefix) => el('optgroup', {label},
            presets.map((preset, index) => el('option', {value: `${prefix}${index}`, text: preset.name})));
        const menu = this.region('presets');
        menu.replaceChildren(group(this.strings.builtinpresets, this.builtin, 'b'));
        if (this.stored.length) {
            menu.append(group(this.strings.savedpresets, this.stored, 's'));
        }
        this.toggleDelete();
    }

    /**
     * Preset chosen in the menu.
     *
     * @returns {Object} Preset; saved ones have an id.
     */
    preset() {
        const value = this.region('presets').value;
        return (value[0] === 's' ? this.stored : this.builtin)[Number(value.slice(1))];
    }

    /**
     * Shows the delete button for presets the user may delete.
     */
    toggleDelete() {
        const control = this.root.querySelector('[data-action="deletepreset"]');
        if (control) {
            control.hidden = !this.preset().canmanage;
        }
    }

    /**
     * Replaces the tags, keeping those that are in use.
     *
     * @param {Object[]} tags New tags.
     */
    useTags(tags) {
        const used = this.tags.filter(tag => this.spans.some(span => span.tag === tag.label)
            && !tags.some(other => other.label === tag.label));
        this.tags = [...tags.map(({label, color, pattern}) => ({label, color, pattern})), ...used];
        this.renderTags();
        this.renderSpans();
    }

    /**
     * Uses the chosen preset.
     */
    usepresetAction() {
        const preset = this.preset();
        this.form.elements.tagsetid.value = preset.id || 0;
        this.useTags(preset.tags);
    }

    /**
     * Shows the name field for a new preset.
     */
    savepresetAction() {
        this.region('savepreset').hidden = false;
        this.region('presetname').focus();
    }

    /**
     * Saves the tags as a preset.
     */
    async confirmpresetAction() {
        const name = this.region('presetname').value.trim();
        if (!name) {
            this.region('presetname').focus();
            return;
        }
        const saved = await this.request('qtype_annotate_save_tagset', {name, tags: this.tags});
        if (saved) {
            const known = this.stored.map(preset => preset.id);
            this.stored = saved;
            this.region('savepreset').hidden = true;
            this.renderPresets();
            const index = saved.findIndex(preset => preset.name === name || !known.includes(preset.id));
            this.region('presets').value = index < 0 ? 'b0' : `s${index}`;
            this.toggleDelete();
        }
    }

    /**
     * Deletes the chosen preset.
     */
    async deletepresetAction() {
        const saved = await this.request('qtype_annotate_delete_tagset', {id: this.preset().id});
        if (saved) {
            this.stored = saved;
            this.renderPresets();
        }
    }

    /**
     * Turns quick-tag markup in the source text into marked spans.
     */
    async parseAction() {
        let source = '';
        let spans = '';
        let result = null;
        do {
            // The author may go on writing while the server works. The answer has to fit what is there now.
            source = this.source.value;
            spans = JSON.stringify(this.spans);
            result = await this.request('qtype_annotate_parse_markup', {source, spans});
        } while (result && (source !== this.source.value || spans !== JSON.stringify(this.spans)));
        if (!result) {
            return;
        }
        this.source.value = result.source;
        this.text = result.source;
        this.spans = JSON.parse(result.spans).map(span => ({group: 0, fix: '', fixregex: false, ...span}));
        this.addMissingTags();
        this.renderText();
        this.renderTags();
        this.renderSpans();
    }

    /**
     * Creates the tags that spans use but the question does not have yet.
     */
    addMissingTags() {
        this.spans.forEach(span => {
            if (span.tag && !this.tags.some(tag => tag.label === span.tag)) {
                this.tags.push({label: span.tag, ...this.style(this.tags.length)});
            }
        });
    }

    /**
     * What an import or export works on.
     *
     * @returns {Object} Web service arguments.
     */
    current() {
        return {
            source: this.source.value,
            granularity: this.setting('granularitymode'),
            spans: JSON.stringify(this.spans),
        };
    }

    /**
     * Downloads the marked spans as CSV.
     *
     * @returns {Promise}
     */
    exportcsvAction() {
        return this.download('csv', 'text/csv');
    }

    /**
     * Downloads the marked spans as JSON.
     *
     * @returns {Promise}
     */
    exportjsonAction() {
        return this.download('json', 'application/json');
    }

    /**
     * Downloads the marked spans.
     *
     * @param {String} format File format.
     * @param {String} type Media type.
     */
    async download(format, type) {
        if (!this.spans.length) {
            this.showImport([el('p', {'class': 'alert alert-info', text: this.strings.nospans})]);
            return;
        }
        const result = await this.request('qtype_annotate_export_flaws', {...this.current(), format});
        if (result) {
            const url = URL.createObjectURL(new Blob([result.content], {type: `${type};charset=utf-8`}));
            el('a', {href: url, download: `flaws.${format}`}).click();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        }
    }

    /**
     * Previews the chosen file.
     *
     * @param {HTMLInputElement} input File field.
     */
    async openImport(input) {
        const file = input.files[0];
        if (!file) {
            return;
        }
        this.closeImport();
        const fail = error => this.showImport([el('p', {'class': 'alert alert-danger', text: error.message})]);
        const pending = new Pending('qtype_annotate/author_selector:import');
        try {
            if (file.size > Number(this.root.dataset.maxbytes)) {
                const limit = `${Math.floor(this.root.dataset.maxbytes / 1024)} KB`;
                throw new Error(this.strings.error_importsize.replace('{$a}', () => limit));
            }
            await this.preview(await readFile(file), fail);
        } catch (error) {
            fail(error);
        } finally {
            // An empty field lets the same file be chosen again after a correction.
            input.value = '';
            pending.resolve();
        }
    }

    /**
     * Asks the server what an import would do, and shows it.
     *
     * @param {String} file Content of the file, base64 encoded.
     * @param {Function} fail Receives an error.
     */
    async preview(file, fail) {
        let args = null;
        let result = null;
        do {
            // The form may change while the server works. The answer has to fit what is there now.
            args = {...this.current(), tags: JSON.stringify(this.tags)};
            result = await this.request('qtype_annotate_check_import', {...args, file}, fail);
        } while (result && JSON.stringify(args) !== JSON.stringify({...this.current(), tags: JSON.stringify(this.tags)}));
        if (result) {
            this.showImport(this.renderImport(result.rows, JSON.parse(result.spans)));
        }
    }

    /**
     * Builds the preview of an import.
     *
     * @param {Object[]} rows Checked rows of the file.
     * @param {Object[]} spans Spans that can be added.
     * @returns {HTMLElement[]}
     */
    renderImport(rows, spans) {
        const strings = this.strings;
        const sorted = [...rows].sort((a, b) => RESULTS.indexOf(a.status) - RESULTS.indexOf(b.status) || a.number - b.number);
        const lines = sorted.map(row => el('tr', {'data-status': row.status}, [
            el('td', {text: row.number}),
            el('td', {}, [el('code', {text: shorten(row.text)})]),
            el('td', {}, [
                el('strong', {text: strings[`import_${row.status}`]}),
                ...(row.line ? [` (${strings.report_line.replace('{$a}', row.line)})`] : []),
                ...row.notes.map(note => el('div', {'class': 'small', text: note})),
            ]),
        ]));
        const heads = [strings.import_row, strings.import_text, strings.import_result];
        const summary = strings.import_summary.replace('{$a->ready}', spans.length).replace('{$a->total}', rows.length);
        const add = button(strings.import_add.replace('{$a}', spans.length), () => this.confirmImport(spans),
            {'class': 'btn btn-sm btn-primary'});
        return [
            el('p', {'class': 'alert alert-info', text: summary}),
            el('div', {'class': 'qtann-import', tabindex: 0, role: 'region', 'aria-label': strings.import_caption}, [
                el('table', {'class': 'table table-sm'}, [
                    el('caption', {'class': 'visually-hidden', text: strings.import_caption}),
                    el('thead', {}, [el('tr', {}, heads.map(text => el('th', {scope: 'col', text})))]),
                    el('tbody', {}, lines),
                ]),
            ]),
            el('div', {'class': 'qtann-row'}, [
                ...(spans.length ? [add] : []),
                button(strings.import_cancel, () => {
                    this.closeImport();
                    this.region('file').focus();
                }),
            ]),
        ];
    }

    /**
     * Adds the previewed flaws.
     *
     * @param {Object[]} spans New spans.
     */
    confirmImport(spans) {
        this.spans = [...this.spans, ...spans].sort((a, b) => a.from - b.from);
        this.active = null;
        this.addMissingTags();
        this.renderTags();
        this.renderSpans();
        this.announce(this.strings.import_added.replace('{$a}', spans.length));
        this.region('text').focus();
    }

    /**
     * Shows something in the import area and moves the focus there.
     *
     * @param {HTMLElement[]} content Content.
     */
    showImport(content) {
        const region = this.region('import');
        region.replaceChildren(...content);
        region.hidden = false;
        region.focus();
    }

    /**
     * Drops the preview, which only fits the text and flaws it was made for.
     */
    closeImport() {
        this.region('import').hidden = true;
        this.region('import').replaceChildren();
    }

    /**
     * Calls a web service of this plugin.
     *
     * @param {String} methodname Name.
     * @param {Object} args Arguments besides the context.
     * @param {Function} fail Shows an error.
     * @returns {Promise<Object|null>} Result, null after an error was shown.
     */
    async request(methodname, args, fail = showException) {
        const pending = new Pending(`qtype_annotate/author_selector:${methodname}`);
        try {
            const contextid = Number(this.root.dataset.contextid);
            return await request(methodname, {contextid, ...args});
        } catch (error) {
            fail(error.errorcode ? error : new Error(this.strings.error_noreply));
            return null;
        } finally {
            pending.resolve();
        }
    }

    /**
     * Applies a one-click recipe to the form.
     *
     * @param {Object} recipe Form values and the number of a built-in preset.
     */
    useRecipe(recipe) {
        const {tags, ...values} = recipe;
        Object.entries(values).forEach(([name, value]) => {
            const field = this.form.elements[name];
            field.value = value;
            field.dispatchEvent(new Event('change', {bubbles: true}));
        });
        if (tags !== null) {
            this.useTags(this.builtin[tags].tags);
        }
    }

    /**
     * Says what to do next.
     */
    renderNext() {
        const targets = this.spans.filter(span => span.type !== 'distractor').length;
        let text = this.strings.next_ready
            .replace('{$a->flaws}', targets)
            .replace('{$a->decoys}', this.spans.length - targets);
        if (!this.text.trim()) {
            text = this.strings.next_source;
        } else if (MARKUP.test(this.text)) {
            text = this.strings.next_markup;
        } else if (!targets) {
            text = this.strings.next_marks;
        }
        this.region('next').textContent = text;
    }
}

/**
 * Starts the marking panel.
 *
 * @param {String} id Id of the panel.
 */
export const init = async(id) => {
    const root = document.getElementById(id);
    if (!root) {
        return;
    }
    const pending = new Pending('qtype_annotate/author_selector:init');
    const values = await getStrings(STRINGS.map(key => ({key, component: 'qtype_annotate'})));
    const strings = Object.fromEntries(STRINGS.map((key, index) => [key, values[index]]));
    new Author(root, strings);
    pending.resolve();
};
