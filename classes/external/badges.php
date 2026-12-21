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
 * Course badges: switch on or off, list people and award. Creating a badge (with its picture upload) stays on ajax/badges.php.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class badges extends base {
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
                'status, people or award',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'badgeid' => new external_value(
                PARAM_INT,
                'Badge id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'on' => new external_value(
                PARAM_BOOL,
                'Switch on',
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
        ]);
    }

    /**
     * Run one badge action.
     *
     * @param int|null $courseid Course id
     * @param string|null $action status, people or award
     * @param int|null $badgeid Badge id
     * @param bool|null $on Switch on
     * @param string|null $users User ids
     * @return array
     */
    public static function execute(
        $courseid = null,
        $action = null,
        $badgeid = null,
        $on = null,
        $users = '',
    ): array {
        global $CFG, $USER;
        $p = self::validate_parameters(self::execute_parameters(), [
            'courseid' => $courseid,
            'action' => $action,
            'badgeid' => $badgeid,
            'on' => $on,
            'users' => $users,
        ]);
        require_once($CFG->libdir . '/badgeslib.php');
        $course = get_course(self::need($p['courseid'], 'courseid'));
        $ctx = \context_course::instance($course->id);
        self::validate_context($ctx);
        if (empty($CFG->enablebadges) || empty($CFG->badges_allowcoursebadges)) {
            throw new \moodle_exception('badgesdisabled', 'badges');
        }
        $load = function () use ($course, $p) {
            $badge = new \badge(self::need($p['badgeid'], 'badgeid'));
            if ($badge->type != BADGE_TYPE_COURSE || $badge->courseid != $course->id) {
                throw new \invalid_parameter_exception('Badge is not in this course');
            }
            return $badge;
        };
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'status':
                require_capability('moodle/badges:configurecriteria', $ctx);
                $badge = $load();
                if ($p['on'] === null) {
                    throw new \invalid_parameter_exception('Missing parameter: on');
                }
                $on = (bool)$p['on'];
                if ($badge->is_locked()) {
                    throw new \moodle_exception('error:cannotact', 'badges');
                }
                if ($on && !$badge->has_criteria()) {
                    throw new \invalid_parameter_exception(get_string('cb_nocriteria', 'theme_lmslabs'));
                }
                $badge->set_status($on ? BADGE_STATUS_ACTIVE : BADGE_STATUS_INACTIVE);
                if ($on && !$badge->has_manual_award_criteria()) {
                    // Give it to everyone who already qualifies.
                    $badge = new \badge($badge->id);
                    $badge->review_all_criteria();
                }
                $result['message'] = get_string($on ? 'cb_on' : 'cb_off', 'theme_lmslabs', format_string($badge->name));
                break;

            case 'people':
                require_capability('moodle/badges:awardbadge', $ctx);
                $badge = $load();
                $have = [];
                foreach ($badge->get_awards() ?: [] as $a) {
                    $have[] = (int)$a->userid;
                }
                $showemail = in_array('email', \core_user\fields::get_identity_fields($ctx, false));
                $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
                $users = get_enrolled_users($ctx, '', 0, "u.id, $fields, u.email", 'u.lastname, u.firstname', 0, 0, true);
                $people = [];
                foreach ($users as $u) {
                    $people[] = ['id' => (int)$u->id, 'name' => fullname($u), 'email' => $showemail ? $u->email : '',
                        'initials' => \core_text::strtoupper(
                            \core_text::substr($u->firstname, 0, 1) .
                            \core_text::substr($u->lastname, 0, 1)
                        ),
                        'tint' => $u->id % 6, 'has' => in_array((int)$u->id, $have)];
                }
                $result['people'] = $people;
                break;

            case 'award':
                require_capability('moodle/badges:awardbadge', $ctx);
                $badge = $load();
                if (!$badge->is_active() || !$badge->has_manual_award_criteria()) {
                    throw new \invalid_parameter_exception(get_string('cb_cantaward', 'theme_lmslabs'));
                }
                $allowed = array_map('intval', array_column($badge->criteria[BADGE_CRITERIA_TYPE_MANUAL]->params, 'role'));
                $issuerrole = 0;
                foreach (get_user_roles($ctx, $USER->id) as $r) {
                    if (in_array((int)$r->roleid, $allowed)) {
                        $issuerrole = (int)$r->roleid;
                        break;
                    }
                }
                if (!$issuerrole && is_siteadmin()) {
                    $issuerrole = reset($allowed);
                }
                if (!$issuerrole) {
                    throw new \required_capability_exception($ctx, 'moodle/badges:awardbadge', 'nopermissions', '');
                }
                $enrolled = array_keys(get_enrolled_users($ctx, '', 0, 'u.id', null, 0, 0, true));
                $n = 0;
                foreach (array_filter(array_map('intval', explode(',', (string)self::need($p['users'], 'users')))) as $uid) {
                    if (
                        in_array($uid, $enrolled) &&
                            \core_badges\award_manager::process_manual_award($uid, $USER->id, $issuerrole, $badge->id)
                    ) {
                        // Issue it now, as Moodle's own award screen does.
                        badges_award_handle_manual_criteria_review(
                            (object)['crit' => $badge->criteria[BADGE_CRITERIA_TYPE_MANUAL], 'userid' => $uid]
                        );
                        $n++;
                    }
                }
                $result['message'] = get_string('cb_awarded', 'theme_lmslabs', $n);
                break;

            default:
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
