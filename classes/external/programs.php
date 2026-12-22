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
 * My courses programmes: save, delete and reorder.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class programs extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'action' => new external_value(
                PARAM_ALPHA,
                'save, delete or reorder',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'id' => new external_value(
                PARAM_INT,
                'Programme id',
                VALUE_DEFAULT,
                0,
            ),
            'data' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Programme as JSON',
                VALUE_DEFAULT,
                '',
            ),
            'ids' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Programme ids in order, as JSON',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Run one programme action.
     *
     * @param string|null $action save, delete or reorder
     * @param int|null $id Programme id
     * @param string|null $data Programme as JSON
     * @param string|null $ids Programme ids in order, as JSON
     * @return array
     */
    public static function execute(
        $action = null,
        $id = 0,
        $data = '',
        $ids = '',
    ): array {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'action' => $action,
            'id' => $id,
            'data' => $data,
            'ids' => $ids,
        ]);
        $context = \context_system::instance();
        self::validate_context($context);
        require_capability('theme/lmslabs:manageprograms', $context);
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'save':
                $data = json_decode((string)self::need($p['data'], 'data'), true);
                if (!is_array($data)) {
                    throw new \invalid_parameter_exception('Invalid data');
                }
                $result['id'] = \theme_lmslabs\local\programs::save((int)$p['id'], $data);
                break;
            case 'delete':
                \theme_lmslabs\local\programs::delete(self::need($p['id'], 'id'));
                break;
            case 'reorder':
                $ids = json_decode((string)self::need($p['ids'], 'ids'), true);
                \theme_lmslabs\local\programs::reorder(is_array($ids) ? array_map('intval', $ids) : []);
                break;
            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
