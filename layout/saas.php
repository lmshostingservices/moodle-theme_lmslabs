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
 * Main layout: left sidebar app shell around Boost's page content.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/behat/lib.php');
require_once($CFG->dirroot . '/course/lib.php');

use theme_lmslabs\local\icons;
use theme_lmslabs\local\request;

$addblockbutton = $OUTPUT->addblockbutton();
$blockdraweropen = isloggedin() && get_user_preferences('drawer-open-block') == true;
if (defined('BEHAT_SITE_RUNNING') && get_user_preferences('behat_keep_drawer_closed') != 1) {
    $blockdraweropen = true;
}

$blockshtml = $OUTPUT->blocks('side-pre');
$hasblocks = (strpos($blockshtml, 'data-block=') !== false || !empty($addblockbutton));
if (!$hasblocks) {
    $blockdraweropen = false;
}
// Theme tool pages inside a course (reset, completion, backup...) use the full width.
// LMS Labs plugin tool pages (intakes, recertification, prerequisites...) are tool pages too, even when
// they are opened for one course, so they also get the full width and no course index.
$toolpath = $PAGE->url->get_path(false);
$plugintool = (bool) preg_match(
    '~/(?:local/(?:groupmanager|courseavailabilitydelay|recertify|completionsuspend|emailstudents|trainingmatrix|' .
    'trainingpathways|student_export|mediaoptimiser|cohortbranding|aiquizremedial|aicoursebuilder|clientportal)|' .
    'enrol/prerequisite)/~',
    $toolpath
);
$isthemetool = strpos($toolpath, '/theme/lmslabs/') !== false || $plugintool;

$course = $PAGE->course;
$incourse = $course && $course->id != SITEID;

// Whether this user can edit the course: used on its own below (for things that must stay tied to
// role, such as which course tabs show), and folded into $immersive (for the side menu, which also
// depends on the showcoursesidebar setting).
$cantedit = $incourse && isloggedin() && !isguestuser() &&
    !has_any_capability(['moodle/course:update', 'moodle/course:manageactivities'], context_course::instance($course->id));

// Learners inside a course always get the immersive view: no sidebar, just a way back to My courses.
// (A teacher in Student view counts as a learner, since the switched role has no editing rights.)
// Teachers and site admins get it too unless "Show the side menu for teachers and admins inside a
// course" is switched on: the top bar's own shortcut icons already get everyone back out of a course,
// so by default the side menu — and the course index drawer folded into or alongside it, icon rail
// included — is hidden for every role, not only for learners.
$showcoursesidebar = (bool) get_config('theme_lmslabs', 'showcoursesidebar');
$immersive = $incourse && isloggedin() && !isguestuser() && (!$showcoursesidebar || $cantedit);

// Calling core_course_drawer() queues the course index scripts, so it is skipped only on theme tool
// pages, exactly as before the immersive view applied to teachers and admins too (v1.9.1 made this
// conditional on $immersive as well, which also skipped the format renderer's own JS — including the
// course content editor's drag-and-drop and scroll wiring — on every immersive course page, breaking
// page scroll for teachers/admins. The side menu and the drawer below are still hidden, but only with
// CSS, the same way .ll-sidebar itself is hidden: nothing server-side is skipped for being immersive.
$courseindex = $isthemetool ? '' : core_course_drawer();
$forceblockdraweropen = $OUTPUT->firstview_fakeblocks();

