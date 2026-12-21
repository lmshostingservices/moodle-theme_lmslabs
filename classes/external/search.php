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
use theme_lmslabs\local\icons;

/**
 * Top bar search: courses, categories and people on the site, or activities, people, groups and badges in a course.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class search extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'q' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Search text',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'scope' => new external_value(
                PARAM_ALPHA,
                'site or course',
                VALUE_DEFAULT,
                'site',
            ),
            'courseid' => new external_value(
                PARAM_INT,
                'Course id',
                VALUE_DEFAULT,
                0,
            ),
        ]);
    }

    /**
     * Search.
     *
     * @param string|null $q Search text
     * @param string|null $scope site or course
     * @param int|null $courseid Course id
     * @return array
     */
    public static function execute(
        $q = null,
        $scope = 'site',
        $courseid = 0,
    ): array {
        global $CFG, $DB;
        $p = self::validate_parameters(self::execute_parameters(), [
            'q' => $q,
            'scope' => $scope,
            'courseid' => $courseid,
        ]);
        $p['q'] = $p['q'] === null ? null : clean_param($p['q'], PARAM_TEXT);
        $q = trim((string)self::need($p['q'], 'q'));
        $courseid = (int)$p['courseid'];
        $incourse = $p['scope'] === 'course' && $courseid && $courseid != SITEID;
        $course = $incourse ? get_course($courseid) : null;
        self::validate_context($incourse ? \context_course::instance($courseid) : \context_system::instance());
        self::no_guests();
        $items = [];
        if (\core_text::strlen($q) < 2) {
            return self::result(['items' => []]);
        }
        $has = function (string $text) use ($q): bool {
            return \core_text::strpos(\core_text::strtolower($text), \core_text::strtolower($q)) !== false;
        };
        $add = function (string $name, string $group, string $url, string $icon) use (&$items) {
            $items[] = ['n' => $name, 'g' => $group, 'u' => $url, 'svg' => icons::svg($icon)];
        };
        $icon = ['assign' => 'file-text', 'quiz' => 'file-question', 'forum' => 'message-square', 'page' => 'file-text',
            'url' => 'external-link', 'resource' => 'file-text', 'folder' => 'folder', 'label' => 'file-text'];

        if ($incourse) {
            $ctx = \context_course::instance($course->id);
            $modinfo = get_fast_modinfo($course);
            $n = 0;
            foreach ($modinfo->get_cms() as $cm) {
                if (!$cm->uservisible || $cm->modname === 'label' || !$has($cm->name)) {
                    continue;
                }
                $group = get_string('modulename', $cm->modname);
                $add(format_string($cm->name), $group, $cm->url ? $cm->url->out(false) : '', $icon[$cm->modname] ?? 'layers');
                $overrides = in_array($cm->modname, ['assign', 'quiz']);
                if ($overrides && has_capability("mod/{$cm->modname}:manageoverrides", $cm->context)) {
                    $add(
                        get_string('ov_title', 'theme_lmslabs') . ': ' . format_string($cm->name),
                        $group,
                        (new \moodle_url('/theme/lmslabs/overrides.php', ['cmid' => $cm->id]))->out(false),
                        'clock'
                    );
                }
                if (++$n >= 6) {
                    break;
                }
            }
            if (has_capability('moodle/course:viewparticipants', $ctx)) {
                // The same rules as the participants page: separate groups, and email only where Moodle shows it.
                $view = \theme_lmslabs\local\participants::viewer($course);
                $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
                $found = 0;
                foreach (get_enrolled_users($ctx, '', 0, "u.id, $fields, u.email", 'u.lastname, u.firstname', 0, 500, true) as $u) {
                    $theirs = $view['groupids'] === null ? [] : array_keys(groups_get_all_groups($course->id, $u->id));
                    if ($view['groupids'] !== null && !array_intersect($view['groupids'], $theirs)) {
                        continue;
                    }
                    if ($has(fullname($u)) || ($view['email'] && $has($u->email))) {
                        $add(
                            fullname($u),
                            get_string('participants'),
                            (new \moodle_url('/theme/lmslabs/profile.php', ['id' => $u->id]))->out(false),
                            'users'
                        );
                        if (++$found >= 5) {
                            break;
                        }
                    }
                }
            }
            if (has_capability('moodle/course:managegroups', $ctx)) {
                foreach (groups_get_all_groups($course->id) as $g) {
                    if ($has($g->name)) {
                        $add(
                            format_string($g->name, true, ['context' => $ctx]),
                            get_string('group'),
                            (new \moodle_url('/theme/lmslabs/groups.php', ['id' => $course->id]))->out(false),
                            'users-round'
                        );
                        break;
                    }
                }
            }
            if (!empty($CFG->enablebadges) && has_any_capability(['moodle/badges:viewbadges', 'moodle/badges:awardbadge'], $ctx)) {
                foreach ($DB->get_records('badge', ['courseid' => $course->id, 'type' => 2]) as $b) {
                    if ($has($b->name)) {
                        $add(
                            format_string($b->name, true, ['context' => $ctx]),
                            get_string('badges', 'badges'),
                            (new \moodle_url('/theme/lmslabs/coursebadges.php', ['id' => $course->id]))->out(false),
                            'award'
                        );
                        break;
                    }
                }
            }
            return self::result(['items' => $items]);
        }

        // Categories: managers open them in Courses and categories, everyone else in the course catalogue.
        $catfound = 0;
        foreach (\core_course_category::make_categories_list('moodle/category:viewcourselist') as $catid => $catpath) {
            $cat = \core_course_category::get($catid, IGNORE_MISSING);
            if (!$cat || !$has($cat->get_formatted_name())) {
                continue;
            }
            $catctx = \context_coursecat::instance($catid);
            $manages = has_any_capability(['moodle/category:manage', 'moodle/course:create'], $catctx);
            $add(
                $catpath,
                get_string('category'),
                $manages ? (new \moodle_url('/theme/lmslabs/manage.php', ['category' => $catid]))->out(false) :
                    (new \moodle_url('/course/index.php', ['categoryid' => $catid]))->out(false),
                'folder'
            );
            if (++$catfound >= 4) {
                break;
            }
        }
        foreach (\core_course_category::search_courses(['search' => $q], ['limit' => 6]) as $c) {
            $add(
                format_string($c->fullname, true, ['context' => \context_course::instance($c->id)]),
                get_string('course'),
                (new \moodle_url('/course/view.php', ['id' => $c->id]))->out(false),
                'book-open'
            );
        }
        $syscontext = \context_system::instance();
        if (has_capability('moodle/user:viewdetails', $syscontext)) {
            $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
            $t = '%' . $DB->sql_like_escape($q) . '%';
            $where = [$DB->sql_like($DB->sql_fullname('u.firstname', 'u.lastname'), ':t1', false)];
            $params = ['t1' => $t, 'g' => $CFG->siteguest];
            if (in_array('email', \core_user\fields::get_identity_fields($syscontext, false))) {
                $where[] = $DB->sql_like('u.email', ':t2', false);
                $params['t2'] = $t;
            }
            $sql = "SELECT u.id, $fields FROM {user} u WHERE u.deleted = 0 AND u.id <> :g AND (" . implode(' OR ', $where) . ")
                  ORDER BY u.lastname, u.firstname";
            foreach ($DB->get_records_sql($sql, $params, 0, 5) as $u) {
                $add(
                    fullname($u),
                    get_string('user'),
                    (new \moodle_url('/theme/lmslabs/profile.php', ['id' => $u->id]))->out(false),
                    'users'
                );
            }
        }
        return self::result(['items' => $items]);
    }
}
