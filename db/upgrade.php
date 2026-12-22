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
 * Upgrade steps.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_theme_lmslabs_upgrade($oldversion) {
    if ($oldversion < 2026110101) {
        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026110101, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110102) {
        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026110102, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110103) {
        global $DB;
        $dbman = $DB->get_manager();

        $table = new xmldb_table('theme_lmslabs_pgroup');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        $table = new xmldb_table('theme_lmslabs_pcourse');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('groupid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('hidden', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('delay', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('requireprev', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026110103, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110104) {
        global $DB;
        $dbman = $DB->get_manager();

        $table = new xmldb_table('theme_lmslabs_program');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('description', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('audience', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('sortorder', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Headings belong to a program.
        $table = new xmldb_table('theme_lmslabs_pgroup');
        $field = new xmldb_field('programid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('programid', XMLDB_INDEX_NOTUNIQUE, ['programid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // A course can sit in several programs.
        $table = new xmldb_table('theme_lmslabs_pcourse');
        $key = new xmldb_key('courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
        $dbman->drop_key($table, $key);
        $field = new xmldb_field('programid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'id');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $key = new xmldb_key('courseid', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $dbman->add_key($table, $key);
        $index = new xmldb_index('programcourse', XMLDB_INDEX_UNIQUE, ['programid', 'courseid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        // Anything set up already becomes one program for everyone.
        if ($DB->record_exists('theme_lmslabs_pcourse', [])) {
            $pid = $DB->insert_record(
                'theme_lmslabs_program',
                (object)[
                'name' => get_string('mycourses'), 'description' => '',
                'audience' => json_encode(['everyone' => true]), 'sortorder' => 1, 'timemodified' => time(),
                ]
            );
            $DB->set_field('theme_lmslabs_pcourse', 'programid', $pid);
            $DB->set_field('theme_lmslabs_pgroup', 'programid', $pid);
        }
        upgrade_plugin_savepoint(true, 2026110104, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110108) {
        global $DB;
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_lmslabs_view');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('page', XMLDB_TYPE_CHAR, '32', null, XMLDB_NOTNULL, null, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('params', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('isdefault', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('userpage', XMLDB_INDEX_NOTUNIQUE, ['userid', 'page']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026110108, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110109) {
        // Site Owners may open the Speed Up tool (read-only) when it is installed.
        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026110109, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110300) {
        // This step used to move every course onto the AI course format. Courses are no longer changed
        // automatically: an administrator does that on the Hosting page, after confirming.
        upgrade_plugin_savepoint(true, 2026110300, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110400) {
        global $DB;
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_lmslabs_tenant');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('name', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('idnumber', XMLDB_TYPE_CHAR, '100', null, XMLDB_NOTNULL, null, null);
        $table->add_field('cohortid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('color', XMLDB_TYPE_CHAR, '7', null, null, null, null);
        $table->add_field('sitename', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('logo', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('idnumber', XMLDB_INDEX_UNIQUE, ['idnumber']);
        $table->add_index('cohortid', XMLDB_INDEX_NOTUNIQUE, ['cohortid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_plugin_savepoint(true, 2026110400, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026110600) {
        // Tenants and branding moved to the LMS Labs Cohort branding plugin.
        global $DB;
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_lmslabs_tenant');
        if ($dbman->table_exists($table)) {
            $dbman->drop_table($table);
        }
        $fs = get_file_storage();
        $fs->delete_area_files(context_system::instance()->id, 'theme_lmslabs', 'tenantlogo');
        upgrade_plugin_savepoint(true, 2026110600, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026111300) {
        // Site Owners may set the default top bar shortcuts for teachers and students.
        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026111300, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026112600) {
        // Moodle Design System alignment: sites still on the old default accent or text size move to the
        // MDS defaults (Moodle blue, 16px body text). Any colour or size someone chose stays as it is.
        $accent = strtolower((string)get_config('theme_lmslabs', 'brandcolor'));
        if ($accent === '' || $accent === '#2563eb') {
            set_config('brandcolor', '#0f6cbf', 'theme_lmslabs');
        }
        $size = (string)get_config('theme_lmslabs', 'fontsize');
        if ($size === '' || $size === '15') {
            set_config('fontsize', 16, 'theme_lmslabs');
        }
        theme_reset_all_caches();
        upgrade_plugin_savepoint(true, 2026112600, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026120301) {
        // Course landing pages (one row per course that has one).
        global $DB;
        $dbman = $DB->get_manager();
        $table = new xmldb_table('theme_lmslabs_landing');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('enabled', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('tagline', XMLDB_TYPE_CHAR, '255', null, null, null, null);
        $table->add_field('outcomes', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('audience', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('requirements', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('duration', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('level', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('delivery', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('price', XMLDB_TYPE_CHAR, '64', null, null, null, null);
        $table->add_field('videourl', XMLDB_TYPE_CHAR, '1333', null, null, null, null);
        $table->add_field('faq', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('showcurriculum', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('showteachers', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('showrelated', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('showlearners', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('courseid', XMLDB_KEY_FOREIGN_UNIQUE, ['courseid'], 'course', ['id']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        theme_reset_all_caches();
        upgrade_plugin_savepoint(true, 2026120301, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026121600) {
        // Dashboard defaults: Site Owners get the new capability automatically.
        \theme_lmslabs\local\siteowner::ensure_role();
        upgrade_plugin_savepoint(true, 2026121600, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026121601) {
        // This step once carried over the old footer bar setting. The bar has since been removed (1.9.0).
        unset_config('hidepromo', 'theme_lmslabs');
        upgrade_plugin_savepoint(true, 2026121601, 'theme', 'lmslabs');
    }
    if ($oldversion < 2026122102) {
        // Remember which Site Owner role is the theme's own, so it never takes over someone else's role.
        \theme_lmslabs\local\siteowner::adopt_existing();
        // Copying site notices to Site Owners is now opt-in, and only for a few safe notice types.
        set_config('forwardadminmail', 0, 'theme_lmslabs');
        // Courses are no longer moved onto the AI course format automatically.
        unset_config('aiformatapplied', 'theme_lmslabs');
        // The LMS Labs footer bar and the add-ons menu have been removed, so their settings go too.
        unset_config('showpromo', 'theme_lmslabs');
        unset_config('showaddons', 'theme_lmslabs');
        theme_reset_all_caches();
        upgrade_plugin_savepoint(true, 2026122102, 'theme', 'lmslabs');
    }
    return true;
}
