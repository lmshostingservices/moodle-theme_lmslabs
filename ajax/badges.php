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

/**
 * Create a course badge. This takes the badge picture as a file upload, so it stays a form post;
 * switching badges on or off, listing people and awarding use the theme_lmslabs_badges web service.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/badgeslib.php');
require_once($CFG->libdir . '/filelib.php');

$course = get_course(required_param('courseid', PARAM_INT));
require_login($course, false);
require_sesskey();
$ctx = context_course::instance($course->id);
$PAGE->set_context($ctx);
if (empty($CFG->enablebadges) || empty($CFG->badges_allowcoursebadges)) {
    throw new moodle_exception('badgesdisabled', 'badges');
}
// Only creating a badge comes here, because it carries the picture upload. Everything else is the
// theme_lmslabs_badges web service.
if (required_param('action', PARAM_ALPHA) !== 'create') {
    throw new invalid_parameter_exception('Unknown action');
}
$result = ['ok' => true];

require_capability('moodle/badges:createbadge', $ctx);
$name = trim(required_param('name', PARAM_TEXT));
if ($name === '') {
    throw new invalid_parameter_exception(get_string('cb_needname', 'theme_lmslabs'));
}
$how = optional_param('how', 'course', PARAM_ALPHA);
$data = (object)[
    'name' => $name, 'version' => '', 'language' => current_language(),
    'description' => trim(optional_param('description', '', PARAM_TEXT)) ?: $name,
    'imagecaption' => '', 'issuername' => $CFG->badges_defaultissuername ?: format_string($SITE->fullname),
    'issuerurl' => $CFG->badges_defaultissuerurl ?: $CFG->wwwroot,
    'issuercontact' => $CFG->badges_defaultissuercontact ?: '', 'expiry' => 0,
];
$badge = badge::create_badge($data, $course->id);
// The picture: theirs, or a plain one in the brand colour.
$tmp = null;
if (!empty($_FILES['image']['tmp_name']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
    $tmp = make_request_directory() . '/' . clean_param($_FILES['image']['name'], PARAM_FILE);
    move_uploaded_file($_FILES['image']['tmp_name'], $tmp);
}
if (!$tmp || !@getimagesize($tmp)) {
    $tmp = \theme_lmslabs\local\badges::default_image();
}
badges_process_badge_image($badge, $tmp);
// The rule.
$overall = award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_OVERALL, 'badgeid' => $badge->id]);
$overall->save(['agg' => BADGE_CRITERIA_AGGREGATION_ALL]);
if ($how === 'course') {
    $crit = award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_COURSE, 'badgeid' => $badge->id]);
    $crit->save(['agg' => BADGE_CRITERIA_AGGREGATION_ALL, 'course_' . $course->id => $course->id]);
} else {
    $roles = get_roles_with_capability('moodle/badges:awardbadge', CAP_ALLOW, $ctx);
    $params = ['agg' => BADGE_CRITERIA_AGGREGATION_ANY];
    foreach ($roles as $role) {
        $params['role_' . $role->id] = $role->id;
    }
    $crit = award_criteria::build(['criteriatype' => BADGE_CRITERIA_TYPE_MANUAL, 'badgeid' => $badge->id]);
    $crit->save($params);
}
if (optional_param('live', 1, PARAM_BOOL)) {
    $badge = new badge($badge->id);
    $badge->set_status(BADGE_STATUS_ACTIVE);
}
$result['id'] = (int)$badge->id;
$result['message'] = get_string('cb_created', 'theme_lmslabs', format_string($name));
echo json_encode($result);
