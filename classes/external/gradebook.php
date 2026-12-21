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

/**
 * Gradebook: save one mark, or the current user's colour and display choices.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gradebook extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'colours' => new external_value(
                PARAM_BOOL,
                'Save display choices instead of a mark',
                VALUE_DEFAULT,
                false,
            ),
            'pass' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW checked against #rrggbb in execute().
                'Pass colour (#rrggbb)',
                VALUE_DEFAULT,
                '',
            ),
            'fail' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW checked against #rrggbb in execute().
                'Not yet competent colour (#rrggbb)',
                VALUE_DEFAULT,
                '',
            ),
            'scheme' => new external_value(
                PARAM_ALPHA,
                'Display scheme',
                VALUE_DEFAULT,
                '',
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'itemid' => new external_value(
                PARAM_INT,
                'Grade item id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'userid' => new external_value(
                PARAM_INT,
                'Learner id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'value' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'New mark',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Save a mark or the display choices.
     *
     * @param bool|null $colours Save display choices instead of a mark
     * @param string|null $pass Pass colour
     * @param string|null $fail Not yet competent colour
     * @param string|null $scheme Display scheme
     * @param int|null $courseid Course id
     * @param int|null $itemid Grade item id
     * @param int|null $userid Learner id
     * @param string|null $value New mark
     * @return array
     */
    public static function execute(
        $colours = false,
        $pass = '',
        $fail = '',
        $scheme = '',
        $courseid = null,
        $itemid = null,
        $userid = null,
        $value = '',
    ): array {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'colours' => $colours,
            'pass' => $pass,
            'fail' => $fail,
            'scheme' => $scheme,
            'courseid' => $courseid,
            'itemid' => $itemid,
            'userid' => $userid,
            'value' => $value,
        ]);
        $p['value'] = $p['value'] === null ? null : clean_param($p['value'], PARAM_TEXT);
        if ($p['colours']) {
            // Per-user pass / not-yet-competent colours.
            self::validate_context(\context_user::instance($USER->id));
            self::no_guests();
            foreach (['pass' => $p['pass'], 'fail' => $p['fail']] as $k => $v) {
                $v = ltrim(trim((string)$v), '#');
                set_user_preference('theme_lmslabs_gb_' . $k, preg_match('/^[0-9a-fA-F]{6}$/', $v) ? '#' . strtolower($v) : null);
            }
            if (in_array($p['scheme'], ['marks', 'snys', 'pct', 'grade', 'points'], true)) {
                set_user_preference('theme_lmslabs_gb_scheme', $p['scheme']);
            }
            return self::result(['ok' => true]);
        }
        $course = get_course(self::need($p['courseid'], 'courseid'));
        $context = \context_course::instance($course->id);
        self::validate_context($context);
        require_capability('moodle/grade:edit', $context);
        try {
            $result = ['ok' => true] + \theme_lmslabs\local\gradebook::save(
                $course,
                self::need($p['itemid'], 'itemid'),
                self::need($p['userid'], 'userid'),
                (string)$p['value']
            );
            $result['message'] = get_string('gb_saved', 'theme_lmslabs');
        } catch (\moodle_exception $e) {
            $result = ['error' => $e->getMessage()];
        }
        return self::result($result);
    }
}
