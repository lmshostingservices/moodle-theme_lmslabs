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
 * Dashboard defaults: a Site Owner edits a real Dashboard for Students, Teachers and Site Owners, and can push
 * each one out to everyone who already holds that role.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/my/lib.php');

use theme_lmslabs\local\dashboarddefaults;
use theme_lmslabs\local\icons;

require_login(null, false);
require_capability('theme/lmslabs:managedashboarddefaults', context_system::instance());

$role = optional_param('role', 'student', PARAM_ALPHA);
if (!in_array($role, dashboarddefaults::ROLES, true)) {
    $role = 'student';
}
$resetrole = optional_param('resetrole', '', PARAM_ALPHA);

$baseurl = new moodle_url('/theme/lmslabs/dashboarddefaults.php', ['role' => $role]);

$PAGE->set_context(context_system::instance());
$PAGE->set_url($baseurl);
$PAGE->set_pagelayout('mydashboard');
$PAGE->set_pagetype('my-index');
$PAGE->set_title(get_string('dashdefaults_title', 'theme_lmslabs'));
$PAGE->set_heading(get_string('dashdefaults_title', 'theme_lmslabs'));
$PAGE->add_body_class('limitedwidth');
$PAGE->navbar->add(get_string('dashdefaults_title', 'theme_lmslabs'), $baseurl);

// Push the current template out to everyone who already holds this role, overwriting whatever they have now.
if ($resetrole !== '' && in_array($resetrole, dashboarddefaults::ROLES, true)) {
    require_sesskey();
    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('dashdefaults_resetting', 'theme_lmslabs', dashboarddefaults::role_label($resetrole)));
    $progressbar = new \progress_bar('dashdefaultsreset', 500, true);
    set_time_limit(0);
    raise_memory_limit(MEMORY_EXTRA);
    \core\session\manager::write_close();
    $count = dashboarddefaults::reset_role_for_all_users($resetrole, $progressbar);
    // There is no manager::restart() in Moodle core - the real method is
    // restart_with_write_lock(), which both core and third-party session handlers
    // (database, redis, memcached) provide. false: what follows (the notification,
    // the continue button) is ordinary page output, not a read-only web service call.
    \core\session\manager::restart_with_write_lock(false);
    echo $OUTPUT->notification(
        get_string('dashdefaults_resetdone', 'theme_lmslabs', [
            'role' => dashboarddefaults::role_label($resetrole),
            'count' => $count,
        ]),
        \core\output\notification::NOTIFY_SUCCESS
    );
    echo $OUTPUT->continue_button(new moodle_url('/theme/lmslabs/dashboarddefaults.php', ['role' => $resetrole]));
    echo $OUTPUT->footer();
    exit;
}

// Wire $PAGE to this role's template Dashboard: same mechanism Moodle's own site-wide default editor uses,
// just pointed at one of three role templates instead of the single built-in one.
dashboarddefaults::setup_page($PAGE, $role);

$tabs = [];
foreach (dashboarddefaults::ROLES as $tabrole) {
    $tabs[] = [
        'role' => $tabrole,
        'label' => dashboarddefaults::role_label($tabrole),
        'url' => (new moodle_url('/theme/lmslabs/dashboarddefaults.php', ['role' => $tabrole]))->out(false),
        'active' => $tabrole === $role,
        'icon' => icons::svg($tabrole === 'student' ? 'graduation-cap' : ($tabrole === 'teacher' ? 'users-round' : 'shield-check')),
    ];
}

$resetaction = new \confirm_action(get_string('dashdefaults_resetconfirm', 'theme_lmslabs', dashboarddefaults::role_label($role)));
$reseturl = new moodle_url('/theme/lmslabs/dashboarddefaults.php', ['role' => $role, 'resetrole' => $role, 'sesskey' => sesskey()]);

$resetbuttontext = icons::svg('save') . '<span>' .
    get_string('dashdefaults_resetbutton', 'theme_lmslabs', dashboarddefaults::role_label($role)) . '</span>';
$chrome = [
    'tabs' => $tabs,
    'intro' => get_string('dashdefaults_intro', 'theme_lmslabs'),
    'resetlink' => $OUTPUT->action_link(
        $reseturl,
        $resetbuttontext,
        $resetaction,
        ['class' => 'mds-btn btn btn-secondary mds-btn--size-sm ll-btn-icon']
    ),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_lmslabs/dashboarddefaults_chrome', $chrome);
echo $OUTPUT->addblockbutton('content');
echo $OUTPUT->custom_block_region('content');
echo $OUTPUT->footer();
