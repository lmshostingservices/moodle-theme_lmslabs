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
 * Group and cohort members: list, add and remove.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class members extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'type' => new external_value(
                PARAM_ALPHA,
                'group or cohort',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'id' => new external_value(
                PARAM_INT,
                'Group or cohort id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'action' => new external_value(
                PARAM_ALPHA,
                'list, add or remove',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'q' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Search',
                VALUE_DEFAULT,
                '',
            ),
            'which' => new external_value(
                PARAM_ALPHA,
                'members, candidates or both',
                VALUE_DEFAULT,
                'both',
            ),
            'users' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'User ids as JSON',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Run one members action.
     *
     * @param string|null $type group or cohort
     * @param int|null $id Group or cohort id
     * @param string|null $action list, add or remove
     * @param string|null $q Search
     * @param string|null $which members, candidates or both
     * @param string|null $users User ids as JSON
     * @return array
     */
    public static function execute(
        $type = null,
        $id = null,
        $action = null,
        $q = '',
        $which = 'both',
        $users = '',
    ): array {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'type' => $type,
            'id' => $id,
            'action' => $action,
            'q' => $q,
            'which' => $which,
            'users' => $users,
        ]);
        $p['q'] = $p['q'] === null ? null : clean_param($p['q'], PARAM_TEXT);
        self::validate_context(\context_system::instance());
        // The members class checks managegroups or cohort:assign in the group's or cohort's own context.
        $members = new \theme_lmslabs\local\members(self::need($p['type'], 'type'), self::need($p['id'], 'id'));
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'list':
                $q = (string)$p['q'];
                $which = $p['which'];
                if ($which !== 'candidates') {
                    $result['members'] = $members->members($which === 'both' ? '' : $q);
                }
                if ($which !== 'members') {
                    $result['candidates'] = $members->candidates($which === 'both' ? '' : $q);
                }
                break;
            case 'add':
                $ids = json_decode((string)self::need($p['users'], 'users'), true);
                $result['count'] = $members->add(is_array($ids) ? array_map('intval', $ids) : []);
                break;
            case 'remove':
                $ids = json_decode((string)self::need($p['users'], 'users'), true);
                $result['count'] = $members->remove(is_array($ids) ? array_map('intval', $ids) : []);
                break;
            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