// Course formats that drive Boost's own course index drawer (our AI course format moves its controls,
// opens and closes it, and lays the course out around it) get that drawer exactly as Boost renders it,
// instead of the index being folded into our sidebar.
//
// The course index is a different thing from our own app sidebar, and students want it open: it's
// their topic/activity navigation for the course they're actually in, not an admin/editing nav rail,
// so it stays open by default and visible regardless of $immersive -- a student can still collapse it
// themselves (that choice is exactly what get_user_preferences() below remembers), and a teacher can
// still hide it outright for everyone via the format's own "Show the course index" setting (which the
// format's own rendering already respects independently of this flag). Only our own sidebar chrome is
// gone in immersive mode; see .ll-immersive in scss/lmslabs.scss, which no longer touches the course
// index drawer or its toggle on a format-synced course.
$formatsync = $incourse && $courseindex && in_array($course->format, theme_lmslabs_drawer_formats(), true);
// The course index is an overlay for every role (student, teacher, admin) and starts closed until the user
// has opened it once; the top bar's course index button opens and closes it. Never a column that shrinks the page.
if ($formatsync && isloggedin() && !isguestuser() && get_user_preferences('drawer-open-index', null) === null) {
    set_user_preference('drawer-open-index', 0);
}
$courseindexopen = $formatsync && get_user_preferences('drawer-open-index', true) == true;

$extraclasses = ['uses-drawers', 'll-app'];
if ($immersive) {
    $extraclasses[] = 'll-immersive';
}
if ($formatsync) {
    $extraclasses[] = 'll-formatsync';
}
// LMS Labs plugin tool pages print plain Moodle tables; this class lets the theme give them the full width and a card edge.
if ($plugintool) {
    $extraclasses[] = 'll-plugintool';
}
// Moodle Design System + LMS Labs premium layer (scss/mds).
$extraclasses[] = 'mds-premium';
$bodyattributes = $OUTPUT->body_attributes($extraclasses);

// Secondary (tab) navigation and the tertiary selector, rendered with whichever core template this version ships.
$newnav = file_exists($CFG->libdir . '/templates/secondarymoremenu.mustache');
$secondaryhtml = '';
$overflowhtml = '';
// Learners don't see Competencies in the course tabs. This is tied to edit capability, not to
// $immersive: before the side menu started hiding for teachers/admins too (v1.9.1), the two were
// the same thing for anyone who wasn't in Student view, so coupling this to $immersive instead of
// $cantedit went unnoticed; once immersive covered editors as well, it silently took the
// Competencies tab away from teachers and site admins managing course competencies too.
if ($cantedit) {
    foreach (['competencies', 'coursecompetencies'] as $key) {
        if ($node = $PAGE->secondarynav->find($key, null)) {
            $node->remove();
        }
    }
}

// Site administration's category tabs are replaced by the sidebar.
$sitelevel = in_array($PAGE->context->contextlevel, [CONTEXT_SYSTEM, CONTEXT_COURSECAT, CONTEXT_USER]) &&
    in_array($PAGE->pagelayout, ['admin', 'report', 'standard', 'mydashboard']);
// The theme's own course pages have the course menu in the sidebar already.
$ourpage = strpos($PAGE->url->get_path(false), '/theme/lmslabs/') !== false;
// Course-level tabs (Course, Settings, Participants...) repeat the sidebar for teachers; activity tabs stay.
$coursetabs = $incourse && !$immersive && $PAGE->context->contextlevel == CONTEXT_COURSE;
if ($PAGE->has_secondary_navigation() && !$sitelevel && !$ourpage && !$coursetabs) {
    $tablistnav = $PAGE->has_tablist_secondary_navigation();
    $moremenu = new \core\navigation\output\more_menu($PAGE->secondarynav, 'nav-tabs', true, $tablistnav);
    $moredata = $moremenu->export_for_template($OUTPUT);
    if (!empty($moredata['nodearray']) || !empty($moredata['nodecollection'])) {
        $secondaryhtml = $OUTPUT->render_from_template($newnav ? 'core/secondarymoremenu' : 'core/moremenu', $moredata);
    }
    $overflowdata = $PAGE->secondarynav->get_overflow_menu_data();
    if (!is_null($overflowdata)) {
        if ($newnav) {
            $selectmenu = new \core\output\select_menu('tertiarynavigation', $overflowdata->urls, $overflowdata->selected);
            $selectmenu->set_label($overflowdata->label, $overflowdata->labelattributes);
            $overflowhtml = $OUTPUT->render_from_template(
                'core/tertiary_navigation_selector',
                $selectmenu->export_for_template($OUTPUT)
            );
        } else {
            $overflowhtml = $OUTPUT->render_from_template('core/url_select', $overflowdata->export_for_template($OUTPUT));
        }
    }
}

