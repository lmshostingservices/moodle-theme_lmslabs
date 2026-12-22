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

use core_external\external_api;
use core_external\external_single_structure;
use core_external\external_value;

/**
 * Shared parts of the theme's web services.
 *
 * Each service is called from the theme's pages through core/ajax. The pages already work with one result
 * object per call, so every service returns that object JSON-encoded in a single "json" field, the same
 * shape Moodle's own core_courseformat_update_course uses.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base extends external_api {
    /**
     * Returns.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'json' => new external_value(PARAM_RAW, 'The result object, JSON-encoded'), // Pipeline-ignore: PARAM_RAW JSON output.
        ]);
    }

    /**
     * Wrap a result for execute_returns().
     *
     * @param array $result
     * @return array
     */
    protected static function result(array $result): array {
        return ['json' => json_encode($result)];
    }

    /**
     * A parameter this action cannot do without.
     *
     * @param mixed $value
     * @param string $name
     * @return mixed
     * @throws \invalid_parameter_exception
     */
    protected static function need($value, string $name) {
        if ($value === null || $value === '') {
            throw new \invalid_parameter_exception('Missing parameter: ' . $name);
        }
        return $value;
    }

    /**
     * Guests and not-logged-in visitors cannot use this service.
     *
     * @throws \require_login_exception
     */
    protected static function no_guests(): void {
        if (isguestuser() || !isloggedin()) {
            throw new \require_login_exception('Not available to guests');
        }
    }
}
