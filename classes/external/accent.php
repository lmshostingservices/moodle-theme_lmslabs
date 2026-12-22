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
 * Change the site colour from the top bar colour picker.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class accent extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'hex' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Colour as #rrggbb',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
        ]);
    }

    /**
     * Save the colour and return its CSS.
     *
     * @param string|null $hex Colour as #rrggbb
     * @return array
     */
    public static function execute(
        $hex = null,
    ): array {
        global $CFG;
        $p = self::validate_parameters(self::execute_parameters(), [
            'hex' => $hex,
        ]);
        $p['hex'] = $p['hex'] === null ? null : clean_param($p['hex'], PARAM_TEXT);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('theme/lmslabs:managebrand', $context);
        require_once($CFG->dirroot . '/theme/lmslabs/lib.php');
        $hex = theme_lmslabs_clean_hex(trim((string)self::need($p['hex'], 'hex')));
        if ($hex === null) {
            throw new \invalid_parameter_exception('Invalid colour');
        }
        $old = get_config('theme_lmslabs', 'brandcolor');
        set_config('brandcolor', $hex, 'theme_lmslabs');
        add_to_config_log('brandcolor', $old, $hex, 'theme_lmslabs');
        return self::result(['ok' => true, 'hex' => $hex, 'css' => theme_lmslabs_accent_css($hex)]);
    }
}
