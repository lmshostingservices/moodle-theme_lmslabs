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
 * Import: search course cards, pick one, import.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';
    var start = function() {
        var form = document.querySelector('[data-ll-im]');
        if (!form) {
            return;
        }
        var cards = Array.prototype.slice.call(form.querySelectorAll('[data-im-card]'));
        var bar = form.querySelector('[data-im-bar]');
        form.querySelector('[data-im-q]').addEventListener('input', function(e) {
            var q = e.target.value.trim().toLowerCase();
            var shown = 0;
            cards.forEach(function(c) {
                c.hidden = q && c.getAttribute('data-search').indexOf(q) === -1;
                shown += c.hidden ? 0 : 1;
            });
            form.querySelector('[data-im-none]').hidden = shown > 0;
        });
        form.addEventListener('change', function(e) {
            if (e.target.matches('[data-im-pick]')) {
                bar.hidden = false;
                form.querySelector('[data-im-name]').textContent = e.target.getAttribute('data-name');
            }
            if (e.target.matches('[data-im-replace]')) {
                form.querySelector('[data-im-go]').classList.toggle('btn-danger', e.target.checked);
            }
        });
        form.addEventListener('submit', function() {
            form.querySelector('[data-im-go]').disabled = true;
            form.querySelector('[data-im-busy]').hidden = false;
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
