<?php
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
 * Behat steps.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Steps for working with the text of annotate questions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_qtype_annotate extends behat_base {
    /**
     * XPath of a unit in the text, by its content.
     *
     * @param string $text Content of the unit.
     * @return string
     */
    private function unit(string $text): string {
        $literal = behat_context_helper::escape($text);
        return "(//*[@data-region='text']//*[@data-i][normalize-space(.)=$literal])[1]";
    }

    /**
     * Drags from one word to another.
     *
     * @When /^I highlight from "(?P<from>[^"]*)" to "(?P<to>[^"]*)" in the annotate text$/
     * @param string $from First word.
     * @param string $to Last word.
     */
    public function i_highlight_from_to(string $from, string $to): void {
        $general = behat_context_helper::get('behat_general');
        $general->i_drag_and_i_drop_it_in($this->unit($from), 'xpath_element', $this->unit($to), 'xpath_element');
    }

    /**
     * Clicks a word.
     *
     * @When /^I click on the word "(?P<text>[^"]*)" in the annotate text$/
     * @param string $text Word.
     */
    public function i_click_on_the_word(string $text): void {
        $this->execute('behat_general::i_click_on', [$this->unit($text), 'xpath_element']);
    }

    /**
     * Puts the focus on the text so that the keyboard can be used.
     *
     * @When /^I focus the annotate text$/
     */
    public function i_focus_the_text(): void {
        $this->find('css', '[data-region="text"]')->focus();
    }

    /**
     * Chooses a file from the fixtures in the import field.
     *
     * The file is created inside the browser, which may run on a machine without the fixtures.
     *
     * @When /^I choose the annotate file "(?P<name>[^"]*)"$/
     * @param string $name File name.
     */
    public function i_choose_the_file(string $name): void {
        $content = json_encode(base64_encode(file_get_contents(dirname(__DIR__) . '/fixtures/' . $name)));
        $name = json_encode($name);
        $this->execute_script("(() => {
            const field = document.querySelector('[data-region=\"file\"]');
            const transfer = new DataTransfer();
            transfer.items.add(new File([Uint8Array.from(atob($content), c => c.charCodeAt(0))], $name));
            field.files = transfer.files;
            field.dispatchEvent(new Event('change', {bubbles: true}));
        })()");
        $this->wait_for_pending_js();
    }

    /**
     * Checks how many words are highlighted.
     *
     * @Then /^"(?P<count>\d+)" words should be highlighted in the annotate text$/
     * @param int $count Expected number.
     */
    public function words_should_be_highlighted(int $count): void {
        $this->count_units('qtann-on', $count);
    }

    /**
     * Checks how many highlighted words the tag filter fades out.
     *
     * @Then /^"(?P<count>\d+)" words should be faded in the annotate text$/
     * @param int $count Expected number.
     */
    public function words_should_be_faded(int $count): void {
        $this->count_units('qtann-dim', $count);
    }

    /**
     * Checks which tag button is pressed, as the brush or the filter.
     *
     * @Then /^"(?P<label>[^"]*)" should be the pressed annotate tag$/
     * @param string $label Tag label.
     */
    public function tag_should_be_pressed(string $label): void {
        $literal = behat_context_helper::escape($label);
        $pressed = "//button[@data-action='tag'][@aria-pressed='true']";
        $this->execute('behat_general::should_exist', ["{$pressed}[contains(normalize-space(.), $literal)]", 'xpath_element']);
        $this->execute('behat_general::should_not_exist', ["({$pressed})[2]", 'xpath_element']);
    }

    /**
     * Checks that no tag button is pressed.
     *
     * @Then /^no annotate tag should be pressed$/
     */
    public function no_tag_should_be_pressed(): void {
        $this->execute('behat_general::should_not_exist', ["//button[@data-action='tag'][@aria-pressed='true']", 'xpath_element']);
    }

    /**
     * Checks how many units in the text carry a class.
     *
     * @param string $class CSS class.
     * @param int $count Expected number.
     */
    private function count_units(string $class, int $count): void {
        $units = "//*[@data-region='text']//*[@data-i][contains(concat(' ', @class, ' '), ' $class ')]";
        if ($count > 0) {
            $this->execute('behat_general::should_exist', ["($units)[$count]", 'xpath_element']);
        }
        $next = $count + 1;
        $this->execute('behat_general::should_not_exist', ["($units)[$next]", 'xpath_element']);
    }

    /**
     * Ends the session of the person, as a timeout does, while the page stays open.
     *
     * @When /^the session behind the annotate form ends$/
     */
    public function the_session_ends(): void {
        global $CFG;
        $this->getSession()->setCookie('MoodleSession' . $CFG->sessioncookie, null);
    }

    /**
     * Starts a highlight and lets go of the mouse button below the text.
     *
     * @When /^I drag from "(?P<from>[^"]*)" beyond the annotate text$/
     * @param string $from First word.
     */
    public function i_drag_beyond_the_text(string $from): void {
        $unit = $this->unit($from);
        $list = "$unit/ancestor::*[contains(concat(' ', @class, ' '), ' que ')]//*[@data-region='list']";
        $general = behat_context_helper::get('behat_general');
        $general->i_drag_and_i_drop_it_in($unit, 'xpath_element', $list, 'xpath_element');
    }
}
