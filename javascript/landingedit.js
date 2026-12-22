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
 * Landing page editor: live preview while typing, save without leaving the page, one-click on/off.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var root = document.querySelector('[data-ll-lpe]');
    if (!root) {
        return;
    }
    var form = root.querySelector('[data-ll-lpe-form]');
    var frame = root.querySelector('[data-ll-lpe-frame]');
    var iframe = frame.querySelector('iframe');
    var status = root.querySelector('[data-ll-lpe-status]');
    var save = root.querySelector('[data-ll-lpe-save]');
    var toggle = root.querySelector('[data-ll-lpe-switch]');
    var str = function(id, a) {
        return (window.M && M.util) ? M.util.get_string(id, 'theme_lmslabs', a) : id;
    };
    var dirty = false;
    var timer = null;
    var scrollY = 0;

    // The preview is the real landing page, rendered from what is in the form right now (nothing is saved).
    var refresh = function() {
        try {
            scrollY = iframe.contentWindow ? iframe.contentWindow.scrollY : 0;
        } catch (e) {
            scrollY = 0;
        }
        frame.classList.add('is-loading');
        form.submit();
    };
    iframe.addEventListener('load', function() {
        frame.classList.remove('is-loading');
        try {
            if (scrollY) {
                iframe.contentWindow.scrollTo(0, scrollY);
            }
            // Links in the preview open in a new tab so the editor stays put.
            iframe.contentDocument.querySelectorAll('a[href]').forEach(function(a) {
                a.target = '_blank';
                a.rel = 'noopener';
            });
        } catch (e) {
            // Cross-origin preview: nothing to adjust.
        }
    });
    form.addEventListener('input', function(e) {
        if (e.target === toggle) {
            return;
        }
        dirty = true;
        status.textContent = str('lpe_unsaved');
        status.classList.remove('is-saved');
        clearTimeout(timer);
        timer = setTimeout(refresh, 450);
    });
    form.addEventListener('change', function(e) {
        if (e.target.type === 'radio' || e.target.type === 'checkbox') {
            if (e.target === toggle) {
                return;
            }
            clearTimeout(timer);
            refresh();
        }
    });

    var post = function(action, extra) {
        var body = new FormData(form);
        body.append('action', action);
        Object.keys(extra || {}).forEach(function(k) {
            body.set(k, extra[k]);
        });
        return fetch(root.getAttribute('data-action'), {method: 'POST', body: body, credentials: 'same-origin'})
            .then(function(r) {
                if (!r.ok) {
                    throw new Error(r.status);
                }
                return r.json();
            });
    };

    save.addEventListener('click', function() {
        save.disabled = true;
        status.textContent = str('lpe_saving');
        post('save').then(function(res) {
            dirty = false;
            status.textContent = res.saved;
            status.classList.add('is-saved');
            refresh();
        }).catch(function() {
            status.textContent = str('lpe_savefailed');
        }).then(function() {
            save.disabled = false;
        });
    });

    // The switch applies at once, as an MDS Switch should.
    toggle.addEventListener('change', function() {
        var on = toggle.checked;
        post('toggle', {enabled: on ? 1 : 0}).then(function() {
            status.textContent = str(on ? 'lpe_nowon' : 'lpe_nowoff');
            status.classList.add('is-saved');
            refresh();
        }).catch(function() {
            toggle.checked = !on;
            status.textContent = str('lpe_savefailed');
        });
    });

    // Show the preview as a desktop visitor would see it (1280px wide), scaled to fit the panel.
    var fit = function() {
        var w = frame.clientWidth;
        frame.style.setProperty('--ll-lpe-scale', w > 0 && w < 1280 ? (w / 1280).toFixed(4) : '1');
    };
    if ('ResizeObserver' in window) {
        new ResizeObserver(fit).observe(frame);
    }
    fit();

    window.addEventListener('beforeunload', function(e) {
        if (dirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    refresh();
})();
