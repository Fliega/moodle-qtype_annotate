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
 * Text made of units that can be selected by mouse, touch and keyboard.
 *
 * @module     qtype_annotate/surface
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Classes that paint() may put on a unit or gap. */
const PAINTED = ['qtann-on', 'qtann-is-tag', 'qtann-is-decoy', 'qtann-first', 'qtann-last', 'qtann-active', 'qtann-dim',
    'qtann-chunk', 'qtann-p-solid', 'qtann-p-dashed', 'qtann-p-dotted', 'qtann-p-double', 'qtann-p-wavy'];

/**
 * Orders two unit numbers.
 *
 * @param {Number} a One end.
 * @param {Number} b Other end.
 * @returns {Number[]} First and last unit.
 */
const ordered = (a, b) => [Math.min(a, b), Math.max(a, b)];

export default class Surface {
    /**
     * Constructor.
     *
     * @param {HTMLElement} root Element holding the text.
     * @param {Object} handlers Callbacks.
     * @param {Function} handlers.select Called with first and last unit of a new selection.
     * @param {Function} handlers.isMarked Whether a unit belongs to something that can be opened.
     * @param {Function} handlers.open Called with a marked unit that was clicked.
     * @param {Function} handlers.key Called for other keys, returns true when it used the key.
     * @param {Function} handlers.moved Called with the selected range after keyboard moves.
     * @param {Function} handlers.anchored Called with a unit when a tap set the start of a range.
     * @param {Boolean} single Whether every click or tap stands for itself.
     */
    constructor(root, handlers, single = false) {
        this.root = root;
        this.handlers = handlers;
        this.single = single;
        this.cursor = 0;
        this.anchor = null;
        this.tapped = null;
        this.drag = null;
        this.pointer = 'mouse';
        this.refresh();
        root.addEventListener('pointerdown', event => this.pointerDown(event));
        root.addEventListener('pointermove', event => this.pointerMove(event));
        // The button is often let go beyond the end of the text.
        document.addEventListener('pointerup', event => this.pointerUp(event));
        document.addEventListener('pointercancel', () => this.cancelDrag());
        root.addEventListener('click', event => this.tap(event));
        root.addEventListener('keydown', event => this.keyDown(event));
        root.addEventListener('focus', () => this.showCursor());
        root.addEventListener('blur', () => this.hideCursor());
    }

    /**
     * Reads the units again after the text was replaced.
     */
    refresh() {
        this.units = Array.from(this.root.querySelectorAll('[data-i]'));
        this.gaps = new Map();
        this.root.querySelectorAll('[data-g]').forEach(gap => {
            const index = Number(gap.dataset.g);
            this.gaps.set(index, [...(this.gaps.get(index) || []), gap]);
        });
        this.lines = this.units.map(unit => unit.closest('.qtann-line'));
        this.painted = new Map();
        this.previewed = new Set();
        this.cursor = Math.min(this.cursor, Math.max(0, this.units.length - 1));
        this.anchor = null;
        this.tapped = null;
    }

    /**
     * Shows marks on the text.
     *
     * Only elements whose look changed are touched, so long texts stay quick.
     *
     * @param {Object[]} marks Objects with start, end, classes, and optionally color and badge. Later ones win.
     */
    paint(marks) {
        const looks = new Map();
        marks.forEach(mark => {
            const color = mark.color || '';
            const plain = {classes: mark.classes, color, badge: ''};
            for (let i = mark.start; i <= mark.end && i < this.units.length; i++) {
                const ends = [...(i === mark.start ? ['qtann-first'] : []), ...(i === mark.end ? ['qtann-last'] : [])];
                looks.set(this.units[i], {classes: [...mark.classes, ...ends], color,
                    badge: i === mark.end ? mark.badge || '' : ''});
                if (i < mark.end) {
                    (this.gaps.get(i) || []).forEach(gap => looks.set(gap, plain));
                }
            }
        });
        this.painted.forEach((look, element) => {
            if (!looks.has(element)) {
                this.dress(element, null);
            }
        });
        looks.forEach((look, element) => {
            const old = this.painted.get(element);
            if (!old || old.color !== look.color || old.badge !== look.badge || old.classes.join() !== look.classes.join()) {
                this.dress(element, look);
            }
        });
        this.painted = looks;
    }

