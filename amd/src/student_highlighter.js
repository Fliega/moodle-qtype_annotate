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
import Surface from 'qtype_annotate/surface';
import {button, el, resizers, select, shorten} from 'qtype_annotate/dom';

/** Language strings used by the script. */
const STRINGS = ['anchored', 'chooseatag', 'done', 'endearlier', 'endlater', 'highlightadded', 'highlightcount',
    'highlightremoved', 'limitreached', 'notag', 'proposefix', 'removehighlight', 'startearlier', 'startlater', 'tag',
    'undone', 'redone', 'resetdone', 'unitselected'];

/** Most steps kept for undo. */
const HISTORY = 100;

class Highlighter {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Question workspace.
     * @param {Object} strings Language strings.
     */
    constructor(root, strings) {
        this.root = root;
        this.strings = strings;
        this.mode = root.dataset.mode;
        this.tags = JSON.parse(root.dataset.tags || '[]');
        this.chunks = root.dataset.chunks ? JSON.parse(root.dataset.chunks) : null;
        this.usefixes = Boolean(root.dataset.fixes);
        this.max = Number(root.dataset.max);
        this.input = this.region('input');
        this.popover = this.region('popover');
        this.items = JSON.parse(this.input.value || '[]').map(item => ({f: '', ...item}));
        this.saved = JSON.stringify(this.items);
        this.past = [];
        this.future = [];
        this.active = null;
        this.filter = 0;
        this.brush = this.mode === 'brush' && this.tags.length ? 1 : 0;
        this.surface = new Surface(this.region('text'), {
            select: (start, end) => this.select(start, end),
            isMarked: index => !this.chunks && this.itemAt(index) !== null,
            open: index => this.open(this.itemAt(index)),
            key: event => this.key(event),
            moved: (start, end) => this.announceRange(start, end),
            anchored: () => this.announce(strings.anchored),
        }, Boolean(this.chunks));
        root.addEventListener('click', event => this.click(event));
        this.popover.addEventListener('keydown', event => this.popoverKey(event));
        document.addEventListener('pointerdown', event => {
            if (!this.popover.hidden && !this.popover.contains(event.target)) {
                this.close(false);
            }
        });
        this.render();
    }

    /**
     * Finds a named part of the workspace.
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
     * Announces the range under the keyboard cursor.
     *
     * @param {Number} start First unit.
     * @param {Number} end Last unit.
     */
    announceRange(start, end) {
        const item = this.items[this.itemAt(end)];
        const position = this.strings.unitselected
            .replace('{$a->text}', () => shorten(this.surface.text(start, end)))
            .replace('{$a->start}', start + 1)
            .replace('{$a->end}', end + 1)
            .replace('{$a->total}', this.surface.units.length);
        this.announce(item ? `${position} ${this.label(item.t)}` : position);
    }

    /**
     * Label of a tag.
     *
     * @param {Number} number Tag number.
     * @returns {String}
     */
    label(number) {
        const tag = this.tags[number - 1];
        return tag ? tag.label : '';
    }

    /**
     * Highlight at a unit.
     *
     * @param {Number} index Unit.
     * @returns {Number|null} Index in the list.
     */
    itemAt(index) {
        const found = this.items.findIndex(item => item.s <= index && index <= item.e);
        return found < 0 ? null : found;
    }

    /**
     * Handles a new selection.
     *
     * @param {Number} start First unit.
     * @param {Number} end Last unit.
     */
    select(start, end) {
        this.close(false);
        if (this.chunks) {
            this.toggleChunks(start, end);
        } else if (!this.tags.length || this.brush) {
            this.add(start, end, this.brush);
        } else {
            this.surface.preview(start, end);
            this.showPopover(end, [
                el('p', {'class': 'qtann-poptitle', text: this.strings.chooseatag}),
                this.tagButtons(0, number => this.add(start, end, number)),
            ]);
            this.pending = [start, end];
        }
    }

