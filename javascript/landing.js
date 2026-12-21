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
 * Course landing page: trailer, copy link, expand all, in-page nav, long descriptions, mobile buy bar.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var root = document.querySelector('[data-ll-landing]');
    if (!root) {
        return;
    }

    // Trailer: the video only loads when someone asks for it.
    var media = root.querySelector('[data-ll-video]');
    var play = root.querySelector('[data-ll-play]');
    if (media && play) {
        play.addEventListener('click', function() {
            var frame = document.createElement('iframe');
            frame.src = media.getAttribute('data-ll-video');
            frame.title = play.getAttribute('aria-label');
            frame.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            frame.allowFullscreen = true;
            media.innerHTML = '';
            media.appendChild(frame);
        });
    }

    // Copy the page link.
    root.querySelectorAll('[data-ll-copy]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var url = btn.getAttribute('data-ll-copy');
            var label = btn.querySelector('span');
            var before = label ? label.textContent : '';
            var done = function() {
                if (label) {
                    label.textContent = btn.getAttribute('data-done');
                    setTimeout(function() {
                        label.textContent = before;
                    }, 1800);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(done, done);
            } else {
                var t = document.createElement('textarea');
                t.value = url;
                document.body.appendChild(t);
                t.select();
                try {
                    document.execCommand('copy');
                } catch (e) {
                    // Nothing else to try.
                }
                t.remove();
                done();
            }
        });
    });

    // Expand or collapse every curriculum section.
    var expand = root.querySelector('[data-ll-expand]');
    if (expand) {
        var sections = root.querySelectorAll('#ll-lp-curriculum details');
        var sync = function() {
            var allopen = Array.prototype.every.call(sections, function(d) {
                return d.open;
            });
            expand.textContent = expand.getAttribute(allopen ? 'data-close' : 'data-open');
            expand.setAttribute('aria-expanded', allopen ? 'true' : 'false');
        };
        expand.addEventListener('click', function() {
            var allopen = Array.prototype.every.call(sections, function(d) {
                return d.open;
            });
            sections.forEach(function(d) {
                d.open = !allopen;
            });
            sync();
        });
        sections.forEach(function(d) {
            d.addEventListener('toggle', sync);
        });
        sync();
    }

    // Long course descriptions fold, with Show more.
    var prose = root.querySelector('[data-ll-clamp]');
    var more = root.querySelector('[data-ll-more]');
    if (prose && more && prose.scrollHeight > 260) {
        prose.classList.add('is-clamped');
        more.hidden = false;
        more.setAttribute('aria-expanded', 'false');
        more.addEventListener('click', function() {
            var clamped = prose.classList.toggle('is-clamped');
            more.textContent = more.getAttribute(clamped ? 'data-more' : 'data-less');
            more.setAttribute('aria-expanded', clamped ? 'false' : 'true');
        });
    }

    // In-page nav: highlight the section in view.
    var nav = root.querySelector('[data-ll-lp-nav]');
    if (nav && 'IntersectionObserver' in window) {
        var pills = nav.querySelectorAll('[data-target]');
        var select = function(id) {
            pills.forEach(function(p) {
                var on = p.getAttribute('data-target') === id;
                p.classList.toggle('mds-nav-pill--selected', on);
                if (on) {
                    p.setAttribute('aria-current', 'true');
                } else {
                    p.removeAttribute('aria-current');
                }
            });
        };
        var visible = {};
        var io = new IntersectionObserver(function(entries) {
            entries.forEach(function(e) {
                visible[e.target.id] = e.isIntersecting ? e.intersectionRatio : 0;
            });
            var best = null;
            pills.forEach(function(p) {
                var id = p.getAttribute('data-target');
                if (best === null && visible[id] > 0) {
                    best = id;
                }
            });
            if (best) {
                select(best);
            }
        }, {rootMargin: '-120px 0px -45% 0px', threshold: [0, 0.01, 0.5]});
        pills.forEach(function(p) {
            var el = document.getElementById(p.getAttribute('data-target'));
            if (el) {
                io.observe(el);
            }
        });
        select(pills[0].getAttribute('data-target'));
    }

    // Phones: a buy bar slides in once the enrol card has scrolled away.
    var bar = root.querySelector('[data-ll-mobilebar]');
    var card = root.querySelector('.ll-lp-buy');
    if (bar && card && 'IntersectionObserver' in window) {
        new IntersectionObserver(function(entries) {
            var e = entries[0];
            bar.classList.toggle('is-visible', !e.isIntersecting && e.boundingClientRect.top < 0);
        }).observe(card);
    }
})();
