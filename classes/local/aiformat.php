<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_lmslabs\local;

/**
 * Every course uses the LMS Labs AI course format, with its player course index switched on.
 *
 * Runs on install/upgrade, when the setting is switched on, when an admin logs in after the format was
 * installed later, and for each new course (created, uploaded or restored).
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class aiformat {
    /** The format component name. */
    const FORMAT = 'aicourse';

    /**
     * Whether the administrator chose the AI course format for new courses. Off unless switched on.
     *
     * @return bool
     */
    public static function enabled(): bool {
        return (int)get_config('theme_lmslabs', 'useaiformat') === 1 && self::installed();
    }

    /**
     * Whether format_aicourse is installed and enabled.
     *
     * @return bool
     */
    public static function installed(): bool {
        $formats = \core_plugin_manager::instance()->get_enabled_plugins('format');
        return isset($formats[self::FORMAT]) || (bool)\core_component::get_component_directory('format_' . self::FORMAT)
            && !get_config('format_' . self::FORMAT, 'disabled');
    }

    /**
     * Make the AI course format the default for new courses. Existing courses are not touched.
     */
    public static function set_default(): void {
        if (!self::enabled()) {
            return;
        }
        set_config('format', self::FORMAT, 'moodlecourse');
        set_config('defaultplayerindex', 1, 'format_' . self::FORMAT);
    }

    /**
     * Courses that are not on the AI course format yet.
     *
     * @return int
     */
    public static function count_other(): int {
        global $DB;
        return $DB->count_records_select('course', 'id <> :site AND format <> :f', ['site' => SITEID, 'f' => self::FORMAT]);
    }

    /**
     * Move every existing course onto the AI course format. Only run when an administrator confirms it.
     *
     * Uses the course API (update_course), so events, caches and format options are handled by Moodle.
     *
     * @return int number of courses moved
     */
    public static function convert_existing(): int {
        global $DB, $CFG;
        if (!self::enabled()) {
            return 0;
        }
        require_once($CFG->dirroot . '/course/lib.php');
        $moved = 0;
        $ids = $DB->get_fieldset_select('course', 'id', 'id <> :site AND format <> :f', ['site' => SITEID, 'f' => self::FORMAT]);
        foreach ($ids as $id) {
            update_course((object)['id' => (int)$id, 'format' => self::FORMAT]);
            $moved++;
        }
        return $moved;
    }

    /**
     * Setting callback: switching it on only changes the default for new courses.
     */
    public static function setting_updated(): void {
        self::set_default();
    }
}
