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

namespace theme_lmslabs\local;

use context_course;
use context_coursecat;
use core_course_category;
use moodle_url;

/**
 * Data for the Courses and categories page.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalogue {
    /** Tints shared with the rest of the theme (see .ll-tint-N). */
    const TINTS = 6;

    /**
     * Everything the page needs.
     *
     * @return array
     */
    public static function export(): array {
        global $DB;
        $cats = core_course_category::make_categories_list('moodle/category:viewcourselist');
        $courses = $DB->get_records_select(
            'course',
            'id <> :site',
            ['site' => SITEID],
            'category, sortorder',
            'id, category, fullname, shortname, visible, sortorder, summary, summaryformat, startdate'
        );
        $learners = self::learner_counts(array_keys($courses));
        $teachers = self::teachers(array_keys($courses));
        $inprograms = self::programs();
        $canprograms = has_capability('theme/lmslabs:manageprograms', \context_system::instance());
        $sesskey = sesskey();

        $bycat = [];
        foreach ($courses as $c) {
            $bycat[$c->category][] = $c;
        }
        $sections = [];
        $targets = [];
        $total = $visible = $hidden = 0;
        $default = 0;
        foreach ($cats as $catid => $pathname) {
            $cat = core_course_category::get($catid, IGNORE_MISSING);
            if (!$cat) {
                continue;
            }
            $catctx = context_coursecat::instance($catid);
            if (!$default && has_capability('moodle/course:create', $catctx)) {
                $default = $catid;
            }
            $canorder = has_capability('moodle/category:manage', $catctx);
            $catname = format_string($cat->name, true, ['context' => $catctx]);
            if ($canorder) {
                $targets[] = ['id' => (int)$catid, 'name' => $pathname];
            }
            $cards = [];
            foreach ($bycat[$catid] ?? [] as $c) {
                // Hidden courses only for people who may see hidden courses (category-level users get in too).
                if (!$c->visible && !has_capability('moodle/course:viewhiddencourses', context_course::instance($c->id))) {
                    continue;
                }
                $cards[] = self::card($c, $catid, $catname, $pathname, $canorder, $learners, $teachers, $inprograms);
                $total++;
                $c->visible ? $visible++ : $hidden++;
            }
            $depth = substr_count($cat->path, '/') - 1;
            $parts = explode(' / ', $pathname);
            array_pop($parts);
            $children = $cat->get_children_count();
            $sections[] = [
                'id' => $catid,
                'name' => $catname,
                'pathname' => $pathname,
                'path' => $cat->path . '/',
                'parentid' => (int)$cat->parent,
                'parent' => implode(' / ', $parts),
                'hasparent' => (bool)$parts,
                'depth' => min($depth, 3),
                'treedepth' => $depth,
                'haschildren' => $children > 0,
                'visible' => (bool)$cat->visible,
                'count' => count($cards),
                'courses' => $cards,
                'hascourses' => (bool)$cards,
                'search' => \core_text::strtolower($catname),
                'meta' => $children ? get_string($children === 1 ? 'cm_subcat' : 'cm_subcats', 'theme_lmslabs', $children) : null,
                'tint' => $catid % self::TINTS,
                'addurl' => has_capability('moodle/course:create', $catctx) ?
                    (new moodle_url('/course/edit.php', ['category' => $catid]))->out(false) : null,
                'editurl' => $canorder ? (new moodle_url('/course/editcategory.php', ['id' => $catid]))->out(false) : null,
                'subcaturl' => $canorder ? (new moodle_url('/course/editcategory.php', ['parent' => $catid]))->out(false) : null,
                'deleteurl' => $canorder && $cat->can_delete() ? (new moodle_url(
                    '/course/management.php',
                    ['categoryid' => $catid, 'action' => 'deletecategory', 'sesskey' => $sesskey]
                ))->out(false) : null,
                'canorder' => $canorder,
                'canhide' => $canorder,
                'addlabel' => get_string('cm_addto', 'theme_lmslabs', $catname),
                'programurl' => $canprograms && $cards ? (new moodle_url(
                    '/theme/lmslabs/program_from_category.php',
                    ['category' => $catid, 'sesskey' => $sesskey]
                ))->out(false) : null,
            ];
        }
        // Tree totals: each category counts its own courses plus every sub-category's.
        $totals = [];
        foreach ($sections as $s) {
            foreach (array_filter(explode('/', $s['path'])) as $ancestor) {
                $totals[$ancestor] = ($totals[$ancestor] ?? 0) + $s['count'];
            }
        }
        foreach ($sections as $i => $s) {
            $sections[$i]['total'] = $totals[$s['id']] ?? 0;
            $sections[$i]['hasmenu'] = $s['editurl'] || $s['subcaturl'] || $s['programurl'] || $s['deleteurl'] || $s['canhide'];
        }
        return [
            'sections' => $sections,
            'hassections' => (bool)$sections,
            'stats' => [
                ['value' => count($sections), 'label' => get_string('categories')],
                ['value' => $total, 'label' => get_string('courses')],
                ['value' => $visible, 'label' => get_string('cm_visiblelearners', 'theme_lmslabs'), 'dot' => 'on'],
                ['value' => $hidden, 'label' => get_string('cm_hidden', 'theme_lmslabs'), 'dot' => 'off'],
            ],
            'counts' => ['all' => $total, 'visible' => $visible, 'hidden' => $hidden],
            'targets' => $targets,
            'canmove' => count($targets) > 1,
            'defaultcategory' => $default ?: (int)(core_course_category::get_default()->id ?? 1),
        ];
    }

    /**
     * Whether the user can use Courses and categories: site-wide rights, or rights in at least one category
     * (a manager or course creator given a single category), the same people Moodle's own page lets in.
     *
     * @return bool
     */
    public static function can_open(): bool {
        global $DB, $USER;
        static $cache = [];
        if (isset($cache[$USER->id])) {
            return $cache[$USER->id];
        }
        $caps = ['moodle/category:manage', 'moodle/course:create', 'moodle/course:visibility'];
        $ok = has_any_capability($caps, \context_system::instance());
        // Only people with a role in some category can have category-level rights; one cheap query rules out everyone else.
        $incategory = !$ok && isloggedin() && !isguestuser() && $DB->record_exists_sql(
            "SELECT 1 FROM {role_assignments} ra JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :lvl
              WHERE ra.userid = :u",
            ['lvl' => CONTEXT_COURSECAT, 'u' => $USER->id]
        );
        if ($incategory) {
            $ok = (bool)core_course_category::make_categories_list('moodle/category:manage')
                || (bool)core_course_category::make_categories_list('moodle/course:create');
        }
        return $cache[$USER->id] = $ok;
    }

    /**
     * The first category the user can add courses to, for "Add a course" links.
     *
     * @return core_course_category|null
     */
    public static function first_creatable(): ?core_course_category {
        $default = core_course_category::get_default();
        if ($default && has_capability('moodle/course:create', context_coursecat::instance($default->id))) {
            return $default;
        }
        $list = core_course_category::make_categories_list('moodle/course:create');
        return $list ? core_course_category::get(array_key_first($list), IGNORE_MISSING) : null;
    }

    /**
     * One course card (also used as a list row).
     *
     * @param \stdClass $c course record
     * @param int $catid
     * @param string $catname formatted category name
     * @param string $pathname formatted full category path
     * @param bool $canorder can manage the course's category (reorder and move)
     * @param array $learners
     * @param array $teachers
     * @param array $inprograms
     * @return array
     */
    protected static function card(
        \stdClass $c,
        int $catid,
        string $catname,
        string $pathname,
        bool $canorder,
        array $learners,
        array $teachers,
        array $inprograms
    ): array {
        $cctx = context_course::instance($c->id);
        $catctx = context_coursecat::instance($catid);
        $n = (int)($learners[$c->id] ?? 0);
        $url = function (string $path, array $params) {
            return (new moodle_url($path, $params))->out(false);
        };
        $cancopy = has_all_capabilities(['moodle/backup:backupcourse', 'moodle/restore:restorecourse'], $cctx)
            && has_capability('moodle/course:create', $catctx);
        $card = [
            'id' => $c->id,
            'category' => $catid,
            'catname' => $catname,
            'name' => format_string($c->fullname, true, ['context' => $cctx]),
            'code' => format_string($c->shortname, true, ['context' => $cctx]),
            'initials' => \core_text::strtoupper(\core_text::substr(preg_replace('/[^\pL\pN]/u', '', $c->shortname), 0, 2)),
            'tint' => $c->id % self::TINTS,
            'image' => self::image($c),
            'visible' => (bool)$c->visible,
            'learners' => $n,
            'nolearners' => $n === 0,
            'learnerslabel' => get_string($n === 1 ? 'cm_learner' : 'cm_learners', 'theme_lmslabs', $n),
            'teachers' => $teachers[$c->id] ?? [],
            'viewurl' => $url('/course/view.php', ['id' => $c->id]),
            'editurl' => has_capability('moodle/course:update', $cctx) ? $url('/course/edit.php', ['id' => $c->id]) : null,
            'participantsurl' => has_capability('moodle/course:viewparticipants', $cctx) ?
                $url('/user/index.php', ['id' => $c->id]) : null,
            'copyurl' => $cancopy ? $url('/backup/copy.php', ['id' => $c->id]) : null,
            'backupurl' => has_capability('moodle/backup:backupcourse', $cctx) ?
                $url('/backup/backup.php', ['id' => $c->id]) : null,
            'deleteurl' => can_delete_course($c->id) ? $url('/course/delete.php', ['id' => $c->id]) : null,
            'canvisibility' => has_capability('moodle/course:visibility', $cctx),
            'canorder' => $canorder,
            'canmove' => $canorder,
            'search' => \core_text::strtolower($c->fullname . ' ' . $c->shortname . ' ' . $pathname),
            'programs' => $inprograms[$c->id] ?? [],
            'hasprograms' => !empty($inprograms[$c->id]),
        ];
        $card['canselect'] = $card['canvisibility'] || $card['canmove'];
        return $card;
    }

    /**
     * Which programs each course is in, with its step and any unlock rule, for the card badges.
     *
     * @return array courseid => [['name', 'url', 'rule']]
     */
    protected static function programs(): array {
        global $DB;
        $sql = "SELECT pc.id, pc.courseid, pc.sortorder, pc.delay, pc.requireprev, pc.hidden, p.id AS programid, p.name
                  FROM {theme_lmslabs_pcourse} pc
                  JOIN {theme_lmslabs_program} p ON p.id = pc.programid
              ORDER BY p.sortorder, pc.sortorder";
        $out = [];
        $steps = [];
        foreach ($DB->get_records_sql($sql) as $r) {
            $steps[$r->programid] = ($steps[$r->programid] ?? 0) + ($r->hidden ? 0 : 1);
            $rule = null;
            if ($r->hidden) {
                $rule = get_string('cm_rulehidden', 'theme_lmslabs');
            } else if ($r->requireprev == programs::REQUIRE_COMPLETED) {
                $rule = get_string('cm_rulecompleted', 'theme_lmslabs');
            } else if ($r->requireprev == programs::REQUIRE_SUBMITTED) {
                $rule = get_string('cm_rulesubmitted', 'theme_lmslabs');
            } else if ($r->delay) {
                $rule = get_string('cm_ruledelay', 'theme_lmslabs', format_time((int)$r->delay));
            }
            $out[$r->courseid][] = [
                'name' => format_string($r->name),
                'step' => $steps[$r->programid],
                'url' => (new moodle_url('/theme/lmslabs/program.php', ['id' => $r->programid]))->out(false),
                'rule' => $rule,
                'hasrule' => (bool)$rule,
            ];
        }
        return $out;
    }

    /**
     * Active learners (student archetype) per course.
     *
     * @param int[] $ids
     * @return array courseid => count
     */
    protected static function learner_counts(array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $sql = "SELECT ctx.instanceid AS courseid, COUNT(DISTINCT ra.userid) AS n
                  FROM {role_assignments} ra
                  JOIN {role} r ON r.id = ra.roleid AND r.archetype = 'student'
                  JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :lvl
                 WHERE ctx.instanceid $in
              GROUP BY ctx.instanceid";
        return $DB->get_records_sql_menu($sql, $params + ['lvl' => CONTEXT_COURSE]);
    }

    /**
     * Up to three teachers per course, as initials for the avatar stack.
     *
     * @param int[] $ids
     * @return array courseid => [['initials', 'name', 'tint']]
     */
    protected static function teachers(array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $names = implode(
            ', ',
            array_map(function ($f) {
                return 'u.' . $f;
            }, \core_user\fields::get_name_fields())
        );
        $sql = "SELECT ra.id, ctx.instanceid AS courseid, u.id AS userid, $names
                  FROM {role_assignments} ra
                  JOIN {role} r ON r.id = ra.roleid AND r.archetype IN ('editingteacher', 'teacher')
                  JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :lvl
                  JOIN {user} u ON u.id = ra.userid AND u.deleted = 0
                 WHERE ctx.instanceid $in
              ORDER BY ctx.instanceid, u.lastname";
        $out = [];
        foreach ($DB->get_records_sql($sql, $params + ['lvl' => CONTEXT_COURSE]) as $r) {
            if (count($out[$r->courseid] ?? []) >= 3 || isset($out[$r->courseid][$r->userid])) {
                continue;
            }
            $out[$r->courseid][$r->userid] = [
                'initials' => \core_text::strtoupper(
                    \core_text::substr($r->firstname, 0, 1) . \core_text::substr($r->lastname, 0, 1)
                ),
                'name' => fullname($r),
                'tint' => $r->userid % self::TINTS,
            ];
        }
        return array_map('array_values', $out);
    }

    /**
     * Course image URL, if the course has one.
     *
     * @param \stdClass $course
     * @return string|null
     */
    protected static function image(\stdClass $course): ?string {
        return courseimage::url($course);
    }
}
