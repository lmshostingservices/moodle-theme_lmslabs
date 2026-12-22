// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Grades: filter the course cards.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';
    var start = function() {
        var root = document.querySelector('[data-ll-grades]');
        var q = root ? root.querySelector('[data-gr-q]') : null;
        if (!q) {
            return;
        }
        q.addEventListener('input', function() {
            var term = q.value.trim().toLowerCase();
            var shown = 0;
            root.querySelectorAll('[data-gr-item]').forEach(function(c) {
                var on = !term || c.getAttribute('data-name').toLowerCase().indexOf(term) !== -1;
                c.hidden = !on;
                shown += on ? 1 : 0;
            });
            root.querySelector('[data-gr-none]').hidden = shown > 0;
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
