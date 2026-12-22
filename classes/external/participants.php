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
 * Course participants page: search, enrol, unenrol, message and group.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class participants extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(
                PARAM_INT,
                'Course id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'action' => new external_value(
                PARAM_ALPHA,
                'search, enrol, unenrol, message or group',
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
            'q' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Search',
                VALUE_DEFAULT,
                '',
            ),
            'roleid' => new external_value(
                PARAM_INT,
                'Role id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'paste' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Pasted emails or usernames',
                VALUE_DEFAULT,
                '',
            ),
            'text' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Message',
                VALUE_DEFAULT,
                '',
            ),
            'groupid' => new external_value(
                PARAM_INT,
                'Group id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
        ]);
    }

    /**
     * Run one participants action.
     *
     * @param int|null $courseid Course id
     * @param string|null $action search, enrol, unenrol, message or group
     * @param string|null $users User ids
     * @param string|null $q Search
     * @param int|null $roleid Role id
     * @param string|null $paste Pasted emails or usernames
     * @param string|null $text Message
     * @param int|null $groupid Group id
     * @return array
     */
    public static function execute(
        $courseid = null,
        $action = null,
        $users = '',
        $q = '',
        $roleid = null,
        $paste = '',
        $text = '',
        $groupid = null,
    ): array {
        global $CFG, $DB, $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'action' => $action,
            'users' => $users,
            'q' => $q,
            'roleid' => $roleid,
            'paste' => $paste,
            'text' => $text,
            'groupid' => $groupid,
        ]);
        $p['q'] = $p['q'] === null ? null : clean_param($p['q'], PARAM_TEXT);
        $p['paste'] = $p['paste'] === null ? null : clean_param($p['paste'], PARAM_TEXT);
        $p['text'] = $p['text'] === null ? null : clean_param($p['text'], PARAM_TEXT);
        require_once($CFG->libdir . '/enrollib.php');
        require_once($CFG->dirroot . '/group/lib.php');
        require_once($CFG->dirroot . '/message/lib.php');
        $course = get_course(self::need($p['courseid'], 'courseid'));
        $ctx = \context_course::instance($course->id);
        self::validate_context($ctx);
        require_capability('moodle/course:viewparticipants', $ctx);
        $ids = array_values(array_filter(array_map('intval', explode(',', (string)$p['users']))));
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'search':
                require_capability('enrol/manual:enrol', $ctx);
                $result['people'] = \theme_lmslabs\local\participants::search($course, (string)$p['q']);
                break;

            case 'enrol':
                require_capability('enrol/manual:enrol', $ctx);
                $roleid = (int)self::need($p['roleid'], 'roleid');
                if (!array_key_exists($roleid, get_assignable_roles($ctx))) {
                    throw new \invalid_parameter_exception('Role not allowed');
                }
                // Emails or usernames pasted in are resolved too.
                $missing = [];
                $pasted = preg_split('/[\s,;]+/', \core_text::strtolower(trim((string)$p['paste'])));
                foreach (array_filter(array_map('trim', $pasted)) as $t) {
                    $id = $DB->get_field_select(
                        'user',
                        'id',
                        'deleted = 0 AND mnethostid = :h AND (LOWER(email) = :e OR LOWER(username) = :u)',
                        ['h' => $CFG->mnet_localhost_id, 'e' => $t, 'u' => $t],
                        IGNORE_MULTIPLE
                    );
                    if ($id) {
                        $ids[] = (int)$id;
                    } else {
                        $missing[] = $t;
                    }
                }
                $manual = enrol_get_plugin('manual');
                $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
                if (!$instance) {
                    $instance = $DB->get_record('enrol', ['id' => $manual->add_default_instance($course)]);
                }
                $done = 0;
                foreach (array_unique($ids) as $uid) {
                    if ($uid == $CFG->siteguest) {
                        continue;
                    }
                    if (!is_enrolled($ctx, $uid, '', false)) {
                        $done++;
                    }
                    $manual->enrol_user($instance, $uid, $roleid);
                }
                $result['message'] = get_string('pt_enrolled', 'theme_lmslabs', $done) .
                    ($missing ? ' ' . get_string('ch_missing', 'theme_lmslabs', s(implode(', ', array_slice($missing, 0, 8)))) :
                    '');
                break;

            case 'unenrol':
                // Only manual enrolments are removed; other methods (cohort sync, self) are left alone.
                require_capability('enrol/manual:unenrol', $ctx);
                $manual = enrol_get_plugin('manual');
                $done = 0;
                foreach ($DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => 'manual']) as $instance) {
                    foreach ($ids as $uid) {
                        if ($uid == $USER->id) {
                            continue;
                        }
                        if ($DB->record_exists('user_enrolments', ['enrolid' => $instance->id, 'userid' => $uid])) {
                            $manual->unenrol_user($instance, $uid);
                            $done++;
                        }
                    }
                }
                $result['message'] = get_string('pt_removed', 'theme_lmslabs', $done);
                break;

            case 'message':
                require_capability('moodle/course:bulkmessaging', $ctx);
                require_capability('moodle/site:sendmessage', \context_system::instance());
                $text = trim((string)$p['text']);
                if ($text === '') {
                    throw new \invalid_parameter_exception('Empty message');
                }
                $done = 0;
                foreach ($ids as $uid) {
                    if ($uid == $USER->id || !is_enrolled($ctx, $uid, '', false) || !($to = \core_user::get_user($uid))) {
                        continue;
                    }
                    // Each person's own messaging privacy settings still apply.
                    if (!\core_message\api::can_send_message($to->id, $USER->id)) {
                        continue;
                    }
                    message_post_message($USER, $to, $text, FORMAT_PLAIN);
                    $done++;
                }
                $result['message'] = get_string('bk_messaged', 'theme_lmslabs', $done);
                break;

            case 'group':
                require_capability('moodle/course:managegroups', $ctx);
                $groupid = (int)self::need($p['groupid'], 'groupid');
                $group = $DB->get_record('groups', ['id' => $groupid, 'courseid' => $course->id], '*', MUST_EXIST);
                $done = 0;
                foreach ($ids as $uid) {
                    if (is_enrolled($ctx, $uid, '', false) && groups_add_member($group, $uid)) {
                        $done++;
                    }
                }
                $result['message'] = get_string(
                    'pt_grouped',
                    'theme_lmslabs',
                    ['n' => $done, 'group' => format_string($group->name, true, ['context' => $ctx])]
                );
                break;

            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