    /**
     * Cycles the chunks in a range: off, each tag in turn, off again.
     *
     * @param {Number} start First unit.
     * @param {Number} end Last unit.
     */
    toggleChunks(start, end) {
        const touched = this.chunks.filter(([from, to]) => from <= end && to >= start);
        if (!touched.length) {
            return;
        }
        let items = this.items;
        touched.forEach(([from, to]) => {
            const current = items.find(item => item.s === from && item.e === to);
            items = items.filter(item => item !== current);
            const next = current ? current.t + 1 : Math.min(1, this.tags.length);
            if (!current || (current.t && next <= this.tags.length)) {
                items = [...items, {s: from, e: to, t: next, f: ''}];
            }
        });
        if (items.length > this.max) {
            this.announce(this.strings.limitreached);
            return;
        }
        this.commit(items);
        const [from, to] = touched[0];
        const item = this.items[this.itemAt(from)];
        this.announce(`${shorten(this.surface.text(from, to))}: ${item ? this.label(item.t) || this.strings.highlightadded
            : this.strings.highlightremoved}`);
    }

    /**
     * Adds a highlight, cutting back the ones it overlaps.
     *
     * @param {Number} s First unit.
     * @param {Number} e Last unit.
     * @param {Number} t Tag number.
     */
    add(s, e, t) {
        const items = [...this.carve(this.items, s, e), {s, e, t, f: ''}];
        this.close(!this.usefixes);
        if (items.length > this.max) {
            this.announce(this.strings.limitreached);
            return;
        }
        this.commit(items);
        this.announce(`${this.strings.highlightadded} ${shorten(this.surface.text(s, e))} ${this.label(t)}`);
        if (this.usefixes) {
            this.open(this.itemAt(s));
        }
    }

    /**
     * Removes a range from all highlights.
     *
     * @param {Object[]} items Highlights.
     * @param {Number} s First unit.
     * @param {Number} e Last unit.
     * @returns {Object[]}
     */
    carve(items, s, e) {
        return items.flatMap(item => {
            if (item.e < s || item.s > e) {
                return [item];
            }
            return [{...item, e: s - 1}, {...item, s: e + 1}].filter(part => part.s <= part.e);
        });
    }

    /**
     * Changes one highlight.
     *
     * @param {Number} index Index in the list.
     * @param {Object} changes New values.
     */
    change(index, changes) {
        this.commit(this.items.map((item, i) => i === index ? {...item, ...changes} : item));
    }

    /**
     * Removes a highlight.
     *
     * @param {Number} index Index in the list.
     */
    remove(index) {
        this.close(true);
        this.commit(this.items.filter((item, i) => i !== index));
        this.announce(this.strings.highlightremoved);
    }

    /**
     * Moves the ends of a highlight, staying clear of its neighbours.
     *
     * @param {Number} index Index in the list.
     * @param {Number} start Change at the start.
     * @param {Number} end Change at the end.
     */
    resize(index, start, end) {
        const item = this.items[index];
        const s = item.s + start;
        const e = item.e + end;
        const clash = this.items.some((other, i) => i !== index && other.s <= e && other.e >= s);
        if (s < 0 || e >= this.surface.units.length || s > e || clash) {
            return;
        }
        this.change(index, {s, e});
        this.announce(shorten(this.surface.text(s, e)));
    }

    /**
     * Stores a new state and remembers the old one.
     *
     * @param {Object[]} items Highlights.
     */
    commit(items) {
        this.items = [...items].sort((a, b) => a.s - b.s);
        this.remember();
        this.render();
    }

    /**
     * Adds the last stored state to the history if something changed.
     */
    remember() {
        const state = JSON.stringify(this.items);
        if (state !== this.saved) {
            this.past = [...this.past, this.saved].slice(-HISTORY);
            this.future = [];
            this.saved = state;
        }
        this.store();
    }

    /**
     * Writes the response to the form.
     */
    store() {
        const rows = this.items.map(({s, e, t, f}) => f ? {s, e, t, f} : {s, e, t});
        const value = rows.length ? JSON.stringify(rows) : '';
        if (this.input.value !== value) {
            this.input.value = value;
            this.input.dispatchEvent(new Event('change', {bubbles: true}));
        }
    }