    /**
     * Applies a look to one element.
     *
     * @param {HTMLElement} element Unit or gap.
     * @param {Object|null} look Classes, color and badge, or null for none.
     */
    dress(element, look) {
        element.classList.remove(...PAINTED);
        if (look) {
            element.classList.add(...look.classes);
        }
        if (look && look.badge) {
            element.dataset.badge = look.badge;
        } else {
            delete element.dataset.badge;
        }
        if (look && look.color) {
            element.style.setProperty('--qtann-tag', look.color);
        } else {
            element.style.removeProperty('--qtann-tag');
        }
    }

    /**
     * Text of a range.
     *
     * @param {Number} start First unit.
     * @param {Number} end Last unit.
     * @param {Number} limit Stop after this many units that are not blank, for short quotes of long ranges.
     * @returns {String}
     */
    text(start, end, limit = Infinity) {
        let text = '';
        let filled = 0;
        for (let i = start; i <= end && i < this.units.length && filled < limit; i++) {
            const content = this.units[i].textContent;
            text += content;
            filled += content.trim() ? 1 : 0;
            if (i < end) {
                const gaps = this.gaps.get(i) || [];
                const newline = this.lineOf(i) !== this.lineOf(i + 1);
                text += gaps.map(gap => gap.textContent).join('') || (newline ? ' ' : '');
            }
        }
        return text;
    }

    /**
     * Line element of a unit.
     *
     * @param {Number} index Unit.
     * @returns {HTMLElement|null}
     */
    lineOf(index) {
        return this.lines[index] || null;
    }

    /**
     * Unit at the position of a pointer event.
     *
     * @param {PointerEvent} event Event.
     * @returns {Number|null}
     */
    unitAt(event) {
        const target = document.elementFromPoint(event.clientX, event.clientY);
        const element = target && this.root.contains(target) ? target.closest('[data-i], [data-g]') : null;
        if (!element) {
            return null;
        }
        const index = Number(element.dataset.i ?? element.dataset.g);
        return index >= 0 ? index : null;
    }

    /**
     * Starts a selection with the mouse or a pen.
     *
     * @param {PointerEvent} event Event.
     */
    pointerDown(event) {
        this.pointer = event.pointerType;
        if (event.button !== 0 || this.pointer === 'touch') {
            return;
        }
        const index = this.unitAt(event);
        if (index === null) {
            return;
        }
        event.preventDefault();
        this.root.focus({preventScroll: true});
        const start = event.shiftKey && this.anchor !== null ? this.anchor : index;
        this.drag = {start, end: index};
        this.preview(start, index);
    }

    /**
     * Extends the selection.
     *
     * @param {PointerEvent} event Event.
     */
    pointerMove(event) {
        const index = this.drag ? this.unitAt(event) : null;
        if (index !== null && index !== this.drag.end) {
            this.drag.end = index;
            this.preview(this.drag.start, index);
        }
    }

    /**
     * Finishes the selection.
     *
     * @param {PointerEvent} event Event.
     */
    pointerUp(event) {
        if (!this.drag) {
            return;
        }
        this.pointerMove(event);
        const {start, end} = this.drag;
        this.cancelDrag();
        this.setCursor(end);
        this.anchor = start;
        this.choose(start, end);
    }

    /**
     * Forgets a selection in progress.
     */
    cancelDrag() {
        this.drag = null;
        this.preview();
    }

    /**
     * Handles a tap: the first one sets the start of a range, the second one its end.
     *
     * @param {MouseEvent} event Event.
     */
    tap(event) {
        const index = this.pointer === 'touch' ? this.unitAt(event) : null;
        if (index === null) {
            return;
        }
        this.setCursor(index);
        if (this.tapped !== null) {
            const start = this.tapped;
            this.tapped = null;
            this.preview();
            this.handlers.select(...ordered(start, index));
        } else if (this.single || this.handlers.isMarked(index)) {
            this.choose(index, index);
        } else {
            this.tapped = index;
            this.preview(index, index);
            this.handlers.anchored(index);
        }
    }

    /**
     * Opens what is under a single unit, or reports a new selection.
     *
     * @param {Number} start One end.
     * @param {Number} end Other end.
     */
    choose(start, end) {
        if (start === end && this.handlers.isMarked(start)) {
            this.handlers.open(start);
        } else {
            this.handlers.select(...ordered(start, end));
        }
    }

