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

declare(strict_types=1);

namespace qtype_annotate\event;

/**
 * The report of missed flaws was viewed for a quiz.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class report_viewed extends \core\event\base {
    #[\Override]
    protected function init() {
        $this->data['crud'] = 'r';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
    }

    #[\Override]
    public static function get_name() {
        return get_string('event_reportviewed', 'qtype_annotate');
    }

    #[\Override]
    public function get_description() {
        return "The user with id '$this->userid' viewed the missed flaws report for the quiz with "
            . "course module id '$this->contextinstanceid'.";
    }

    #[\Override]
    public function get_url() {
        $params = ['id' => $this->courseid, 'cmid' => $this->contextinstanceid];
        return new \moodle_url('/question/type/annotate/report.php', $params);
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel !== CONTEXT_MODULE) {
            throw new \coding_exception('The context level must be CONTEXT_MODULE.');
        }
        if (!isset($this->other['groupid'])) {
            throw new \coding_exception('The groupid value must be set in other.');
        }
    }

    /**
     * How to map the values in other when restoring logs.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['groupid' => ['db' => 'groups', 'restore' => 'group']];
    }
}
