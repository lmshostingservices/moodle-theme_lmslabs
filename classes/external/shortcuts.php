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

namespace theme_lmslabs\external;

use core_external\external_function_parameters;
use core_external\external_value;
use core_external\external_multiple_structure;
use theme_lmslabs\local\nav;
use theme_lmslabs\local\shortcuts as shortcutlist;

/**
 * Top bar shortcuts: load the picker, save or reset.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shortcuts extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'action' => new external_value(
                PARAM_ALPHA,
                'picker, save or reset',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course the page belongs to',
                VALUE_DEFAULT,
                0,
            ),
            'target' => new external_value(
                PARAM_ALPHA,
                'me, teacher or student',
                VALUE_DEFAULT,
                'me',
            ),
            'k' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Shortcut keys'),
                'Shortcut keys',
                VALUE_DEFAULT,
                []
            ),
            'i' => new external_multiple_structure(
                new external_value(PARAM_ALPHANUMEXT, 'Shortcut icons'),
                'Shortcut icons',
                VALUE_DEFAULT,
                []
            ),
            't' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Shortcut tooltips'),
                'Shortcut tooltips',
                VALUE_DEFAULT,
                []
            ),
        ]);
    }

    /**
     * Run one shortcuts action.
     *
     * @param string|null $action picker, save or reset
     * @param int|null $courseid Course the page belongs to
     * @param string|null $target me, teacher or student
     * @param array $k Shortcut keys
     * @param array $i Shortcut icons
     * @param array $t Shortcut tooltips
     * @return array
     */
    public static function execute(
        $action = null,
        $courseid = 0,
        $target = 'me',
        $k = [],
        $i = [],
        $t = [],
    ): array {
        global $PAGE;
        $p = self::validate_parameters(self::execute_parameters(), [
            'action' => $action,
            'courseid' => $courseid,
            'target' => $target,
            'k' => $k,
            'i' => $i,
            't' => $t,
        ]);
        $p['t'] = array_map(function ($v) {
            return clean_param($v, PARAM_TEXT);
        }, $p['t']);
        $courseid = (int)$p['courseid'];
        if ($courseid && $courseid != SITEID) {
            $course = get_course($courseid);
            self::validate_context(\context_course::instance($course->id));
            $PAGE->set_url(new \moodle_url('/course/view.php', ['id' => $course->id]));
        } else {
            self::validate_context(\context_system::instance());
            $PAGE->set_url(new \moodle_url('/my/'));
        }
        self::no_guests();
        $action = self::need($p['action'], 'action');
        if ($action === 'save' || $action === 'reset') {
            $target = in_array($p['target'], ['me', 'teacher', 'student'], true) ? $p['target'] : 'me';
            if ($target !== 'me') {
                require_capability('theme/lmslabs:manageshortcuts', \context_system::instance());
            }
            if ($action === 'reset') {
                shortcutlist::reset();
            } else {
                shortcutlist::save($p['k'], $p['i'], $p['t'], (new nav($PAGE))->catalogue(), $target);
            }
            $message = $action === 'reset' ? 'sc_resetdone' : ($target === 'me' ? 'sc_saved' : 'sc_defaultsaved_' . $target);
            return self::result(['ok' => true, 'message' => get_string($message, 'theme_lmslabs')] + shortcutlist::picker($PAGE));
        }
        return self::result(['ok' => true] + shortcutlist::picker($PAGE));
    }
}