    /**
     * Steps through the history.
     *
     * @param {String} from Stack to take the state from, past or future.
     * @param {String} to Stack that receives the current state.
     * @param {String} message Announcement.
     */
    travel(from, to, message) {
        if (!this[from].length) {
            return;
        }
        this.close(false);
        this[to].push(this.saved);
        this.saved = this[from].pop();
        this.items = JSON.parse(this.saved);
        this.store();
        this.render();
        this.announce(message);
    }

    /**
     * Shows the current state everywhere.
     */
    render() {
        const marks = (this.chunks || []).map(([start, end]) => ({start, end, classes: ['qtann-chunk']}));
        this.items.forEach((item, index) => {
            const tag = this.tags[item.t - 1];
            const classes = ['qtann-on', 'qtann-is-tag', `qtann-p-${tag ? tag.pattern : 'solid'}`];
            if (this.filter && this.filter !== item.t) {
                classes.push('qtann-dim');
            }
            if (index === this.active) {
                classes.push('qtann-active');
            }
            marks.push({start: item.s, end: item.e, classes, color: tag ? tag.color : null, badge: tag ? tag.label : ''});
        });
        this.surface.paint(marks);
        this.renderToolbar();
        this.renderList();
    }

    /**
     * Updates the counters and buttons above the text.
     */
    renderToolbar() {
        this.region('status').textContent = this.strings.highlightcount.replace('{$a}', this.items.length);
        this.root.querySelectorAll('[data-action="tag"]').forEach(tagbutton => {
            const number = Number(tagbutton.dataset.tag);
            const count = this.items.filter(item => item.t === number).length;
            tagbutton.querySelector('[data-region="count"]').textContent = count || '';
            const pressed = number === (this.mode === 'brush' ? this.brush : this.filter);
            tagbutton.setAttribute('aria-pressed', String(pressed));
        });
        this.root.querySelector('[data-action="undo"]').disabled = !this.past.length;
        this.root.querySelector('[data-action="redo"]').disabled = !this.future.length;
        this.root.querySelector('[data-action="reset"]').disabled = !this.items.length;
    }

    /**
     * Builds the list of highlights, a full alternative to working in the text.
     */
    renderList() {
        const focused = this.focusKey();
        const rows = this.items.map((item, index) => {
            const row = el('li', {'class': 'qtann-entry', 'data-row': index}, [
                el('code', {'class': 'qtann-quote', text: shorten(this.surface.text(item.s, item.e))}),
            ]);
            if (this.tags.length) {
                row.append(this.tagSelect(item, index));
            }
            if (this.usefixes) {
                row.append(this.fixField(index));
            }
            if (!this.chunks) {
                row.append(resizers(this.strings, (start, end) => this.resize(index, start, end)));
            }
            row.append(button(this.strings.removehighlight, () => this.remove(index), {'data-remove': ''}));
            return row;
        });
        this.region('list').replaceChildren(...(rows.length ? [el('ol', {'class': 'qtann-entries'}, rows)] : []));
        if (focused) {
            const target = this.region('list').querySelector(focused);
            (target || this.region('text')).focus({preventScroll: true});
        }
    }

    /**
     * Selector of the focused list control, so that focus survives a redraw.
     *
     * @returns {String|null}
     */
    focusKey() {
        const element = document.activeElement;
        const row = element && this.region('list').contains(element) ? element.closest('[data-row]') : null;
        if (!row) {
            return null;
        }
        const name = ['data-resize', 'data-field', 'data-remove'].find(attribute => element.hasAttribute(attribute));
        return `[data-row="${row.dataset.row}"] [${name}="${element.getAttribute(name)}"]`;
    }

    /**
     * Select element for the tag of a highlight.
     *
     * @param {Object} item Highlight.
     * @param {Number} index Index in the list.
     * @returns {HTMLElement}
     */
    tagSelect(item, index) {
        const options = this.tags.map(tag => ({value: tag.number, label: tag.label}));
        if (!item.t) {
            options.unshift({value: 0, label: this.strings.notag});
        }
        return select(options, item.t, {
            'aria-label': this.strings.tag,
            'data-field': 'tag',
            onchange: event => this.change(index, {t: Number(event.target.value)}),
        });
    }

