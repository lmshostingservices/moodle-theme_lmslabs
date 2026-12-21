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
use theme_lmslabs\local\overrides as overridelist;

/**
 * Assignment and quiz overrides page: people list, save and remove.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class overrides extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(
                PARAM_INT,
                'Course module id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'action' => new external_value(
                PARAM_ALPHA,
                'people, save or delete',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'users' => new external_value(
                PARAM_SEQUENCE,
                'User ids',
                VALUE_DEFAULT,
                '',
            ),
            'groupid' => new external_value(
                PARAM_INT,
                'Group id',
                VALUE_DEFAULT,
                0,
            ),
            'ids' => new external_value(
                PARAM_SEQUENCE,
                'Override ids',
                VALUE_DEFAULT,
                '',
            ),
            'timeopen' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'timeopen',
                VALUE_DEFAULT,
                '',
            ),
            'timeclose' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'timeclose',
                VALUE_DEFAULT,
                '',
            ),
            'timelimit' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'timelimit',
                VALUE_DEFAULT,
                '',
            ),
            'attempts' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'attempts',
                VALUE_DEFAULT,
                '',
            ),
            'password' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'password',
                VALUE_DEFAULT,
                '',
            ),
            'duedate' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'duedate',
                VALUE_DEFAULT,
                '',
            ),
            'cutoffdate' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'cutoffdate',
                VALUE_DEFAULT,
                '',
            ),
            'allowsubmissionsfromdate' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'allowsubmissionsfromdate',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Run one overrides action.
     *
     * @param int|null $cmid Course module id
     * @param string|null $action people, save or delete
     * @param string|null $users User ids
     * @param int|null $groupid Group id
     * @param string|null $ids Override ids
     * @param string|null $timeopen timeopen
     * @param string|null $timeclose timeclose
     * @param string|null $timelimit timelimit
     * @param string|null $attempts attempts
     * @param string|null $password password
     * @param string|null $duedate duedate
     * @param string|null $cutoffdate cutoffdate
     * @param string|null $allowsubmissionsfromdate allowsubmissionsfromdate
     * @return array
     */
    public static function execute(
        $cmid = null,
        $action = null,
        $users = '',
        $groupid = 0,
        $ids = '',
        $timeopen = '',
        $timeclose = '',
        $timelimit = '',
        $attempts = '',
        $password = '',
        $duedate = '',
        $cutoffdate = '',
        $allowsubmissionsfromdate = '',
    ): array {
        global $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'action' => $action,
            'users' => $users,
            'groupid' => $groupid,
            'ids' => $ids,
            'timeopen' => $timeopen,
            'timeclose' => $timeclose,
            'timelimit' => $timelimit,
            'attempts' => $attempts,
            'password' => $password,
            'duedate' => $duedate,
            'cutoffdate' => $cutoffdate,
            'allowsubmissionsfromdate' => $allowsubmissionsfromdate,
        ]);
        $p['timeopen'] = $p['timeopen'] === null ? null : clean_param($p['timeopen'], PARAM_TEXT);
        $p['timeclose'] = $p['timeclose'] === null ? null : clean_param($p['timeclose'], PARAM_TEXT);
        $p['timelimit'] = $p['timelimit'] === null ? null : clean_param($p['timelimit'], PARAM_TEXT);
        $p['attempts'] = $p['attempts'] === null ? null : clean_param($p['attempts'], PARAM_TEXT);
        $p['password'] = $p['password'] === null ? null : clean_param($p['password'], PARAM_TEXT);
        $p['duedate'] = $p['duedate'] === null ? null : clean_param($p['duedate'], PARAM_TEXT);
        $p['cutoffdate'] = $p['cutoffdate'] === null ? null : clean_param($p['cutoffdate'], PARAM_TEXT);
        $p['allowsubmissionsfromdate'] = $p['allowsubmissionsfromdate'] === null ? null
            : clean_param($p['allowsubmissionsfromdate'], PARAM_TEXT);
        [$course, $cm] = get_course_and_cm_from_cmid(self::need($p['cmid'], 'cmid'));
        self::validate_context($cm->context);
        if (!in_array($cm->modname, ['assign', 'quiz'])) {
            throw new \invalid_parameter_exception('Not an assignment or quiz');
        }
        require_capability('mod/' . $cm->modname . ':manageoverrides', $cm->context);
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'people':
                $showemail = in_array('email', \core_user\fields::get_identity_fields($cm->context, false));
                $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
                $mygroups = null;
                $separate = groups_get_activity_groupmode($cm, $course) == SEPARATEGROUPS;
                if ($separate && !has_capability('moodle/site:accessallgroups', $cm->context)) {
                    $mygroups = array_keys(groups_get_all_groups($course->id, $USER->id));
                }
                $users = get_enrolled_users($cm->context, '', 0, "u.id, $fields, u.email", 'u.lastname, u.firstname', 0, 0, true);
                $result['people'] = [];
                foreach (array_slice($users, 0, 500, true) as $u) {
                    if (
                        !has_capability('mod/' . $cm->modname . ':view', $cm->context, $u) ||
                            has_capability('mod/' . $cm->modname . ':manageoverrides', $cm->context, $u)
                    ) {
                        continue;
                    }
                    if ($mygroups !== null && !array_intersect($mygroups, array_keys(groups_get_all_groups($course->id, $u->id)))) {
                        continue;
                    }
                    $result['people'][] = ['id' => (int)$u->id, 'name' => fullname($u), 'email' => $showemail ? $u->email : '',
                        'initials' => \core_text::strtoupper(
                            \core_text::substr($u->firstname, 0, 1) .
                            \core_text::substr($u->lastname, 0, 1)
                        ), 'tint' => $u->id % 6];
                }
                $result['groups'] = [];
                foreach (groups_get_all_groups($course->id) as $g) {
                    if ($mygroups === null || in_array($g->id, $mygroups)) {
                        $name = format_string($g->name, true, ['context' => $cm->context]);
                        $result['groups'][] = ['id' => (int)$g->id, 'name' => $name];
                    }
                }
                break;

            case 'save':
                $values = [];
                foreach (overridelist::fields($cm->modname) as $f) {
                    $raw = trim((string)($p[$f] ?? ''));
                    if ($raw === '') {
                        continue;
                    }
                    if (in_array($f, ['timeopen', 'timeclose', 'duedate', 'cutoffdate', 'allowsubmissionsfromdate'])) {
                        $ts = overridelist::stamp($raw);
                        if ($ts === null) {
                            throw new \invalid_parameter_exception(get_string('ov_baddate', 'theme_lmslabs'));
                        }
                        $values[$f] = $ts;
                    } else if ($f === 'timelimit') {
                        $values[$f] = max(0, (int)$raw) * 60;
                    } else if ($f === 'attempts') {
                        $values[$f] = max(0, (int)$raw);
                    } else {
                        $values[$f] = $raw;
                    }
                }
                $userids = array_values(array_filter(array_map('intval', explode(',', (string)$p['users']))));
                $groupid = (int)$p['groupid'];
                if (!$userids && !$groupid) {
                    throw new \invalid_parameter_exception(get_string('ov_nobody', 'theme_lmslabs'));
                }
                $n = overridelist::save($cm, $userids, $groupid, $values);
                $result['message'] = get_string('ov_saved', 'theme_lmslabs', $n);
                break;

            case 'delete':
                $ids = array_values(array_filter(array_map('intval', explode(',', (string)self::need($p['ids'], 'ids')))));
                overridelist::delete($cm, $ids);
                $result['message'] = get_string('ov_removed', 'theme_lmslabs', count($ids));
                break;

            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
