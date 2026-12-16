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

use context_system;
use moodle_page;
use progress_bar;

/**
 * Per-role default Dashboard blocks.
 *
 * A Site Owner edits three real Dashboards here - one each for Students, Teachers and Site Owners - exactly the
 * way anyone edits their own Dashboard (drag, add, remove blocks). Each one is kept as its own Moodle "my_pages"
 * system page, separate from Moodle's single built-in default. Nobody loses their own personalised Dashboard:
 * this only changes what a person starts from the first time they visit, or when a Site Owner deliberately
 * resets everyone on a role back to that role's current layout.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboarddefaults {
    /** Dashboard page type, matching my/index.php. */
    const PAGETYPE = 'my-index';

    /** The three roles a default can be set for, in the order they are offered. */
    const ROLES = ['student', 'teacher', 'siteowner'];

    /** my_pages.name used for each role's template (never clashes with Moodle's own '__default'). */
    const PAGENAME = [
        'student' => 'lmslabs_student',
        'teacher' => 'lmslabs_teacher',
        'siteowner' => 'lmslabs_siteowner',
    ];

    /**
     * May this person manage the per-role Dashboard defaults?
     *
     * @return bool
     */
    public static function can_manage(): bool {
        return has_capability('theme/lmslabs:managedashboarddefaults', context_system::instance());
    }

    /**
     * Which role's default applies to a person: Site Owner, Teacher (anyone who can edit a course), or Student.
     *
     * @param int|null $userid defaults to the signed-in person
     * @return string one of self::ROLES
     */
    public static function role_for(?int $userid = null): string {
        global $USER, $DB;
        $userid = $userid ?? (int)$USER->id;
        if (is_siteadmin($userid)) {
            return 'siteowner';
        }
        // A plain read: finding or creating the role itself is siteowner::ensure_role()'s job, done on install
        // and upgrade, not on every check here (this runs once per user when resetting a role for everyone).
        static $roleid = null;
        if ($roleid === null) {
            $role = $DB->get_record('role', ['shortname' => siteowner::SHORTNAME]);
            $roleid = $role ? (int)$role->id : 0;
        }
        if ($roleid && user_has_role_assignment($userid, $roleid, context_system::instance()->id)) {
            return 'siteowner';
        }
        $teacher = has_capability('moodle/course:update', context_system::instance(), $userid)
            || (bool)get_user_capability_course('moodle/course:manageactivities', $userid, false, '', '', 1);
        return $teacher ? 'teacher' : 'student';
    }

    /**
     * The my_pages row that holds a role's template, creating it (starting from Moodle's own current default
     * Dashboard) the first time anyone asks for it.
     *
     * @param string $role one of self::ROLES
     * @return \stdClass the my_pages row
     */
    public static function template_page(string $role): \stdClass {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/my/lib.php');
        if (!isset(self::PAGENAME[$role])) {
            throw new \coding_exception('Unknown Dashboard default role: ' . $role);
        }
        $name = self::PAGENAME[$role];
        $page = $DB->get_record('my_pages', ['userid' => null, 'private' => MY_PAGE_PRIVATE, 'name' => $name]);
        if ($page) {
            return $page;
        }
        // First use: create the row, then seed it from Moodle's own system default Dashboard (the one every
        // brand-new site already ships with) so a Site Owner starts from a real layout, not a blank page.
        $page = new \stdClass();
        $page->userid = null;
        $page->private = MY_PAGE_PRIVATE;
        $page->name = $name;
        $page->sortorder = 0;
        $page->id = $DB->insert_record('my_pages', $page);
        $source = $DB->get_record('my_pages', ['userid' => null, 'private' => MY_PAGE_PRIVATE, 'name' => MY_PAGE_DEFAULT]);
        if ($source) {
            self::copy_blocks($source->id, $page->id);
        }
        return $page;
    }

    /**
     * Copy every block on one system Dashboard page to another, inside the same (system) context. Mirrors what
     * Moodle's own my_copy_page() does for the parts that matter here: both ends share one context, so only the
     * subpage changes, not the context.
     *
     * @param int $frompageid source my_pages.id
     * @param int $topageid destination my_pages.id (must already be empty)
     */
    protected static function copy_blocks(int $frompageid, int $topageid): void {
        global $DB;
        $syscontextid = context_system::instance()->id;
        $instances = $DB->get_records('block_instances', [
            'parentcontextid' => $syscontextid,
            'pagetypepattern' => self::PAGETYPE,
            'subpagepattern' => (string)$frompageid,
        ]);
        $idmap = [];
        foreach ($instances as $instance) {
            $oldid = $instance->id;
            unset($instance->id);
            $instance->subpagepattern = (string)$topageid;
            $instance->timecreated = time();
            $instance->timemodified = $instance->timecreated;
            $newid = $DB->insert_record('block_instances', $instance);
            $idmap[$oldid] = $newid;
            // Let the block copy any of its own instance config (for example a list of pinned course ids).
            $blockobj = \block_instance($instance->blockname, (object)array_merge((array)$instance, ['id' => $newid]));
            if ($blockobj && method_exists($blockobj, 'instance_copy')) {
                $blockobj->instance_copy($oldid);
            }
        }
        if (!$idmap) {
            return;
        }
        $positions = $DB->get_records('block_positions', ['contextid' => $syscontextid, 'subpage' => (string)$frompageid]);
        foreach ($positions as $position) {
            if (!isset($idmap[$position->blockinstanceid])) {
                continue;
            }
            unset($position->id);
            $position->blockinstanceid = $idmap[$position->blockinstanceid];
            $position->subpage = (string)$topageid;
            $DB->insert_record('block_positions', $position);
        }
    }

    /**
     * Delete every block on a page (template or personal), ready to copy a fresh set onto it.
     *
     * @param int $pageid my_pages.id
     * @param int $contextid the blocks' parentcontextid (system context for a template, the user's own
     *        context for a personal Dashboard)
     */
    protected static function clear_blocks(int $pageid, int $contextid): void {
        global $DB;
        $DB->delete_records('block_positions', ['contextid' => $contextid, 'subpage' => (string)$pageid]);
        $instanceids = $DB->get_fieldset_select(
            'block_instances',
            'id',
            'parentcontextid = ? AND pagetypepattern = ? AND subpagepattern = ?',
            [$contextid, self::PAGETYPE, (string)$pageid]
        );
        foreach ($instanceids as $instanceid) {
            blocks_delete_instance($DB->get_record('block_instances', ['id' => $instanceid]));
        }
    }

    /**
     * Called on login. The very first time a person reaches their Dashboard, Moodle would otherwise build it
     * from its own single built-in default; this gets in ahead of that and seeds it from the person's role
     * template instead. A person who already has a personal Dashboard (whether self-customised or already
     * seeded) is left alone.
     *
     * @param int $userid
     */
    public static function apply_if_first_visit(int $userid): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/my/lib.php');
        $exists = $DB->record_exists('my_pages', ['userid' => $userid, 'private' => MY_PAGE_PRIVATE, 'name' => MY_PAGE_DEFAULT]);
        if ($exists) {
            return;
        }
        self::apply_to_user($userid);
    }

    /**
     * Give one person a fresh personal Dashboard copied from their role's current template, replacing anything
     * they already had.
     *
     * @param int $userid
     * @param string|null $role pass the role when already known, to avoid recomputing it
     */
    public static function apply_to_user(int $userid, ?string $role = null): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/my/lib.php');
        $role = $role ?? self::role_for($userid);
        $template = self::template_page($role);
        $usercontext = \context_user::instance($userid)->id;
        $personal = $DB->get_record('my_pages', ['userid' => $userid, 'private' => MY_PAGE_PRIVATE, 'name' => MY_PAGE_DEFAULT]);
        if ($personal) {
            self::clear_blocks($personal->id, $usercontext);
        } else {
            $personal = new \stdClass();
            $personal->userid = $userid;
            $personal->private = MY_PAGE_PRIVATE;
            $personal->name = MY_PAGE_DEFAULT;
            $personal->sortorder = 0;
            $personal->id = $DB->insert_record('my_pages', $personal);
        }
        // Copy from the system-context template onto the user's own context page.
        self::copy_blocks_cross_context($template->id, context_system::instance()->id, $personal->id, $usercontext);
    }

    /**
     * Copy a page's blocks to another page that may sit in a different context (used when pushing a role
     * template onto a real person's own Dashboard).
     *
     * @param int $frompageid
     * @param int $fromcontextid
     * @param int $topageid
     * @param int $tocontextid
     */
    protected static function copy_blocks_cross_context(
        int $frompageid,
        int $fromcontextid,
        int $topageid,
        int $tocontextid
    ): void {
        global $DB;
        $instances = $DB->get_records('block_instances', [
            'parentcontextid' => $fromcontextid,
            'pagetypepattern' => self::PAGETYPE,
            'subpagepattern' => (string)$frompageid,
        ]);
        $idmap = [];
        foreach ($instances as $instance) {
            $oldid = $instance->id;
            unset($instance->id);
            $instance->parentcontextid = $tocontextid;
            $instance->subpagepattern = (string)$topageid;
            $instance->timecreated = time();
            $instance->timemodified = $instance->timecreated;
            $newid = $DB->insert_record('block_instances', $instance);
            $idmap[$oldid] = $newid;
            $blockobj = \block_instance($instance->blockname, (object)array_merge((array)$instance, ['id' => $newid]));
            if ($blockobj && method_exists($blockobj, 'instance_copy')) {
                $blockobj->instance_copy($oldid);
            }
            // Carry over any capability overrides set on the template block (rare on a Dashboard block, but
            // matches what Moodle's own my_copy_page() does).
            $oldcontext = \context_block::instance($oldid);
            $newcontext = \context_block::instance($newid);
            $overrides = $DB->get_records('role_capabilities', ['contextid' => $oldcontext->id]);
            foreach ($overrides as $override) {
                unset($override->id);
                $override->contextid = $newcontext->id;
                $override->timemodified = time();
                $DB->insert_record('role_capabilities', $override);
            }
        }
        if (!$idmap) {
            return;
        }
        $positions = $DB->get_records('block_positions', ['contextid' => $fromcontextid, 'subpage' => (string)$frompageid]);
        foreach ($positions as $position) {
            if (!isset($idmap[$position->blockinstanceid])) {
                continue;
            }
            unset($position->id);
            $position->contextid = $tocontextid;
            $position->blockinstanceid = $idmap[$position->blockinstanceid];
            $position->subpage = (string)$topageid;
            $DB->insert_record('block_positions', $position);
        }
    }

    /**
     * Push a role's current template onto every existing person who holds that role, replacing their personal
     * Dashboard (customised or not) with the template as it stands right now.
     *
     * @param string $role one of self::ROLES
     * @param progress_bar|null $progressbar shown while working through the user list, same as Moodle's own
     *        "Reset Dashboard for all users"
     * @return int how many Dashboards were reset
     */
    public static function reset_role_for_all_users(string $role, ?progress_bar $progressbar = null): int {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/my/lib.php');
        // Make sure the template exists (and is seeded) before anyone is pointed at it.
        self::template_page($role);
        $guestid = (int)($CFG->siteguest ?? 1);
        $select = 'deleted = 0 AND suspended = 0 AND id <> ?';
        $rs = $DB->get_recordset_select('user', $select, [$guestid], '', 'id');
        $total = $DB->count_records_select('user', $select, [$guestid]);
        $done = 0;
        $reset = 0;
        foreach ($rs as $user) {
            $done++;
            if ($progressbar) {
                $progressbar->update($done, max($total, 1), get_string('dashdefaults_resetprogress', 'theme_lmslabs'));
            }
            if (self::role_for((int)$user->id) === $role) {
                self::apply_to_user((int)$user->id, $role);
                $reset++;
            }
        }
        $rs->close();
        return $reset;
    }

    /**
     * Human label for a role, for headings and buttons.
     *
     * @param string $role
     * @return string
     */
    public static function role_label(string $role): string {
        return get_string('dashdefaults_role_' . $role, 'theme_lmslabs');
    }

    /**
     * Prepare $PAGE to edit (or just view) a role's template Dashboard, exactly the way Moodle's own
     * my/indexsys.php prepares the single site-wide default. Call this, then render the 'content' block
     * region, then footer.
     *
     * @param moodle_page $page
     * @param string $role one of self::ROLES
     * @return \stdClass the my_pages row now wired to $page->blocks
     */
    public static function setup_page(moodle_page $page, string $role): \stdClass {
        $template = self::template_page($role);
        $page->blocks->add_region('content');
        $page->blocks->set_default_region('content');
        $page->set_subpage((string)$template->id);
        $page->set_blocks_editing_capability('theme/lmslabs:managedashboarddefaults');
        return $template;
    }
}
