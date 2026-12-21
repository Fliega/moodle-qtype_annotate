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
 * Reusable tag presets of courses and categories.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

declare(strict_types=1);

namespace qtype_annotate\local;

use core\context;
use qtype_annotate\event\tagset_created;
use qtype_annotate\event\tagset_deleted;
use qtype_annotate\event\tagset_updated;

/**
 * Stores, lists and deletes tag presets.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tagset_manager {
    /** @var string Table name. */
    private const TABLE = 'qtype_annotate_tagsets';

    /** @var string Capability needed to change presets. */
    public const CAPABILITY = 'qtype/annotate:managetagsets';

    /** @var int Longest preset name. */
    public const MAX_NAME = 100;

    /**
     * Context presets are saved in: the course if there is one, else the category or site.
     *
     * @param context $context Context of the question.
     * @return context
     */
    public static function owner(context $context): context {
        $course = $context->get_course_context(false);
        if ($course) {
            return $course;
        }
        return $context instanceof \core\context\coursecat ? $context : \core\context\system::instance();
    }

    /**
     * Presets usable in a context: its own and those of the levels above.
     *
     * @param context $context Context of the question.
     * @return array[] Rows with the keys id, name, tags and canmanage.
     */
    public static function available(context $context): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal($context->get_parent_context_ids(true));
        $rows = [];
        foreach ($DB->get_records_select(self::TABLE, "contextid $insql", $params, 'name, id') as $record) {
            $owner = context::instance_by_id((int)$record->contextid, IGNORE_MISSING);
            $rows[] = [
                'id' => (int)$record->id,
                'name' => $record->name,
                'tags' => palette::clean(json_decode($record->tagsjson, true)),
                'canmanage' => $owner && has_capability(self::CAPABILITY, $owner),
            ];
        }
        return $rows;
    }

    /**
     * Saves a preset; one with the same name in the same context is replaced.
     *
     * @param context $context Context that owns the preset.
     * @param string $name Name.
     * @param array $tags Tag rows.
     * @return int Preset id.
     * @throws \moodle_exception When the name or the tag list is empty.
     */
    public static function save(context $context, string $name, array $tags): int {
        global $DB;
        $name = trim(\core_text::substr(trim(clean_param($name, PARAM_TEXT)), 0, self::MAX_NAME));
        $tags = palette::clean($tags);
        if ($name === '' || !$tags) {
            throw new \moodle_exception('error_tagset', 'qtype_annotate');
        }
        $record = $DB->get_record(self::TABLE, ['contextid' => $context->id, 'name' => $name], '*', IGNORE_MULTIPLE);
        $json = json_encode($tags, JSON_UNESCAPED_UNICODE);
        if ($record) {
            $DB->set_field(self::TABLE, 'tagsjson', $json, ['id' => $record->id]);
            $id = (int)$record->id;
            $event = tagset_updated::create(['objectid' => $id, 'context' => $context, 'other' => ['name' => $name]]);
        } else {
            $id = $DB->insert_record(self::TABLE, ['contextid' => $context->id, 'name' => $name, 'tagsjson' => $json]);
            $event = tagset_created::create(['objectid' => $id, 'context' => $context, 'other' => ['name' => $name]]);
        }
        $event->trigger();
        return $id;
    }

    /**
     * Context a preset belongs to.
     *
     * @param int $id Preset id.
     * @return context
     */
    public static function context_of(int $id): context {
        global $DB;
        return context::instance_by_id((int)$DB->get_field(self::TABLE, 'contextid', ['id' => $id], MUST_EXIST));
    }

    /**
     * Deletes a preset. Questions keep their own copy of the tags.
     *
     * @param int $id Preset id.
     */
    public static function delete(int $id): void {
        global $DB;
        $context = self::context_of($id);
        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        $DB->set_field('qtype_annotate_options', 'tagsetid', 0, ['tagsetid' => $id]);
        $event = tagset_deleted::create([
            'objectid' => $id,
            'context' => $context,
            'other' => ['name' => $record->name],
        ]);
        $event->add_record_snapshot(self::TABLE, $record);
        $event->trigger();
    }

    /**
     * Removes the presets of a deleted course or category.
     *
     * @param \core\event\base $event Deletion event.
     */
    public static function context_deleted(\core\event\base $event): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['contextid' => $event->contextid]);
    }
}