    /**
     * Text field for the correction of a highlight.
     *
     * @param {Number} index Index in the list.
     * @returns {HTMLElement}
     */
    fixField(index) {
        const field = el('input', {
            type: 'text',
            'class': 'form-control form-control-sm qtann-fixfield',
            maxlength: this.root.dataset.maxfix,
            placeholder: this.strings.proposefix,
            'aria-label': this.strings.proposefix,
            'data-field': 'fix',
            oninput: event => {
                this.items[index].f = event.target.value;
                this.store();
            },
            onchange: () => {
                this.remember();
                this.renderToolbar();
            },
            onkeydown: event => {
                // Enter must not submit the whole attempt.
                if (event.key === 'Enter') {
                    event.preventDefault();
                }
            },
        });
        field.value = this.items[index].f;
        return field;
    }

    /**
     * One button per tag.
     *
     * @param {Number} current Number of the current tag.
     * @param {Function} choose Called with the chosen tag number.
     * @returns {HTMLElement}
     */
    tagButtons(current, choose) {
        return el('div', {'class': 'qtann-tags'}, this.tags.map(tag => el('button', {
            type: 'button',
            'class': 'qtann-tag btn btn-sm',
            color: tag.color,
            'aria-pressed': String(tag.number === current),
            onclick: () => choose(tag.number),
        }, [
            el('span', {'class': `qtann-swatch qtann-p-${tag.pattern}`, 'aria-hidden': 'true'}),
            tag.label,
            ...(tag.hotkey ? [el('kbd', {'class': 'qtann-key', 'aria-hidden': 'true', text: tag.hotkey})] : []),
        ])));
    }

    /**
     * Opens the options of a highlight.
     *
     * @param {Number} index Index in the list.
     */
    open(index) {
        this.active = index;
        this.render();
        const item = this.items[index];
        const content = [];
        if (this.tags.length) {
            content.push(this.tagButtons(item.t, number => {
                this.change(index, {t: number});
                this.close(true);
            }));
        }
        if (this.usefixes) {
            const field = this.fixField(index);
            field.addEventListener('input', () => this.renderList());
            content.push(field);
        }
        content.push(el('div', {'class': 'qtann-row'}, [
            resizers(this.strings, (start, end) => this.resize(index, start, end)),
            button(this.strings.removehighlight, () => this.remove(index), {'class': 'btn btn-sm btn-outline-danger'}),
            button(this.strings.done, () => this.close(true), {'class': 'btn btn-sm btn-primary'}),
        ]));
        this.showPopover(item.e, content);
        const fix = this.usefixes ? this.popover.querySelector('[data-field="fix"]') : null;
        if (fix) {
            fix.focus({preventScroll: true});
        }
    }

    /**
     * Shows the popover below a unit.
     *
     * @param {Number} index Unit.
     * @param {HTMLElement[]} content Content.
     */
    showPopover(index, content) {
        this.popover.replaceChildren(...content);
        this.popover.hidden = false;
        const stage = this.popover.parentElement.getBoundingClientRect();
        const unit = this.surface.units[index].getBoundingClientRect();
        const room = stage.width - this.popover.offsetWidth;
        this.popover.style.top = `${unit.bottom - stage.top + 6}px`;
        this.popover.style.left = `${Math.max(0, Math.min(unit.left - stage.left, room))}px`;
        const first = this.popover.querySelector('button, input');
        if (first) {
            first.focus({preventScroll: true});
        }
        this.popover.scrollIntoView({block: 'nearest'});
    }

    /**
     * Closes the popover.
     *
     * @param {Boolean} refocus Whether the text gets the focus back.
     */
    close(refocus) {
        this.pending = null;
        this.surface.clearRange();
        if (this.popover.hidden) {
            return;
        }
        this.popover.hidden = true;
        this.popover.replaceChildren();
        this.active = null;
        this.render();
        if (refocus) {
            this.region('text').focus({preventScroll: true});
        }
    }

