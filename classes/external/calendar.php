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
 * Calendar page: list events, add and delete personal events, reminders switch.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class calendar extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'action' => new external_value(
                PARAM_ALPHA,
                'events, create, delete or reminders',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'from' => new external_value(
                PARAM_INT,
                'Start of range',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'to' => new external_value(
                PARAM_INT,
                'End of range',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'name' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Event name',
                VALUE_DEFAULT,
                '',
            ),
            'start' => new external_value(
                PARAM_INT,
                'Event start',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'duration' => new external_value(
                PARAM_INT,
                'Event length in seconds',
                VALUE_DEFAULT,
                0,
            ),
            'description' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Event description',
                VALUE_DEFAULT,
                '',
            ),
            'id' => new external_value(
                PARAM_INT,
                'Event id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'on' => new external_value(
                PARAM_BOOL,
                'Reminders on',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
        ]);
    }

    /**
     * Run one calendar action.
     *
     * @param string|null $action events, create, delete or reminders
     * @param int|null $from Start of range
     * @param int|null $to End of range
     * @param string|null $name Event name
     * @param int|null $start Event start
     * @param int|null $duration Event length in seconds
     * @param string|null $description Event description
     * @param int|null $id Event id
     * @param bool|null $on Reminders on
     * @return array
     */
    public static function execute(
        $action = null,
        $from = null,
        $to = null,
        $name = '',
        $start = null,
        $duration = 0,
        $description = '',
        $id = null,
        $on = null,
    ): array {
        global $CFG, $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'action' => $action,
            'from' => $from,
            'to' => $to,
            'name' => $name,
            'start' => $start,
            'duration' => $duration,
            'description' => $description,
            'id' => $id,
            'on' => $on,
        ]);
        $p['name'] = $p['name'] === null ? null : clean_param($p['name'], PARAM_TEXT);
        $p['description'] = $p['description'] === null ? null : clean_param($p['description'], PARAM_TEXT);
        require_once($CFG->dirroot . '/calendar/lib.php');
        self::validate_context(\context_user::instance($USER->id));
        self::no_guests();
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'events':
                $from = (int)self::need($p['from'], 'from');
                $to = (int)self::need($p['to'], 'to');
                if ($to - $from > 120 * DAYSECS) {
                    $to = $from + 120 * DAYSECS;
                }
                $result['events'] = \theme_lmslabs\local\calendar::events($from, $to);
                break;

            case 'create':
                // A personal event, only ever visible to its owner.
                require_capability('moodle/calendar:manageownentries', \context_system::instance());
                $name = trim((string)$p['name']);
                if ($name === '') {
                    throw new \invalid_parameter_exception('Name required');
                }
                $event = \calendar_event::create(
                    (object)[
                        'name' => $name,
                        'description' => trim((string)$p['description']),
                        'format' => FORMAT_PLAIN,
                        'eventtype' => 'user',
                        'userid' => $USER->id,
                        'courseid' => 0,
                        'groupid' => 0,
                        'timestart' => (int)self::need($p['start'], 'start'),
                        'timeduration' => max(0, (int)$p['duration']),
                        'visible' => 1,
                    ],
                    false
                );
                $result['id'] = $event->id;
                $result['message'] = get_string('cal_created', 'theme_lmslabs');
                break;

            case 'delete':
                $event = \calendar_event::load(self::need($p['id'], 'id'));
                if ($event->eventtype !== 'user' || $event->userid != $USER->id) {
                    throw new \required_capability_exception(
                        \context_system::instance(),
                        'moodle/calendar:manageownentries',
                        'nopermissions',
                        ''
                    );
                }
                $event->delete();
                $result['message'] = get_string('cal_deleted', 'theme_lmslabs');
                break;

            case 'reminders':
                if ($p['on'] === null) {
                    throw new \invalid_parameter_exception('Missing parameter: on');
                }
                set_user_preference('theme_lmslabs_reminders', $p['on'] ? 1 : 0);
                $result['message'] = get_string($p['on'] ? 'cal_reminders_on' : 'cal_reminders_off', 'theme_lmslabs');
                break;

            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
