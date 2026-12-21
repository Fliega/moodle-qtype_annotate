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
 * Question handler for the Moodle app.
 *
 * Runs in the app after \qtype_annotate\local\app_script has defined that, strings and the shared
 * modules in qtann. The app shows the HTML the server renders for the browser, so the answer field
 * and its format are the same everywhere and grading stays on the server.
 *
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/* global that, strings, qtann */

/**
 * Highlights of a response, as the browser writes them.
 *
 * @param {Object} answers Answers without the question prefix.
 * @returns {Object[]}
 */
var qtannItems = function(answers) {
    try {
        var items = JSON.parse(answers && answers.answer ? answers.answer : '[]');
        return Array.isArray(items) ? items : [];
    } catch (error) {
        return [];
    }
};

/**
 * Starts the questions that were just shown and are not running yet.
 */
var qtannStart = function() {
    document.querySelectorAll('.qtann-app .qtann').forEach(function(root) {
        if (root.dataset.ready || !root.isConnected) {
            return;
        }
        if (root.querySelector('[data-region="input"]')) {
            root.dataset.ready = '1';
            new qtann.highlighter.Highlighter(root, strings);
        } else if (root.classList.contains('qtann-review')) {
            qtann.review.start(root);
        }
    });
};

var result = {
    /**
     * Prepares the question for the template.
     *
     * @returns {Boolean|undefined}
     */
    componentInit: function() {
        var helper = this.CoreQuestionHelperProvider || that.CoreQuestionHelperProvider;
        var holder = document.createElement('div');
        holder.innerHTML = this.question ? this.question.html : '';
        var formulation = holder.querySelector('.formulation');
        if (!formulation) {
            return helper ? helper.showComponentError(this.onAbort) : this.onAbort.emit();
        }
        // The app adds the sequence check itself, and scripts never run here.
        formulation.querySelectorAll('input[name$=":sequencecheck"], noscript, script').forEach(function(node) {
            node.remove();
        });
        this.question.text = formulation.innerHTML;
        this.questionRendered = function() {
            qtannStart();
        };
        return true;
    },

    /**
     * Whether the response is complete, by the rules of question.php.
     *
     * @param {Object} question Question.
     * @param {Object} answers Answers without the question prefix.
     * @returns {Number} 1 or 0.
     */
    isCompleteResponse: function(question, answers) {
        var items = qtannItems(answers);
        var tagged = (question.html || '').indexOf('data-action="tag"') !== -1;
        var untagged = items.some(function(item) {
            return !item.t;
        });
        return items.length && !(tagged && untagged) ? 1 : 0;
    },

    /**
     * Whether the response can be graded.
     *
     * @param {Object} question Question.
     * @param {Object} answers Answers without the question prefix.
     * @returns {Number} 1 or 0.
     */
    isGradableResponse: function(question, answers) {
        return qtannItems(answers).length ? 1 : 0;
    },

    /**
     * Whether two responses are the same.
     *
     * @param {Object} question Question.
     * @param {Object} previous Previous answers.
     * @param {Object} next New answers.
     * @returns {Boolean}
     */
    isSameResponse: function(question, previous, next) {
        return (previous.answer || '') === (next.answer || '');
    },
};

result;
