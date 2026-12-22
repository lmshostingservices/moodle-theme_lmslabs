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
 * Messages page: the contact panel, the courses you may message, and messaging a whole course.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class messages extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'action' => new external_value(
                PARAM_ALPHA,
                'person, courses or broadcast',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'userid' => new external_value(
                PARAM_INT,
                'Contact id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'text' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Message',
                VALUE_DEFAULT,
                '',
            ),
        ]);
    }

    /**
     * Run one messages action.
     *
     * @param string|null $action person, courses or broadcast
     * @param int|null $userid Contact id
     * @param int|null $courseid Course id
     * @param string|null $text Message
     * @return array
     */
    public static function execute(
        $action = null,
        $userid = null,
        $courseid = null,
        $text = '',
    ): array {
        global $CFG, $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'action' => $action,
            'userid' => $userid,
            'courseid' => $courseid,
            'text' => $text,
        ]);
        $p['text'] = $p['text'] === null ? null : clean_param($p['text'], PARAM_TEXT);
        require_once($CFG->dirroot . '/message/lib.php');
        require_once($CFG->dirroot . '/user/lib.php');
        require_once($CFG->libdir . '/completionlib.php');
        self::validate_context(\context_user::instance($USER->id));
        self::no_guests();
        if (empty($CFG->messaging)) {
            throw new \moodle_exception('disabled', 'message');
        }
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'person':
                $result['person'] = self::person((int)self::need($p['userid'], 'userid'));
                break;

            case 'courses':
                // Courses where the viewer may message everyone at once.
                $out = [];
                foreach (enrol_get_all_users_courses($USER->id, true) as $course) {
                    $ctx = \context_course::instance($course->id);
                    if (has_capability('moodle/course:bulkmessaging', $ctx)) {
                        $out[] = ['id' => $course->id, 'name' => format_string($course->fullname, true, ['context' => $ctx]),
                            'learners' => count_enrolled_users($ctx, 'mod/assign:submit', 0, true)];
                    }
                }
                $result['courses'] = $out;
                break;

            case 'broadcast':
                // One message to every active learner in a course, each as their own private conversation.
                $ctx = \context_course::instance(self::need($p['courseid'], 'courseid'));
                require_capability('moodle/course:bulkmessaging', $ctx);
                require_capability('moodle/site:sendmessage', \context_system::instance());
                $text = trim((string)$p['text']);
                if ($text === '') {
                    throw new \invalid_parameter_exception('Empty message');
                }
                $sent = 0;
                foreach (get_enrolled_users($ctx, 'mod/assign:submit', 0, 'u.*', null, 0, 0, true) as $to) {
                    if ($to->id == $USER->id || $to->suspended || !\core_message\api::can_send_message($to->id, $USER->id)) {
                        continue;
                    }
                    if (message_post_message($USER, $to, $text, FORMAT_PLAIN)) {
                        $sent++;
                    }
                }
                $result['sent'] = $sent;
                $result['message'] = get_string('msg_broadcastsent', 'theme_lmslabs', $sent);
                break;

            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }

    /**
     * The contact panel: what the viewer may see of this person, following Moodle's profile rules.
     *
     * @param int $userid
     * @return array
     */
    protected static function person(int $userid): array {
        global $CFG, $USER;
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $self = $userid == $USER->id;
        if (!$self && (!user_can_view_profile($user) || $user->deleted)) {
            // Only the name, which the conversation already shows.
            return ['id' => (int)$user->id, 'name' => fullname($user), 'email' => '', 'lastaccess' => '',
                'profileurl' => '', 'courses' => []];
        }
        $syscontext = \context_system::instance();
        $hidden = array_filter(array_map('trim', explode(',', (string)($CFG->hiddenuserfields ?? ''))));
        $viewhidden = has_capability('moodle/user:viewhiddendetails', \context_user::instance($user->id));
        $mine = enrol_get_all_users_courses($USER->id, true);
        $theirs = enrol_get_all_users_courses($userid, true);
        $courses = [];
        if ($self || $viewhidden || !in_array('mycourses', $hidden)) {
            foreach (array_intersect_key($theirs, $mine) as $course) {
                $ctx = \context_course::instance($course->id);
                $row = [
                    'id' => $course->id,
                    'name' => format_string($course->fullname, true, ['context' => $ctx]),
                    'url' => (new \moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                    'progress' => null,
                ];
                if (has_capability('moodle/grade:viewall', $ctx) || $self) {
                    $pct = \core_completion\progress::get_course_progress_percentage($course, $userid);
                    $row['progress'] = $pct === null ? null : (int)round($pct);
                    $gradesurl = new \moodle_url('/grade/report/user/index.php', ['id' => $course->id, 'userid' => $userid]);
                    $row['gradesurl'] = $gradesurl->out(false);
                }
                $roles = get_user_roles($ctx, $userid, false);
                $row['role'] = $roles ? role_get_name(reset($roles), $ctx) : '';
                $courses[] = $row;
            }
        }
        $canviewemail = $self || in_array('email', \core_user\fields::get_identity_fields($syscontext, false))
            || $user->maildisplay == 1;
        $showlast = $self || $viewhidden || !in_array('lastaccess', $hidden);
        return [
            'id' => (int)$user->id,
            'name' => fullname($user),
            'email' => $canviewemail ? $user->email : '',
            'lastaccess' => !$showlast ? '' : ($user->lastaccess
                ? \theme_lmslabs\local\participants::ago((int)$user->lastaccess)
                : get_string('never')),
            'profileurl' => (new \moodle_url('/user/profile.php', ['id' => $user->id]))->out(false),
            'courses' => $courses,
        ];
    }
}
