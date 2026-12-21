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
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../lib/behat/behat_base.php');

/**
 * Steps for working with the text of annotate questions.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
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
        $this->execute('behat_general::should_exist', ["(//*[@data-i][contains(@class, 'qtann-on')])[$count]", 'xpath_element']);
        $next = $count + 1;
        $this->execute('behat_general::should_not_exist', ["(//*[@data-i][contains(@class, 'qtann-on')])[$next]", 'xpath_element']);
    }
}
