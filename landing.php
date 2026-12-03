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
 * Course landing page: what a visitor sees before they enrol.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

use theme_lmslabs\local\landing;

$id = required_param('id', PARAM_INT);
$embed = optional_param('embed', 0, PARAM_BOOL);
$draft = optional_param('draft', 0, PARAM_BOOL);

if ($id == SITEID) {
    redirect(new moodle_url('/'));
}
$course = get_course($id);
$context = context_course::instance($course->id);

// Same access rules as Moodle's own Course information page.
if ($CFG->forcelogin) {
    require_login();
}
if (!core_course_category::can_view_course_info($course) && !is_enrolled($context, null, '', true)) {
    throw new moodle_exception('cannotviewcategory', '', $CFG->wwwroot . '/');
}
$canedit = isloggedin() && has_capability('moodle/course:update', $context);

$rec = landing::get($course->id);
if ($draft || $embed) {
    // Previews (the editor's live preview, or a teacher looking before switching it on).
    require_login($course, false);
    require_capability('moodle/course:update', $context);
    if ($draft && confirm_sesskey()) {
        $post = (array)data_submitted();
        // Unticked checkboxes aren't sent with the form.
        foreach (landing::FLAGS as $f) {
            $post[$f] = !empty($post[$f]) ? 1 : 0;
        }
        $rec = landing::merge($rec, $post);
    }
} else if (!$rec->enabled && !$canedit) {
    // Switched off: Moodle's own Course information page.
    redirect(new moodle_url('/course/info.php', ['id' => $course->id, 'nolanding' => 1]));
}

$PAGE->set_course($course);
$PAGE->set_context($context);
$PAGE->set_url(landing::url($course->id));
$PAGE->set_pagelayout($embed ? 'embedded' : 'incourse');
$PAGE->set_pagetype('theme-lmslabs-landing');
$PAGE->set_title(format_string($course->fullname, true, ['context' => $context]));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
$PAGE->add_body_class('ll-landing-page');
$PAGE->add_body_class('mds-premium');
if ($embed) {
    $PAGE->add_body_class('ll-landing-embed');
}
$PAGE->requires->js(new moodle_url('/theme/lmslabs/javascript/landing.js'));
$PAGE->navbar->ignore_active();
$PAGE->navbar->add(get_string('courses'), new moodle_url('/course/index.php'));
$PAGE->navbar->add(format_string($course->shortname, true, ['context' => $context]));

$data = landing::export($course, $rec, (bool)$embed);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_lmslabs/landing', $data);
echo $OUTPUT->footer();