// Site-level pages use the site name as their heading; show the page's own name instead.
if ($PAGE->heading === format_string($SITE->fullname) || $PAGE->heading === $SITE->fullname) {
    $items = $PAGE->navbar->get_items();
    $last = $items ? end($items) : null;
    if ($last && $last->text !== '' && $PAGE->pagelayout !== 'frontpage') {
        $PAGE->set_heading(is_string($last->text) ? $last->text : (string)$last->text);
    }
}

$primary = new core\navigation\output\primary($PAGE);
$renderer = $PAGE->get_renderer('core');
$primarymenu = $primary->export_for_template($renderer);
$buildregionmainsettings = !$PAGE->include_region_main_settings_in_header_actions() && !$PAGE->has_secondary_navigation();
$regionmainsettingsmenu = $buildregionmainsettings ? $OUTPUT->region_main_settings_menu() : false;

$header = $PAGE->activityheader;
$headercontent = $header->export_for_template($renderer);

// Sidebar navigation.
$nav = (new \theme_lmslabs\local\nav($PAGE))->export();
// Site managers always get the admin menu icon in the top bar, in the same place on every page.
$adminmenu = isloggedin() && !isguestuser() ? (new \theme_lmslabs\local\nav($PAGE))->admin_menu() : [];
if ($courseindex && !$formatsync) {
    foreach ($nav['groups'] as $k => $group) {
        if ($group['key'] === 'course') {
            $nav['groups'][$k]['groupcourseindex'] = $courseindex;
        }
    }
}

// Personal shortcut icons in the top bar, rebuilt from the role-aware menus on every page.
$shortcutbar = isloggedin() && !isguestuser() ? \theme_lmslabs\local\shortcuts::bar($PAGE) : [];

// Course zone: on a course using the AI Course Format, with the setting on (default), the course's
// own home/grades/AI Tutor/progress/activity-nav controls move into the top bar in place of the
// breadcrumb trail, and javascript/lmslabs.js relocates the real hero elements into it and hides
// the hero banner. Any other course format is unaffected; this is purely additive for aicourse.
//
// get_config() returns false, not '1', for a setting that has never actually been saved to the
// database — which a brand new admin_setting_configcheckbox is, on a site that already had this
// theme installed, until someone opens its settings page and clicks Save once (Moodle only seeds
// a setting's default into the DB on a fresh plugin install, not when upgrading one already
// present). So false here is "not yet saved", not "turned off" -- only an explicit '0' is off.
$integratedcoursebarsetting = get_config('theme_lmslabs', 'integratedcoursebar');
$showcoursezone = $incourse
    && $course->format === 'aicourse'
    && $integratedcoursebarsetting !== '0';

// Top bar actions.
$studentview = null;
if ($incourse && isloggedin() && !isguestuser()) {
    $coursecontext = context_course::instance($course->id);
    $returnurl = $PAGE->url->out_as_local_url(false);
    if (is_role_switched($course->id)) {
        $studentview = [
            'active' => true,
            'url' => (new moodle_url(
                '/course/switchrole.php',
                ['id' => $course->id, 'switchrole' => 0,
                'sesskey' => sesskey(), 'returnurl' => $returnurl]
            ))->out(false),
        ];
    } else if (has_capability('moodle/role:switchroles', $coursecontext)) {
        $studentroles = get_archetype_roles('student');
        $switchable = get_switchable_roles($coursecontext);
        foreach ($studentroles as $role) {
            if (isset($switchable[$role->id])) {
                $studentview = [
                    'active' => false,
                    'url' => (new moodle_url(
                        '/course/switchrole.php',
                        ['id' => $course->id, 'switchrole' => $role->id,
                        'sesskey' => sesskey(), 'returnurl' => $returnurl]
                    ))->out(false),
                ];
                break;
            }
        }
    }
}

