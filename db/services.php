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
 * Web services the theme's pages call through core/ajax.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'theme_lmslabs_accent' => [
        'classname' => \theme_lmslabs\external\accent::class,
        'description' => 'Change the site colour',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_badges' => [
        'classname' => \theme_lmslabs\external\badges::class,
        'description' => 'Course badges: switch on or off, list people, award',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_calendar' => [
        'classname' => \theme_lmslabs\external\calendar::class,
        'description' => 'Calendar events and reminders',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_gradebook' => [
        'classname' => \theme_lmslabs\external\gradebook::class,
        'description' => 'Save a mark or gradebook display choices',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_manage' => [
        'classname' => \theme_lmslabs\external\manage::class,
        'description' => 'Course and category visibility, moving and ordering',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_members' => [
        'classname' => \theme_lmslabs\external\members::class,
        'description' => 'Group and cohort members',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_messages' => [
        'classname' => \theme_lmslabs\external\messages::class,
        'description' => 'Messages page contact panel and course messages',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_overrides' => [
        'classname' => \theme_lmslabs\external\overrides::class,
        'description' => 'Assignment and quiz overrides',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_participants' => [
        'classname' => \theme_lmslabs\external\participants::class,
        'description' => 'Course participants actions',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_prefs' => [
        'classname' => \theme_lmslabs\external\prefs::class,
        'description' => 'Save one of your own preferences',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_programs' => [
        'classname' => \theme_lmslabs\external\programs::class,
        'description' => 'My courses programmes',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_search' => [
        'classname' => \theme_lmslabs\external\search::class,
        'description' => 'Top bar search',
        'type' => 'read',
        'ajax' => true,
        'loginrequired' => true,
    ],
    'theme_lmslabs_shortcuts' => [
        'classname' => \theme_lmslabs\external\shortcuts::class,
        'description' => 'Top bar shortcuts',
        'type' => 'write',
        'ajax' => true,
        'loginrequired' => true,
    ],
];
