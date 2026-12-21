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
 * Small helpers for building interface elements.
 *
 * @module     qtype_annotate/dom
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Creates an element.
 *
 * @param {String} name Tag name.
 * @param {Object} attributes Attributes; text sets the content and on... adds listeners. False and null are skipped.
 * @param {Array} children Child nodes.
 * @returns {HTMLElement}
 */
export const el = (name, attributes = {}, children = []) => {
    const element = document.createElement(name);
    Object.entries(attributes).forEach(([key, value]) => {
        if (key === 'text') {
            element.textContent = value;
        } else if (key.startsWith('on')) {
            element.addEventListener(key.slice(2), value);
        } else if (key === 'color') {
            element.style.setProperty('--qtann-tag', value);
        } else if (value === true) {
            element.setAttribute(key, '');
        } else if (value !== false && value !== null && value !== undefined) {
            element.setAttribute(key, value);
        }
    });
    element.append(...children);
    return element;
};

/**
 * Creates a small button.
 *
 * @param {String} text Label.
 * @param {Function} onclick Click handler.
 * @param {Object} attributes Further attributes.
 * @returns {HTMLElement}
 */
export const button = (text, onclick, attributes = {}) =>
    el('button', {type: 'button', 'class': 'btn btn-sm btn-outline-secondary', text, onclick, ...attributes});

/**
 * Creates a select element.
 *
 * @param {Object[]} options Objects with value and label.
 * @param {String|Number} selected Selected value.
 * @param {Object} attributes Further attributes.
 * @returns {HTMLSelectElement}
 */
export const select = (options, selected, attributes = {}) => {
    const element = el('select', {'class': 'form-select form-select-sm', ...attributes},
        options.map(option => el('option', {value: option.value, text: option.label})));
    element.value = String(selected);
    return element;
};

/** Units read for a quote: one more than the 80 characters shorten() allows, so a cut quote ends with an ellipsis. */
export const QUOTE = 81;

/**
 * Shortens a text for a list or an announcement.
 *
 * @param {String} text Text.
 * @returns {String}
 */
export const shorten = text => {
    const characters = Array.from(text.replace(/\s+/g, ' ').trim());
    return characters.length > 80 ? characters.slice(0, 79).join('') + '…' : characters.join('');
};

/**
 * Buttons that move the ends of a range by one unit.
 *
 * @param {Object} strings Strings startearlier, startlater, endearlier and endlater.
 * @param {Function} resize Called with the change at the start and at the end.
 * @returns {HTMLElement}
 */
export const resizers = (strings, resize) => {
    const make = (label, text, start, end) =>
        button(text, () => resize(start, end), {'aria-label': label, title: label, 'data-resize': `${start},${end}`});
    return el('span', {'class': 'btn-group btn-group-sm qtann-resize', role: 'group', dir: 'ltr'}, [
        make(strings.startearlier, '◂[', -1, 0),
        make(strings.startlater, '[▸', 1, 0),
        make(strings.endearlier, '◂]', 0, -1),
        make(strings.endlater, ']▸', 0, 1),
    ]);
};