// View-as-role top-bar shortcut. Every choice keeps you on the page you're on.
// - Inside a course, Student and Teacher really switch your role in that course (course/switchrole.php, the
// same switch the Student View pill uses) and reload this page; Site Owner switches you back to your own
// role and reloads this page too.
// - On the Dashboard and the Dashboard defaults editor, "this page as a Student" is that role's live
// Dashboard, so the three choices open that role's Dashboard editor (classes/local/dashboarddefaults.php).
// - Anywhere else outside a course Moodle has no role to switch to (roles are switched per course), so
// Student and Teacher are shown greyed out with a hint, rather than jumping you to another page, and
// Site Owner (you, as you are) is marked as the current view.
$viewasrole = null;
if (isloggedin() && !isguestuser() && has_capability('theme/lmslabs:managedashboarddefaults', context_system::instance())) {
    $herelocal = $PAGE->url->out_as_local_url(false);
    $onadashboard = !$incourse && in_array(
        $PAGE->url->get_path(false),
        ['/my/', '/my/index.php', '/theme/lmslabs/dashboarddefaults.php'],
        true
    );
    $currentdashrole = $PAGE->url->get_path(false) === '/theme/lmslabs/dashboarddefaults.php'
        ? optional_param('role', 'student', PARAM_ALPHA) : '';

    $courseswitchable = [];
    $switchedroleid = 0;
    if ($incourse) {
        $viewascoursecontext = context_course::instance($course->id);
        if (is_role_switched($course->id)) {
            $switchedroleid = (int)($USER->access['rsw'][$viewascoursecontext->path] ?? 0);
        }
        // While switched you hold the switched role's capabilities, so Moodle can't list what you may switch
        // to: offer the move anyway, and course/switchrole.php checks it once you are back in your own role.
        if (!$switchedroleid && has_capability('moodle/role:switchroles', $viewascoursecontext)) {
            $courseswitchable = get_switchable_roles($viewascoursecontext);
        }
    }
    // Dashboard-template role => Moodle role archetype eligible to switch to in a course.
    $viewasarchetypes = ['student' => 'student', 'teacher' => 'editingteacher'];

    $roles = [];
    foreach (\theme_lmslabs\local\dashboarddefaults::ROLES as $tabrole) {
        $roleicon = 'shield-check';
        if ($tabrole === 'student') {
            $roleicon = 'graduation-cap';
        } else if ($tabrole === 'teacher') {
            $roleicon = 'users-round';
        }

        $url = null;
        $current = false;
        $hint = '';
        if ($onadashboard) {
            $url = (new moodle_url('/theme/lmslabs/dashboarddefaults.php', ['role' => $tabrole]))->out(false);
            $current = $currentdashrole === $tabrole;
        } else if ($tabrole === 'siteowner') {
            if ($switchedroleid) {
                $url = (new moodle_url('/course/switchrole.php', [
                    'id' => $course->id,
                    'switchrole' => 0,
                    'sesskey' => sesskey(),
                    'returnurl' => $herelocal,
                ]))->out(false);
            } else {
                $current = true;
                $url = $PAGE->url->out(false);
            }
        } else if ($incourse && isset($viewasarchetypes[$tabrole])) {
            foreach (get_archetype_roles($viewasarchetypes[$tabrole]) as $archetyperole) {
                if ($switchedroleid === (int)$archetyperole->id) {
                    $current = true;
                    $url = $PAGE->url->out(false);
                    break;
                }
                if ($switchedroleid || isset($courseswitchable[$archetyperole->id])) {
                    $switchto = new moodle_url('/course/switchrole.php', [
                        'id' => $course->id,
                        'switchrole' => $archetyperole->id,
                        'sesskey' => sesskey(),
                        'returnurl' => $herelocal,
                    ]);
                    if ($switchedroleid) {
                        // Already switched: a switched role can't switch again, so go back to your own role
                        // first, then on to this one, and land back on this page.
                        $switchto = new moodle_url('/course/switchrole.php', [
                            'id' => $course->id,
                            'switchrole' => 0,
                            'sesskey' => sesskey(),
                            'returnurl' => $switchto->out_as_local_url(false),
                        ]);
                    }
                    $url = $switchto->out(false);
                    break;
                }
            }
        }
        if ($url === null) {
            $hint = get_string($incourse ? 'viewas_cantswitch' : 'viewas_needcourse', 'theme_lmslabs');
        }

        $roles[] = [
            'role' => $tabrole,
            'label' => \theme_lmslabs\local\dashboarddefaults::role_label($tabrole),
            'url' => $url,
            'current' => $current,
            'hint' => $hint,
            'icon' => icons::svg($roleicon),
        ];
    }
    $viewasrole = ['roles' => $roles];
}

