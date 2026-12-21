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
 * Courses and categories page: visibility, moving and ordering.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class manage extends base {
    /**
     * Parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'action' => new external_value(
                PARAM_ALPHA,
                'visibility, move, catvisibility or reorder',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'id' => new external_value(
                PARAM_INT,
                'Course or category id',
                VALUE_DEFAULT,
                0,
            ),
            'ids' => new external_value(
                PARAM_RAW, // Pipeline-ignore: PARAM_RAW cleaned in execute().
                'Course ids as JSON',
                VALUE_DEFAULT,
                '[]',
            ),
            'show' => new external_value(
                PARAM_BOOL,
                'Show or hide',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
            'category' => new external_value(
                PARAM_INT,
                'Category id',
                VALUE_DEFAULT,
                null,
                NULL_ALLOWED,
            ),
        ]);
    }

    /**
     * Run one course management action.
     *
     * @param string|null $action visibility, move, catvisibility or reorder
     * @param int|null $id Course or category id
     * @param string|null $ids Course ids as JSON
     * @param bool|null $show Show or hide
     * @param int|null $category Category id
     * @return array
     */
    public static function execute(
        $action = null,
        $id = 0,
        $ids = '[]',
        $show = null,
        $category = null,
    ): array {
        global $CFG, $DB;
        $p = self::validate_parameters(self::execute_parameters(), [
            'action' => $action,
            'id' => $id,
            'ids' => $ids,
            'show' => $show,
            'category' => $category,
        ]);
        require_once($CFG->dirroot . '/course/lib.php');
        self::validate_context(\context_system::instance());
        $courseids = function () use ($p): array {
            if ((int)$p['id']) {
                return [(int)$p['id']];
            }
            $ids = json_decode((string)$p['ids'], true);
            return is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];
        };
        $show = function () use ($p): bool {
            if ($p['show'] === null) {
                throw new \invalid_parameter_exception('Missing parameter: show');
            }
            return (bool)$p['show'];
        };
        $result = ['ok' => true];
        switch (self::need($p['action'], 'action')) {
            case 'visibility':
                // One course (id) or several (ids). Courses the user can't change are skipped and reported.
                $visible = $show();
                $done = [];
                foreach ($courseids() as $courseid) {
                    $ctx = \context_course::instance($courseid, IGNORE_MISSING);
                    if (!$ctx || !has_capability('moodle/course:visibility', $ctx)) {
                        continue;
                    }
                    course_change_visibility($courseid, $visible);
                    $done[] = $courseid;
                }
                if (!$done) {
                    throw new \required_capability_exception(
                        \context_system::instance(),
                        'moodle/course:visibility',
                        'nopermissions',
                        ''
                    );
                }
                $result['done'] = $done;
                $result['visible'] = $visible;
                break;
            case 'move':
                // Move courses into another category. Needs category management in the target and in each course's
                // current category, the same rule as Moodle's own course management page.
                $target = (int)self::need($p['category'], 'category');
                $targetcat = \core_course_category::get($target);
                require_capability('moodle/category:manage', \context_coursecat::instance($targetcat->id));
                $from = [];
                foreach ($courseids() as $courseid) {
                    $catid = (int)$DB->get_field('course', 'category', ['id' => $courseid]);
                    if (!$catid || $catid === $target) {
                        continue;
                    }
                    if (!has_capability('moodle/category:manage', \context_coursecat::instance($catid))) {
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
                $visible = $show();
                $cat = \core_course_category::get((int)self::need($p['id'], 'id'));
                require_capability('moodle/category:manage', \context_coursecat::instance($cat->id));
                if ($visible) {
                    $cat->show();
                } else {
                    $cat->hide();
                }
                $result['visible'] = $visible;
                break;
            case 'reorder':
                $categoryid = (int)self::need($p['category'], 'category');
                require_capability('moodle/category:manage', \context_coursecat::instance($categoryid));
                $ids = json_decode((string)$p['ids'], true);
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
                throw new \invalid_parameter_exception('Unknown action');
        }
        return self::result($result);
    }
}
