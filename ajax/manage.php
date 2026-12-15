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
 * Courses and categories actions: show or hide courses, move them, reorder them, show or hide a category.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');

require_login(null, false);
require_sesskey();

$action = required_param('action', PARAM_ALPHA);
$result = ['ok' => true];

switch ($action) {
    case 'visibility':
        // One course (id) or several (ids). Courses the user can't change are skipped and reported.
        $show = required_param('show', PARAM_BOOL);
        $ids = theme_lmslabs_manage_ids();
        $done = [];
        foreach ($ids as $courseid) {
            $ctx = context_course::instance($courseid, IGNORE_MISSING);
            if (!$ctx || !has_capability('moodle/course:visibility', $ctx)) {
                continue;
            }
            course_change_visibility($courseid, $show);
            $done[] = $courseid;
        }
        if (!$done) {
            throw new required_capability_exception(context_system::instance(), 'moodle/course:visibility', 'nopermissions', '');
        }
        $result['done'] = $done;
        $result['visible'] = (bool)$show;
        break;
    case 'move':
        // Move courses into another category. Needs category management in the target and in each course's
        // current category, the same rule as Moodle's own course management page.
        $target = required_param('category', PARAM_INT);
        $targetcat = core_course_category::get($target);
        require_capability('moodle/category:manage', context_coursecat::instance($targetcat->id));
        $from = [];
        foreach (theme_lmslabs_manage_ids() as $courseid) {
            $catid = (int)$DB->get_field('course', 'category', ['id' => $courseid]);
            if (!$catid || $catid === $target) {
                continue;
            }
            if (!has_capability('moodle/category:manage', context_coursecat::instance($catid))) {
                continue;
            }
            $from[$courseid] = $catid;
        }
        if ($from) {
            move_courses(array_keys($from), $target);
        }
        $result['moved'] = array_keys($from);
        $result['from'] = $from;
        break;
    case 'catvisibility':
        $catid = required_param('id', PARAM_INT);
        $show = required_param('show', PARAM_BOOL);
        $cat = core_course_category::get($catid);
        require_capability('moodle/category:manage', context_coursecat::instance($cat->id));
        if ($show) {
            $cat->show();
        } else {
            $cat->hide();
        }
        $result['visible'] = (bool)$show;
        break;
    case 'reorder':
        $categoryid = required_param('category', PARAM_INT);
        require_capability('moodle/category:manage', context_coursecat::instance($categoryid));
        // Raw input on purpose, reviewed for the release pipeline (marker on the next line).
        // phpcs:ignore moodle.Commenting.InlineComment.NotCapital
        $json = required_param('ids', PARAM_RAW); // pipeline-ignore: PARAM_RAW JSON, cleaned below.
        $ids = json_decode($json, true);
        $ids = is_array($ids) ? array_map('intval', $ids) : [];
        $valid = $DB->get_fieldset_select('course', 'id', 'category = ?', [$categoryid]);
        $ids = array_values(array_intersect($ids, $valid));
        // Move each course after the one before it; the first goes to the top.
        $prev = 0;
        foreach ($ids as $id) {
            course_change_sortorder_after_course($id, $prev);
            $prev = $id;
        }
        break;
    default:
        throw new invalid_parameter_exception('Unknown action');
}
echo json_encode($result);

/**
 * Course ids from the request: a single "id" or a JSON "ids" list.
 *
 * @return int[]
 */
function theme_lmslabs_manage_ids(): array {
    $one = optional_param('id', 0, PARAM_INT);
    if ($one) {
        return [$one];
    }
    // Raw input on purpose, reviewed for the release pipeline (marker on the next line).
    // phpcs:ignore moodle.Commenting.InlineComment.NotCapital
    $json = optional_param('ids', '[]', PARAM_RAW); // pipeline-ignore: PARAM_RAW JSON, cleaned below.
    $ids = json_decode($json, true);
    return is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];
}
