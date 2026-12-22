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
 * Save one of the current user's own preferences from the Preferences page.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class prefs extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'key' => new external_value(
                PARAM_ALPHANUMEXT,
                'Preference key',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'value' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'New value',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Save the preference.
     *
     * @param string|null $key Preference key
     * @param string|null $value New value
     * @return array
     */
    public static function execute(
        $key = null,
        $value = '',
    ): array {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'key' => $key,
            'value' => $value,
        ]);
        $p['value'] = $p['value'] === null ? null : clean_param($p['value'], PARAM_TEXT);
        $context = \context_user::instance($USER->id);
        self::validate_context($context);
        self::no_guests();
        require_capability('moodle/user:editownprofile', $context);
        $key = self::need($p['key'], 'key');
        \theme_lmslabs\local\prefs::save($key, trim((string)$p['value']));
        return self::result([
            'ok' => true, 'message' => get_string('pf_saved', 'theme_lmslabs'),
            'reload' => $key === 'lang',
        ]);
    }
}
