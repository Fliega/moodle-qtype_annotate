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
 * Switches the review between overlay and comparison, and links the text with the list of findings.
 *
 * @module     qtype_annotate/review
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Shows one of the two views.
 *
 * @param {HTMLElement} root Review.
 * @param {String} view Name of the view.
 */
const show = (root, view) => {
    root.querySelectorAll('[data-panel]').forEach(panel => {
        panel.hidden = panel.dataset.panel !== view;
    });
    root.querySelectorAll('[data-view]').forEach(button => {
        const active = button.dataset.view === view;
        button.classList.toggle('active', active);
        button.setAttribute('aria-pressed', String(active));
    });
};

/**
 * Highlights the list entry that belongs to a unit.
 *
 * @param {HTMLElement} root Review.
 * @param {String} number Number of the entry.
 * @param {Boolean} scroll Whether to scroll to it.
 */
const point = (root, number, scroll) => {
    root.querySelectorAll('[data-entry]').forEach(entry => {
        const match = entry.dataset.entry === number;
        entry.classList.toggle('qtann-pointed', match);
        if (match && scroll) {
            entry.scrollIntoView({block: 'nearest'});
        }
    });
};

/**
 * Starts the review of one question.
 *
 * @param {HTMLElement} root Review element.
 */
export const start = root => {
    if (!root || root.dataset.ready) {
        return;
    }
    root.dataset.ready = '1';
    const numberOf = event => {
        const unit = event.target.closest('[data-mark]');
        return unit ? unit.dataset.mark : '';
    };
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-view]');
        if (button) {
            show(root, button.dataset.view);
        } else if (numberOf(event)) {
            point(root, numberOf(event), true);
        }
    });
    root.addEventListener('mouseover', event => point(root, numberOf(event), false));
};

/**
 * Starts the review of one question by the id of its element.
 *
 * @param {String} id Id of the review element.
 */
export const init = id => start(document.getElementById(id));