    /**
     * Shows the range being selected.
     *
     * @param {Number|null} a One end, null for none.
     * @param {Number|null} b Other end.
     */
    preview(a = null, b = null) {
        const next = new Set();
        if (a !== null) {
            const [start, end] = ordered(a, b);
            for (let i = start; i <= end && i < this.units.length; i++) {
                next.add(this.units[i]);
                if (i < end) {
                    (this.gaps.get(i) || []).forEach(gap => next.add(gap));
                }
            }
        }
        this.previewed.forEach(element => {
            if (!next.has(element)) {
                element.classList.remove('qtann-preview');
            }
        });
        next.forEach(element => {
            if (!this.previewed.has(element)) {
                element.classList.add('qtann-preview');
            }
        });
        this.previewed = next;
    }

    /**
     * Moves the keyboard cursor.
     *
     * @param {Number} index Unit.
     */
    setCursor(index) {
        this.hideCursor();
        this.cursor = Math.max(0, Math.min(this.units.length - 1, index));
        if (document.activeElement === this.root) {
            this.showCursor();
        }
    }

    /**
     * Shows the keyboard cursor.
     */
    showCursor() {
        const unit = this.units[this.cursor];
        if (unit) {
            unit.classList.add('qtann-cursor');
            unit.scrollIntoView({block: 'nearest', inline: 'nearest'});
        }
    }

    /**
     * Hides the keyboard cursor.
     */
    hideCursor() {
        const unit = this.units[this.cursor];
        if (unit) {
            unit.classList.remove('qtann-cursor');
        }
    }

    /**
     * Range selected with the keyboard.
     *
     * @returns {Number[]} First and last unit.
     */
    range() {
        return this.extending ? ordered(this.anchor, this.cursor) : [this.cursor, this.cursor];
    }

    /**
     * Drops the range selected with the keyboard.
     */
    clearRange() {
        this.extending = false;
        this.tapped = null;
        this.preview();
    }

    /**
     * Target of a cursor key.
     *
     * @param {String} key Key name.
     * @returns {Number|null}
     */
    destination(key) {
        const forward = getComputedStyle(this.root).direction === 'rtl' ? -1 : 1;
        switch (key) {
            case 'ArrowRight': return this.cursor + forward;
            case 'ArrowLeft': return this.cursor - forward;
            case 'ArrowDown': return this.vertical('nextElementSibling');
            case 'ArrowUp': return this.vertical('previousElementSibling');
            case 'Home': return this.lineEdge(0);
            case 'End': return this.lineEdge(-1);
            default: return null;
        }
    }

    /**
     * First or last unit of the current line.
     *
     * @param {Number} position 0 for the first, -1 for the last.
     * @returns {Number}
     */
    lineEdge(position) {
        const line = this.lineOf(this.cursor);
        const unit = line ? Array.from(line.querySelectorAll('[data-i]')).at(position) : null;
        return unit ? Number(unit.dataset.i) : this.cursor;
    }

    /**
     * Nearest unit in a neighbouring line.
     *
     * @param {String} direction Name of the sibling property.
     * @returns {Number}
     */
    vertical(direction) {
        let line = this.lineOf(this.cursor);
        do {
            line = line ? line[direction] : null;
        } while (line && !line.querySelector('[data-i]'));
        if (!line) {
            return this.cursor;
        }
        const left = this.units[this.cursor].getBoundingClientRect().left;
        const distance = unit => Math.abs(unit.getBoundingClientRect().left - left);
        const nearest = Array.from(line.querySelectorAll('[data-i]'))
            .reduce((best, unit) => distance(unit) < distance(best) ? unit : best);
        return Number(nearest.dataset.i);
    }

    /**
     * Handles the keyboard.
     *
     * @param {KeyboardEvent} event Event.
     */
    keyDown(event) {
        if (!this.units.length || event.target !== this.root) {
            return;
        }
        const target = event.ctrlKey || event.metaKey || event.altKey ? null : this.destination(event.key);
        if (target !== null) {
            this.move(target, event.shiftKey);
        } else if (event.key === 'Enter' || event.key === ' ') {
            const range = this.range();
            this.clearRange();
            this.choose(...range);
        } else if (!this.handlers.key(event)) {
            return;
        }
        event.preventDefault();
    }

    /**
     * Moves the cursor and grows or drops the range.
     *
     * @param {Number} target Unit to move to.
     * @param {Boolean} extend Whether to extend the range.
     */
    move(target, extend) {
        if (extend && !this.extending) {
            this.anchor = this.cursor;
        }
        this.setCursor(target);
        this.extending = extend;
        if (extend) {
            this.preview(this.anchor, this.cursor);
        } else {
            this.clearRange();
        }
        this.handlers.moved(...this.range());
    }
}