    /**
     * Handles keys inside the popover.
     *
     * @param {KeyboardEvent} event Event.
     */
    popoverKey(event) {
        const typing = event.target.matches('input');
        const tag = typing ? null : this.hotkey(event);
        if (event.key === 'Escape' || (typing && event.key === 'Enter')) {
            this.close(true);
        } else if (tag && this.pending) {
            this.add(...this.pending, tag);
        } else if (tag && this.active !== null) {
            this.change(this.active, {t: tag});
            this.close(true);
        } else {
            return;
        }
        event.preventDefault();
        event.stopPropagation();
    }

    /**
     * Tag number of a hotkey.
     *
     * @param {KeyboardEvent} event Event.
     * @returns {Number|null}
     */
    hotkey(event) {
        const number = /^[1-9]$/.test(event.key) && !event.ctrlKey && !event.metaKey && !event.altKey ? Number(event.key) : 0;
        return number && number <= this.tags.length ? number : null;
    }

    /**
     * Handles keys in the text that do not move the cursor.
     *
     * @param {KeyboardEvent} event Event.
     * @returns {Boolean} Whether the key was used.
     */
    key(event) {
        if (event.ctrlKey || event.metaKey) {
            return this.shortcut(event);
        }
        const tag = this.hotkey(event);
        const index = this.itemAt(this.surface.cursor);
        if (tag) {
            this.applyTag(tag, index);
            return true;
        }
        if (event.key === 'Escape') {
            this.surface.clearRange();
            return true;
        }
        const sizes = {'[': [-1, 0], '{': [1, 0], '}': [0, -1], ']': [0, 1]};
        if (index === null || this.chunks) {
            return false;
        }
        if (sizes[event.key]) {
            this.resize(index, ...sizes[event.key]);
            return true;
        }
        if (event.key === 'Delete' || event.key === 'Backspace') {
            this.remove(index);
            return true;
        }
        return false;
    }

    /**
     * Undo and redo.
     *
     * @param {KeyboardEvent} event Event.
     * @returns {Boolean} Whether the key was used.
     */
    shortcut(event) {
        const key = event.key.toLowerCase();
        if (key === 'z' && !event.shiftKey) {
            this.travel('past', 'future', this.strings.undone);
        } else if (key === 'y' || key === 'z') {
            this.travel('future', 'past', this.strings.redone);
        } else {
            return false;
        }
        return true;
    }

    /**
     * Applies a hotkey: picks a brush, changes the tag under the cursor or tags the selected range.
     *
     * @param {Number} tag Tag number.
     * @param {Number|null} index Highlight under the cursor.
     */
    applyTag(tag, index) {
        if (this.mode === 'brush') {
            this.setBrush(tag);
        } else if (index !== null && !this.surface.extending) {
            this.change(index, {t: tag});
            this.announce(this.label(tag));
        } else if (!this.chunks) {
            this.add(...this.surface.range(), tag);
        }
    }

    /**
     * Picks a brush.
     *
     * @param {Number} tag Tag number.
     */
    setBrush(tag) {
        this.brush = tag;
        this.renderToolbar();
        this.announce(this.label(tag));
    }

    /**
     * Handles the buttons above the text.
     *
     * @param {MouseEvent} event Event.
     */
    click(event) {
        const target = event.target.closest('[data-action]');
        const actions = {
            undo: () => this.travel('past', 'future', this.strings.undone),
            redo: () => this.travel('future', 'past', this.strings.redone),
            reset: () => {
                this.close(false);
                this.commit([]);
                this.announce(this.strings.resetdone);
            },
            tag: () => {
                const tag = Number(target.dataset.tag);
                if (this.mode === 'brush') {
                    this.setBrush(tag);
                } else {
                    this.filter = this.filter === tag ? 0 : tag;
                    this.render();
                }
            },
        };
        if (target) {
            actions[target.dataset.action]();
        }
    }
}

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
