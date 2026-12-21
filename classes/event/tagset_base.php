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
 * Shared parts of the tag preset events.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\event;

/**
 * Base of the events about tag presets.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class tagset_base extends \core\event\base {
    /** @var string Create, update or delete, as a crud letter. */
    protected const CRUD = 'u';

    #[\Override]
    protected function init() {
        $this->data['crud'] = static::CRUD;
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'qtype_annotate_tagsets';
    }

    #[\Override]
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['name'])) {
            throw new \coding_exception('The name value must be set in other.');
        }
    }

    /**
     * Presets are not part of a backup.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'qtype_annotate_tagsets', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Nothing in other needs mapping.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