// One course format in this theme.
$formatlock = null;
if ($PAGE->url->get_path(false) === '/course/edit.php') {
    $formatlock = theme_lmslabs_course_format();
}

$canaccent = has_capability('theme/lmslabs:managebrand', context_system::instance());
$swatches = [];
if ($canaccent) {
    $current = theme_lmslabs_accent();
    foreach (theme_lmslabs_accent_presets() as $hex => $label) {
        $swatches[] = ['hex' => $hex, 'label' => $label, 'selected' => $hex === $current];
    }
}

$logourl = theme_lmslabs_user_logo_url();
$sitename = format_string($SITE->shortname, true, ['context' => context_course::instance(SITEID), 'escape' => false]);

$jsconfig = [
    'palette' => $nav['palette'],
    'format' => $formatlock,
    'accentUrl' => true,
    'sesskey' => sesskey(),
    'wwwroot' => $CFG->wwwroot,
    'courseSearch' => (new moodle_url('/course/search.php'))->out(false),
    'settingsSearch' => is_siteadmin() ? (new moodle_url('/admin/search.php'))->out(false) : '',
    'searchAjax' => true,
    'shortcuts' => isloggedin() && !isguestuser() ? [
        'courseid' => $incourse ? (int)$course->id : 0,
    ] : null,
    'course' => ($PAGE->course && $PAGE->course->id != SITEID && isloggedin() && !isguestuser())
        ? ['id' => (int)$PAGE->course->id, 'name' => format_string(
            $PAGE->course->shortname,
            true,
            ['context' => context_course::instance($PAGE->course->id), 'escape' => false]
        )] : null,
    'str' => [
        'searchcourses' => get_string('searchcoursesfor', 'theme_lmslabs'),
        'searchsettings' => get_string('searchsettingsfor', 'theme_lmslabs'),
        'noresults' => get_string('noresults', 'theme_lmslabs'),
        'scopecourse' => get_string('palette_scope_course', 'theme_lmslabs'),
        'scopesite' => get_string('palette_scope_site', 'theme_lmslabs'),
        'placeholdercourse' => get_string('palette_placeholder_course', 'theme_lmslabs'),
        'scopehint' => get_string('palette_scope_hint', 'theme_lmslabs'),
        'searching' => get_string('palette_searching', 'theme_lmslabs'),
        'saved' => get_string('accentsaved', 'theme_lmslabs'),
        'savefailed' => get_string('accentfailed', 'theme_lmslabs'),
        'contact_copy_failed' => get_string('contact_copy_failed', 'theme_lmslabs'),
        'drop_click' => get_string('drop_click', 'theme_lmslabs'),
        'drop_choose' => get_string('drop_choose', 'theme_lmslabs'),
        'drop_or' => get_string('drop_or', 'theme_lmslabs'),
        'drop_more' => get_string('drop_more', 'theme_lmslabs'),
        'sc_title' => get_string('sc_title', 'theme_lmslabs'),
        'sc_help' => get_string('sc_help', 'theme_lmslabs'),
        'sc_empty' => get_string('sc_empty', 'theme_lmslabs'),
        'sc_add' => get_string('sc_add', 'theme_lmslabs'),
        'sc_linkto' => get_string('sc_linkto', 'theme_lmslabs'),
        'sc_search' => get_string('sc_search', 'theme_lmslabs'),
        'sc_icon' => get_string('sc_icon', 'theme_lmslabs'),
        'sc_tooltip' => get_string('sc_tooltip', 'theme_lmslabs'),
        'sc_tooltip_help' => get_string('sc_tooltip_help', 'theme_lmslabs'),
        'sc_save' => get_string('sc_save', 'theme_lmslabs'),
        'sc_back' => get_string('sc_back', 'theme_lmslabs'),
        'sc_edit' => get_string('sc_edit', 'theme_lmslabs'),
        'sc_remove' => get_string('sc_remove', 'theme_lmslabs'),
        'sc_up' => get_string('sc_up', 'theme_lmslabs'),
        'sc_down' => get_string('sc_down', 'theme_lmslabs'),
        'sc_saved' => get_string('sc_saved', 'theme_lmslabs'),
        'sc_failed' => get_string('sc_failed', 'theme_lmslabs'),
        'sc_loading' => get_string('sc_loading', 'theme_lmslabs'),
        'sc_full' => get_string('sc_full', 'theme_lmslabs'),
        'sc_incourse' => get_string('sc_incourse', 'theme_lmslabs'),
        'sc_opencourse' => get_string('sc_opencourse', 'theme_lmslabs'),
        'sc_nomatch' => get_string('sc_nomatch', 'theme_lmslabs'),
        'sc_pick' => get_string('sc_pick', 'theme_lmslabs'),
        'sc_close' => get_string('sc_close', 'theme_lmslabs'),
        'sc_def_empty' => get_string('sc_def_empty', 'theme_lmslabs'),
        'sc_def_hint' => get_string('sc_def_hint', 'theme_lmslabs'),
        'sc_def_student_help' => get_string('sc_def_student_help', 'theme_lmslabs'),
        'sc_def_teacher_help' => get_string('sc_def_teacher_help', 'theme_lmslabs'),
        'sc_reset' => get_string('sc_reset', 'theme_lmslabs'),
        'sc_tab_me' => get_string('sc_tab_me', 'theme_lmslabs'),
        'sc_tab_student' => get_string('sc_tab_student', 'theme_lmslabs'),
        'sc_tab_teacher' => get_string('sc_tab_teacher', 'theme_lmslabs'),
        'sc_usingdefault' => get_string('sc_usingdefault', 'theme_lmslabs'),
    ],
];

// On Moodle's own screen (?classic=1) for a page that has a Premium SaaS version, offer the way back.
$classicback = null;
if (optional_param('classic', 0, PARAM_BOOL)) {
    $premium = \theme_lmslabs\local\router::premium($PAGE->url->get_path(false), request::query());
    if ($premium) {
        $classicback = ['url' => $premium->out(false), 'icon' => icons::svg('sparkles')];
    }
}

// Field tips for common Moodle form fields that have no help of their own.
$tips = [];
foreach (get_string_manager()->load_component_strings('theme_lmslabs', current_language()) as $key => $text) {
    if (strpos($key, 'tip_') === 0) {
        $tips[substr($key, 4)] = $text;
    }
}
$PAGE->requires->js(new moodle_url('/theme/lmslabs/javascript/tips.js'));

$templatecontext = [
    'classicback' => $classicback,
    'pagehero' => \theme_lmslabs\local\pagehero::for_page($PAGE),
    'ourtitle' => ($ourpage || strpos($toolpath, '/local/aiquizremedial/insights.php') !== false) && $incourse ? [
        'title' => strpos($toolpath, '/local/aiquizremedial/') !== false
            ? get_string('reporttitle', 'local_aiquizremedial') : $PAGE->heading,
        'sub' => format_string($course->fullname, true, ['context' => context_course::instance($course->id)])] : null,
    'today' => $PAGE->pagetype === 'my-index' ? \theme_lmslabs\local\today::export() : null,
    'adminmenu' => $adminmenu ? ['groups' => $adminmenu] : null,
    'shortcutbar' => $shortcutbar,
    'tipsconfig' => json_encode($tips, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES),
    'sitename' => $sitename,
    'siteinitial' => core_text::strtoupper(core_text::substr($sitename, 0, 1)),
    'logourl' => $logourl,
    'contact' => theme_lmslabs_contact(),
    'homeurl' => (new moodle_url('/my/'))->out(false),
    'output' => $OUTPUT,
    'accentcss' => theme_lmslabs_user_accent_css(),
    'fontcss' => theme_lmslabs_user_font_url(),
    'navgroups' => $nav['groups'],
    'jsconfig' => json_encode($jsconfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES),
    'sidepreblocks' => $blockshtml,
    'hasblocks' => $hasblocks,
    'bodyattributes' => $bodyattributes,
    'blockdraweropen' => $blockdraweropen,
    'incourse' => $incourse,
    'secondaryhtml' => $secondaryhtml,
    'overflowhtml' => $overflowhtml,
    'usermenu' => $primarymenu['user'],
    'um' => isloggedin() && !isguestuser() ? \theme_lmslabs\local\usermenu::export($primarymenu['user']) : null,
    'langmenu' => $primarymenu['lang'],
    'isloggedin' => isloggedin() && !isguestuser(),
    'loginurl' => get_login_url(),
    'forceblockdraweropen' => $forceblockdraweropen,
    'regionmainsettingsmenu' => $regionmainsettingsmenu,
    'hasregionmainsettingsmenu' => !empty($regionmainsettingsmenu),
    'headercontent' => $headercontent,
    'addblockbutton' => $addblockbutton,
    'editswitch' => $PAGE->user_allowed_editing() ? $OUTPUT->edit_switch() : '',
    'studentview' => $studentview,
    'viewasrole' => $viewasrole,
    'immersive' => $immersive,
    'formatsync' => $formatsync,
    'courseindex' => $formatsync ? $courseindex : false,
    'courseindexopen' => $courseindexopen,
    'mycoursesurl' => (new moodle_url('/theme/lmslabs/courses.php'))->out(false),
    'dashurl' => (new moodle_url('/my/'))->out(false),
    'dashactive' => in_array($PAGE->pagetype, ['my-index'], true),
    'coursesactive' => strpos($PAGE->url->get_path(false), '/theme/lmslabs/courses.php') !== false,
    'showcoursezone' => $showcoursezone,
    'canaccent' => $canaccent,
    'swatches' => $swatches,
    'accent' => theme_lmslabs_accent(),
    'navbarplugins' => $OUTPUT->navbar_plugin_output(),
    'breadcrumb' => $OUTPUT->navbar(),
    'setupcard' => class_exists('\\theme_lmslabs\\local\\getstarted') ? \theme_lmslabs\local\getstarted::card() : false,
    'i' => [
        'menu' => icons::svg('menu'),
        'search' => icons::svg('search'),
        'collapse' => icons::svg('panel-left'),
        'panelopen' => icons::svg('panel-left-open'),
        'panelclose' => icons::svg('panel-left-close'),
        'blocks' => icons::svg('panel-right'),
        'tips' => icons::svg('lightbulb'),
        'admin' => icons::svg('shield-check'),
        'dash' => icons::svg('layout-dashboard'),
        'courses' => icons::svg('book-open'),
        'mail' => icons::svg('mail'),
        'help' => icons::svg('circle-question'),
        'phone' => icons::svg('phone'),
        'eye' => icons::svg('eye'),
        'undo' => icons::svg('undo-2'),
        'palette' => icons::svg('palette'),
        'pipette' => icons::svg('pipette'),
        'check' => icons::svg('check'),
        'chevron' => icons::svg('chevron-down', 'll-ico ll-chev'),
        'x' => icons::svg('x'),
        'command' => icons::svg('command'),
        'arrow' => icons::svg('arrow-up-right'),
        'folder' => icons::svg('folder-open'),
        'back' => icons::svg('arrow-left'),
        'courseindex' => icons::svg('table-list'),
        'plus' => icons::svg('plus'),
    ],
];

echo $OUTPUT->render_from_template('theme_lmslabs/saas', $templatecontext);
