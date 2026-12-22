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
 * LMS Labs theme interactions: sidebar, command search, one-click site colour, blocks panel.
 *
 * Plain JavaScript so it needs no build step and behaves the same on every supported Moodle version.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

// One heading per page: hide a heading in the page body that repeats the page title shown above it.
var dedupeHeadings = function() {
    var norm = function(el) {
        return (el.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
    };
    var top = document.querySelector('.ll-ptitle h1, #page-header h1, #page-header h2, .page-header-headings h1');
    var main = document.getElementById('region-main');
    if (!top || !main) {
        return;
    }
    var title = norm(top);
    if (!title) {
        return;
    }
    var heads = main.querySelectorAll('h1, h2, h3');
    for (var i = 0; i < heads.length && i < 4; i++) {
        var h = heads[i];
        if (h === top || top.contains(h) || h.closest('.ll-ptitle, #page-header, form, fieldset, .card, .modal, details, [data-ll-keep-heading]')) {
            continue;
        }
        if (norm(h) === title) {
            h.classList.add('ll-dupe-heading');
            h.setAttribute('hidden', 'hidden');
            break;
        }
    }
};

// Instant feedback on every navigation: the clicked menu item lights up and a thin bar starts straight away,
// so a page change feels immediate while the next page loads.
var switchFeedback = function() {
    var busy = false;
    document.addEventListener('click', function(e) {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || busy) {
            return;
        }
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || (a.target && a.target !== '_self') || a.hasAttribute('download') || a.hasAttribute('data-toggle') ||
                a.hasAttribute('data-bs-toggle') || a.getAttribute('role') === 'button') {
            return;
        }
        var href = a.getAttribute('href') || '';
        if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel):/i.test(href)) {
            return;
        }
        var url;
        try {
            url = new URL(a.href, window.location.href);
        } catch (err) {
            return;
        }
        if (url.origin !== window.location.origin || (url.pathname === window.location.pathname &&
                url.search === window.location.search)) {
            return;
        }
        busy = true;
        window.setTimeout(function() {
            busy = false;
        }, 3000);
        var link = a.closest('.ll-link');
        if (link) {
            document.querySelectorAll('.ll-nav .ll-link.is-active').forEach(function(el) {
                el.classList.remove('is-active');
            });
            link.classList.add('is-active');
        }
        var bar = document.createElement('div');
        bar.className = 'll-switchbar';
        document.body.appendChild(bar);
        document.body.classList.add('ll-navigating');
    });
    // Coming back with the browser Back button must not keep the bar.
    window.addEventListener('pageshow', function() {
        busy = false;
        document.body.classList.remove('ll-navigating');
        document.querySelectorAll('.ll-switchbar').forEach(function(el) {
            el.remove();
        });
    });
};

var start = function() {
    dedupeHeadings();
    switchFeedback();
    var cfgEl = document.getElementById('ll-config');
    if (!cfgEl) {
        return;
    }
    var cfg = {};
    try {
        cfg = JSON.parse(cfgEl.textContent);
    } catch (e) {
        return;
    }
    var doc = document.documentElement;
    var body = document.body;
    var isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent);

    var store = {
        get: function(k) {
            try {
                return window.localStorage.getItem(k);
            } catch (e) {
                return null;
            }
        },
        set: function(k, v) {
            try {
                window.localStorage.setItem(k, v);
            } catch (e) {
                // Storage unavailable: preference simply isn't remembered.
            }
        }
    };

    var str = function(key, a) {
        var s = (cfg.str && cfg.str[key]) || key;
        return a === undefined ? s : s.replace('{$a}', a);
    };

    // Keyboard hint.
    document.querySelectorAll('[data-ll-kbd]').forEach(function(k) {
        k.textContent = isMac ? '⌘K' : 'Ctrl K';
    });

    // Sidebar collapse (desktop) and slide-over (mobile).
    var setCollapsed = function(on) {
        doc.classList.toggle('ll-collapsed', on);
        store.set('ll-collapsed', on ? '1' : '0');
    };
    var setNavOpen = function(on) {
        body.classList.toggle('ll-nav-open', on);
    };

    // Collapsible groups, remembered per group; a group holding the current page always opens.
    document.querySelectorAll('.ll-group.is-collapsible').forEach(function(group) {
        var key = 'll-group-' + group.getAttribute('data-group');
        var saved = store.get(key);
        var closeIt = saved === '0' || (saved === null && group.classList.contains('start-closed'));
        if (closeIt && !group.classList.contains('has-active')) {
            group.classList.add('is-closed');
            var btn = group.querySelector('.ll-group-label');
            if (btn) {
                btn.setAttribute('aria-expanded', 'false');
            }
        }
    });

    // Expandable items remember being open; the one holding the current page is always open.
    document.querySelectorAll('.ll-has-sub').forEach(function(li) {
        if (!li.classList.contains('is-open') && store.get('ll-sub-' + li.getAttribute('data-sub')) === '1') {
            li.classList.add('is-open');
            li.querySelector('[data-ll-action="sub"]').setAttribute('aria-expanded', 'true');
        }
    });

    // Keep the active link in view inside the sidebar.
    var active = document.querySelector('.ll-link.is-active, .ll-sublink.is-active');
    var navScroller = document.querySelector('.ll-nav');
    if (active && navScroller) {
        var top = active.offsetTop - navScroller.clientHeight / 2;
        if (top > 0) {
            navScroller.scrollTop = top;
        }
    }

    // Blocks panel.
    var setBlocks = function(open) {
        var region = document.querySelector('[data-ll-body]');
        if (!region) {
            return;
        }
        region.classList.toggle('blocks-open', open);
        document.querySelectorAll('.ll-blocks-btn').forEach(function(b) {
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        if (window.require) {
            window.require(['core/ajax'], function(Ajax) {
                Ajax.call([{
                    methodname: 'core_user_update_user_preferences',
                    args: {preferences: [{type: 'drawer-open-block', value: open ? 1 : 0}]}
                }])[0].catch(function() {
                    // Preference not saved; the panel still toggles.
                });
            });
        }
    };

    // ---------- Site colour ----------
    var accentWrap = document.querySelector('[data-ll-accent]');
    var accentPop = accentWrap ? accentWrap.querySelector('.ll-accent-pop') : null;
    var accentBtn = accentWrap ? accentWrap.querySelector('.ll-accent-btn') : null;

    var hexToRgb = function(hex) {
        var n = parseInt(hex.slice(1), 16);
        return [(n >> 16) & 255, (n >> 8) & 255, n & 255].join(',');
    };
    var applyAccent = function(hex) {
        // Set the two colour variables only, so the font, size and cohort variables in #ll-accent stay.
        document.documentElement.style.setProperty('--ll-accent', hex);
        document.documentElement.style.setProperty('--ll-accent-rgb', hexToRgb(hex));
        var hexLabel = document.querySelector('[data-ll-hex]');
        if (hexLabel) {
            hexLabel.textContent = hex;
        }
        document.querySelectorAll('.ll-swatch').forEach(function(sw) {
            var on = sw.getAttribute('data-hex') === hex;
            sw.classList.toggle('is-selected', on);
            sw.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
    };
    var saveTimer = null;
    var saveAccent = function(hex) {
        applyAccent(hex);
        clearTimeout(saveTimer);
        saveTimer = setTimeout(function() {
            var data = new FormData();
            data.append('sesskey', cfg.sesskey);
            data.append('hex', hex);
            window.LLApi.call('accent', data)
                .then(function(r) {
                    return r.json();
                })
                .then(function(res) {
                    if (!res || !res.ok) {
                        throw new Error('fail');
                    }
                    toast(str('saved'));
                })
                .catch(function() {
                    toast(str('savefailed'), true);
                });
        }, 250);
    };
    var setAccentOpen = function(open) {
        if (!accentPop) {
            return;
        }
        accentPop.hidden = !open;
        accentBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            var sel = accentPop.querySelector('.ll-swatch.is-selected') || accentPop.querySelector('.ll-swatch');
            if (sel) {
                sel.focus();
            }
        }
    };
    if (accentPop) {
        accentPop.addEventListener('click', function(e) {
            var sw = e.target.closest('.ll-swatch');
            if (sw) {
                saveAccent(sw.getAttribute('data-hex'));
                var custom = accentPop.querySelector('[data-ll-custom]');
                if (custom) {
                    custom.value = sw.getAttribute('data-hex');
                }
            }
        });
        var custom = accentPop.querySelector('[data-ll-custom]');
        if (custom) {
            custom.addEventListener('input', function() {
                applyAccent(custom.value.toLowerCase());
            });
            custom.addEventListener('change', function() {
                saveAccent(custom.value.toLowerCase());
            });
        }
    }

    // Toast, using Moodle's own when available.
    var toast = function(message, error) {
        if (window.require) {
            window.require(['core/toast'], function(Toast) {
                Toast.add(message, {type: error ? 'danger' : 'success'});
            });
        }
    };

    // ---------- Command search ----------
    var pal = document.querySelector('[data-ll-palette]');
    var palInput = pal ? pal.querySelector('[data-ll-palette-input]') : null;
    var palList = pal ? pal.querySelector('[data-ll-palette-list]') : null;
    var palItems = [];
    var palIndex = 0;
    var lastFocus = null;

    var escapeHtml = function(s) {
        return String(s).replace(/[&<>"']/g, function(c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    };
    var iconFor = function(key) {
        var link = document.querySelector('.ll-link[data-key="' + key + '"] svg') ||
            document.querySelector('.ll-sublink[data-key="' + key + '"]') &&
            document.querySelector('.ll-sublink[data-key="' + key + '"]').closest('.ll-has-sub').querySelector('.ll-link svg');
        return link ? link.outerHTML : '';
    };
    var searchIcon = (document.querySelector('.ll-search-trigger svg') || {outerHTML: ''}).outerHTML;

    var score = function(text, q) {
        text = text.toLowerCase();
        if (!q) {
            return 1;
        }
        var idx = text.indexOf(q);
        if (idx === 0) {
            return 100;
        }
        if (idx > 0) {
            return 80 - idx;
        }
        // Loose subsequence match.
        var t = 0;
        for (var i = 0; i < q.length; i++) {
            t = text.indexOf(q[i], t);
            if (t < 0) {
                return 0;
            }
            t++;
        }
        return 10;
    };

    // Where the person is: inside a course, search that course first; Tab (or the switch) widens to the whole site.
    var scope = 'site';
    var scopeBox = pal ? pal.querySelector('[data-ll-palette-scope]') : null;
    var live = [];
    var liveTimer = null;
    var liveSeq = 0;
    var setScope = function(s) {
        scope = s;
        try {
            window.sessionStorage.setItem('ll-scope', s);
        } catch (e) {
            // Ignore.
        }
        if (scopeBox) {
            scopeBox.querySelectorAll('[data-pal-scope]').forEach(function(b) {
                b.classList.toggle('is-on', b.getAttribute('data-pal-scope') === s);
            });
        }
        palInput.placeholder = s === 'course' && cfg.course ? str('placeholdercourse', cfg.course.name) : palInput.getAttribute('data-site-ph');
    };
    var fetchLive = function() {
        var raw = palInput.value.trim();
        var seq = ++liveSeq;
        live = [];
        if (raw.length < 2 || !cfg.searchAjax) {
            return;
        }
        var body = new URLSearchParams({q: raw, scope: scope, courseid: cfg.course ? cfg.course.id : 0, sesskey: cfg.sesskey});
        window.LLApi.call('search', body).then(function(r) {
            return r.json();
        }).then(function(r) {
            if (seq !== liveSeq || !r.items) {
                return;
            }
            live = r.items;
            renderPalette(true);
        }).catch(function() {
            // Offline or blocked: the page results still work.
        });
    };

    var renderPalette = function(keepLive) {
        var q = palInput.value.trim().toLowerCase();
        var raw = palInput.value.trim();
        if (keepLive !== true) {
            live = [];
            window.clearTimeout(liveTimer);
            liveTimer = window.setTimeout(fetchLive, 180);
        }
        var results = (cfg.palette || []).filter(function(item) {
            return scope !== 'course' || item.s === 'c';
        }).map(function(item) {
            var s = Math.max(score(item.n, q), q ? score(item.g + ' ' + item.n, q) - 5 : 0);
            return {item: item, s: s};
        }).filter(function(r) {
            return r.s > 0;
        }).sort(function(a, b) {
            return b.s - a.s;
        }).slice(0, q ? 9 : 12).map(function(r) {
            return {name: r.item.n, group: r.item.g, url: r.item.u, icon: iconFor(r.item.i)};
        });
        live.forEach(function(it) {
            results.push({name: it.n, group: it.g, url: it.u, icon: it.svg || searchIcon});
        });
        if (raw && scope === 'site') {
            results.push({
                name: str('searchcourses', raw),
                url: cfg.courseSearch + '?search=' + encodeURIComponent(raw),
                icon: searchIcon, group: ''
            });
            if (cfg.settingsSearch) {
                results.push({
                    name: str('searchsettings', raw),
                    url: cfg.settingsSearch + '?query=' + encodeURIComponent(raw),
                    icon: searchIcon, group: ''
                });
            }
        }
        palItems = results;
        palIndex = 0;
        if (!results.length) {
            palList.innerHTML = '<li class="ll-palette-empty">' + escapeHtml(str('noresults')) + '</li>';
            return;
        }
        palList.innerHTML = results.map(function(r, i) {
            return '<li role="option" id="ll-opt-' + i + '" class="ll-palette-item' + (i === 0 ? ' is-selected' : '') +
                '" data-i="' + i + '" aria-selected="' + (i === 0) + '">' +
                '<span class="ll-palette-ico">' + r.icon + '</span>' +
                '<span class="ll-palette-name">' + escapeHtml(r.name) + '</span>' +
                (r.group ? '<span class="ll-palette-group">' + escapeHtml(r.group) + '</span>' : '') + '</li>';
        }).join('');
        palInput.setAttribute('aria-activedescendant', 'll-opt-0');
    };
    var movePalette = function(delta) {
        if (!palItems.length) {
            return;
        }
        palIndex = (palIndex + delta + palItems.length) % palItems.length;
        palList.querySelectorAll('.ll-palette-item').forEach(function(li, i) {
            li.classList.toggle('is-selected', i === palIndex);
            li.setAttribute('aria-selected', i === palIndex ? 'true' : 'false');
            if (i === palIndex) {
                li.scrollIntoView({block: 'nearest'});
            }
        });
        palInput.setAttribute('aria-activedescendant', 'll-opt-' + palIndex);
    };
    var openPalette = function() {
        if (!pal) {
            return;
        }
        lastFocus = document.activeElement;
        pal.hidden = false;
        body.classList.add('ll-palette-open');
        palInput.value = '';
        var saved = 'course';
        try {
            saved = window.sessionStorage.getItem('ll-scope') || 'course';
        } catch (e) {
            saved = 'course';
        }
        if (cfg.course) {
            scopeBox.hidden = false;
            setScope(saved === 'site' ? 'site' : 'course');
        } else {
            setScope('site');
        }
        renderPalette();
        setTimeout(function() {
            palInput.focus();
        }, 10);
    };
    var closePalette = function() {
        if (!pal || pal.hidden) {
            return;
        }
        pal.hidden = true;
        body.classList.remove('ll-palette-open');
        if (lastFocus && lastFocus.focus) {
            lastFocus.focus();
        }
    };
    if (pal) {
        palInput.setAttribute('data-site-ph', palInput.placeholder);
        if (scopeBox) {
            var pbs = scopeBox.querySelectorAll('[data-pal-scope]');
            pbs[0].textContent = cfg.course ? str('scopecourse', cfg.course.name) : '';
            pbs[1].textContent = str('scopesite');
            scopeBox.querySelector('[data-ll-scope-hint]').textContent = str('scopehint');
            scopeBox.addEventListener('click', function(e) {
                var b = e.target.closest('[data-pal-scope]');
                if (b) {
                    setScope(b.getAttribute('data-pal-scope'));
                    renderPalette();
                    palInput.focus();
                }
            });
        }
        palInput.addEventListener('input', function() {
            renderPalette();
        });
        palInput.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                movePalette(1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                movePalette(-1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (palItems[palIndex]) {
                    window.location.href = palItems[palIndex].url;
                }
            } else if (e.key === 'Tab') {
                e.preventDefault();
                if (cfg.course) {
                    setScope(scope === 'course' ? 'site' : 'course');
                    renderPalette();
                }
            }
        });
        palList.addEventListener('mousemove', function(e) {
            var li = e.target.closest('.ll-palette-item');
            if (li && +li.getAttribute('data-i') !== palIndex) {
                movePalette(+li.getAttribute('data-i') - palIndex);
            }
        });
        palList.addEventListener('click', function(e) {
            var li = e.target.closest('.ll-palette-item');
            if (li && palItems[+li.getAttribute('data-i')]) {
                window.location.href = palItems[+li.getAttribute('data-i')].url;
            }
        });
    }

    // ---------- One-click file uploads ----------
    // Moodle's file manager needs Add > Upload a file > Choose > Upload. This puts a single dropzone on
    // every file manager and file picker: click opens the computer's file dialog, or drop files on it.
    // Files go through Moodle's own drag-and-drop uploader, so limits, types and permissions are unchanged.
    var uploadIcon = '<svg class="ll-ico ll-fa" xmlns="http://www.w3.org/2000/svg" viewBox="-72 -72 656 656" ' +
        'fill="currentColor" aria-hidden="true" focusable="false"><path d="M288 109.3L288 352c0 17.7-14.3 32-32 32s-32-14.3-32-32l0-242.7-73.4 73.4c-12.5 12.5-32.8 12.5-45.3 0s-12.5-32.8 0-45.3l128-128c12.5-12.5 32.8-12.5 45.3 0l128 128c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L288 109.3zM64 352l128 0c0 35.3 28.7 64 64 64s64-28.7 64-64l128 0c35.3 0 64 28.7 64 64l0 32c0 35.3-28.7 64-64 64L64 512c-35.3 0-64-28.7-64-64l0-32c0-35.3 28.7-64 64-64zM432 456a24 24 0 1 0 0-48 24 24 0 1 0 0 48z"/></svg>';
    var sendFiles = function(target, files) {
        if (!files || !files.length || typeof DataTransfer === 'undefined') {
            return;
        }
        var dt = new DataTransfer();
        Array.prototype.forEach.call(files, function(f) {
            dt.items.add(f);
        });
        ['dragenter', 'dragover', 'drop'].forEach(function(type) {
            var ev;
            try {
                ev = new DragEvent(type, {bubbles: true, cancelable: true, dataTransfer: dt});
            } catch (e) {
                ev = new Event(type, {bubbles: true, cancelable: true});
                ev.dataTransfer = dt;
            }
            target.dispatchEvent(ev);
        });
    };
    var enhanceUploader = function(root, target, moreButton, single) {
        if (!root || !target || root.querySelector('.ll-drop')) {
            return;
        }
        var restrictions = root.querySelector('.fp-restrictions');
        var hint = restrictions ? restrictions.textContent.replace(/\s+/g, ' ').replace(/ - .*$/, '').trim() : '';
        var wrap = document.createElement('div');
        wrap.className = 'll-drop-wrap';
        wrap.innerHTML = '<button type="button" class="ll-drop">' +
            '<span class="ll-drop-ico">' + uploadIcon + '</span>' +
            '<span class="ll-drop-text"><strong>' + str(single ? 'drop_choose' : 'drop_click') + '</strong> ' +
            str('drop_or') + '</span>' +
            (hint ? '<span class="ll-drop-hint">' + hint.replace(/[<>&]/g, '') + '</span>' : '') +
            '</button>' +
            (moreButton ? '<button type="button" class="ll-drop-more">' + str('drop_more') + '</button>' : '') +
            '<input type="file" class="ll-drop-input" tabindex="-1" aria-hidden="true"' + (single ? '' : ' multiple') + '>';
        var input = wrap.querySelector('.ll-drop-input');
        var zone = wrap.querySelector('.ll-drop');
        zone.addEventListener('click', function() {
            input.value = '';
            input.click();
        });
        input.addEventListener('change', function() {
            sendFiles(target, input.files);
        });
        ['dragenter', 'dragover'].forEach(function(type) {
            zone.addEventListener(type, function(e) {
                e.preventDefault();
                zone.classList.add('is-over');
            });
        });
        zone.addEventListener('dragleave', function() {
            zone.classList.remove('is-over');
        });
        zone.addEventListener('drop', function(e) {
            e.preventDefault();
            zone.classList.remove('is-over');
            sendFiles(target, e.dataTransfer && e.dataTransfer.files);
        });
        if (moreButton) {
            wrap.querySelector('.ll-drop-more').addEventListener('click', function() {
                moreButton.click();
            });
        }
        root.classList.add('ll-uploader');
        root.insertBefore(wrap, root.firstChild);
    };
    var enhanceUploads = function(scope) {
        scope.querySelectorAll('.filemanager[id^="filemanager-"]').forEach(function(fm) {
            var target = fm.querySelector('.filemanager-container');
            var add = fm.querySelector('.fp-btn-add a, .fp-btn-add button');
            var single = /:\s*1\b/.test((fm.querySelector('.fp-restrictions') || {}).textContent || '');
            enhanceUploader(fm, target, add, single);
        });
        scope.querySelectorAll('[id^="file_info_"]').forEach(function(info) {
            var root = info.closest('.felement, .form-filepicker, .fitem') || info.parentNode;
            var choose = root.querySelector('.fp-btn-choose, input[type="button"][id^="filepicker-button"]');
            if (root.querySelector('.ll-drop')) {
                return;
            }
            var holder = document.createElement('div');
            holder.className = 'll-filepicker';
            info.parentNode.insertBefore(holder, info);
            enhanceUploader(holder, info, choose, true);
            root.classList.add('ll-uploader-picker');
        });
    };
    enhanceUploads(document);
    if ('MutationObserver' in window) {
        var uploadTimer = null;
        new MutationObserver(function() {
            clearTimeout(uploadTimer);
            uploadTimer = setTimeout(function() {
                enhanceUploads(document);
            }, 150);
        }).observe(document.body, {childList: true, subtree: true});
    }

    // ---------- One course format ----------
    if (cfg.format) {
        var formatSelect = document.getElementById('id_format');
        if (formatSelect) {
            var current = formatSelect.value;
            var isNew = /[?&]category=/.test(window.location.search) && !/[?&]id=/.test(window.location.search);
            Array.prototype.slice.call(formatSelect.options).forEach(function(opt) {
                if (opt.value !== cfg.format && (isNew || opt.value !== current)) {
                    opt.remove();
                }
            });
            if (isNew && formatSelect.value !== cfg.format) {
                formatSelect.value = cfg.format;
                formatSelect.dispatchEvent(new Event('change', {bubbles: true}));
            }
        }
    }

    // ---------- Event wiring ----------
    document.addEventListener('click', function(e) {
        var el = e.target.closest('[data-ll-action]');
        if (el) {
            var action = el.getAttribute('data-ll-action');
            if (action === 'collapse') {
                setCollapsed(!doc.classList.contains('ll-collapsed'));
            } else if (action === 'opennav') {
                setNavOpen(true);
            } else if (action === 'closenav') {
                setNavOpen(false);
            } else if (action === 'sub') {
                if (doc.classList.contains('ll-collapsed') && window.innerWidth >= 992) {
                    setCollapsed(false);
                }
                var li = el.closest('.ll-has-sub');
                var open = li.classList.toggle('is-open');
                el.setAttribute('aria-expanded', open ? 'true' : 'false');
                store.set('ll-sub-' + li.getAttribute('data-sub'), open ? '1' : '0');
            } else if (action === 'group') {
                var group = el.closest('.ll-group');
                if (doc.classList.contains('ll-collapsed') && window.innerWidth >= 992) {
                    setCollapsed(false);
                    return;
                }
                var closed = group.classList.toggle('is-closed');
                el.setAttribute('aria-expanded', closed ? 'false' : 'true');
                store.set('ll-group-' + group.getAttribute('data-group'), closed ? '0' : '1');
            } else if (action === 'palette') {
                setNavOpen(false);
                openPalette();
            } else if (action === 'closepalette') {
                closePalette();
            } else if (action === 'accent') {
                setAccentOpen(accentPop.hidden);
            } else if (action === 'blocks') {
                var region = document.querySelector('[data-ll-body]');
                setBlocks(!region.classList.contains('blocks-open'));
            }
            return;
        }
        if (accentPop && !accentPop.hidden && !e.target.closest('[data-ll-accent]')) {
            setAccentOpen(false);
        }
    });

    document.addEventListener('keydown', function(e) {
        if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            if (pal && pal.hidden) {
                openPalette();
            } else {
                closePalette();
            }
            return;
        }
        if (e.key === 'Escape') {
            if (pal && !pal.hidden) {
                closePalette();
            } else if (accentPop && !accentPop.hidden) {
                setAccentOpen(false);
                accentBtn.focus();
            } else if (body.classList.contains('ll-nav-open')) {
                setNavOpen(false);
            }
        }
    });

    // Course card image: pick a file on the card, it uploads and shows straight away.
    document.addEventListener('change', function(e) {
        var input = e.target;
        if (!input.matches || !input.matches('[data-ll-courseimage]') || !input.files.length) {
            return;
        }
        var body = new FormData();
        body.append('courseid', input.getAttribute('data-ll-courseimage'));
        body.append('sesskey', cfg.sesskey);
        body.append('image', input.files[0]);
        var card = input.closest('article');
        if (card) {
            card.classList.add('is-uploading');
        }
        fetch(cfg.wwwroot + '/theme/lmslabs/ajax/courseimage.php', {method: 'POST', body: body, credentials: 'same-origin'})
            .then(function(r) {
                return r.json();
            }).then(function(r) {
                if (!r.ok) {
                    throw new Error(r.error || '');
                }
                var media = card && card.querySelector('.ll-ccourse-cover, .ll-ccard-media');
                if (media) {
                    var img = media.querySelector('img');
                    if (!img) {
                        img = document.createElement('img');
                        img.alt = '';
                        var mono = media.querySelector('span');
                        if (mono) {
                            mono.remove();
                        }
                        media.insertBefore(img, media.firstChild);
                    }
                    img.src = r.url + (r.url.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
                }
                toast(r.message);
            }).catch(function(err) {
                toast(err.message || cfg.str.savefailed, true);
            }).finally(function() {
                if (card) {
                    card.classList.remove('is-uploading');
                }
                input.value = '';
            });
    });

    // Site admin menu (inside courses).
    var adm = document.querySelector('[data-ll-adm]');
    if (adm) {
        var admBtn = adm.querySelector('[data-ll-adm-toggle]');
        var admMenu = adm.querySelector('[data-ll-adm-menu]');
        admBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            admMenu.hidden = !admMenu.hidden;
            admBtn.setAttribute('aria-expanded', admMenu.hidden ? 'false' : 'true');
        });
        document.addEventListener('click', function(e) {
            if (!admMenu.hidden && !adm.contains(e.target)) {
                admMenu.hidden = true;
                admBtn.setAttribute('aria-expanded', 'false');
            }
        });
        adm.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                admMenu.hidden = true;
                admBtn.focus();
            }
        });
    }

    // "View as [Role]" Dashboard shortcut.
    var viewas = document.querySelector('[data-ll-viewas]');
    if (viewas) {
        var viewasBtn = viewas.querySelector('[data-ll-viewas-toggle]');
        var viewasMenu = viewas.querySelector('[data-ll-viewas-menu]');
        viewasBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            viewasMenu.hidden = !viewasMenu.hidden;
            viewasBtn.setAttribute('aria-expanded', viewasMenu.hidden ? 'false' : 'true');
        });
        document.addEventListener('click', function(e) {
            if (!viewasMenu.hidden && !viewas.contains(e.target)) {
                viewasMenu.hidden = true;
                viewasBtn.setAttribute('aria-expanded', 'false');
            }
        });
        viewas.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                viewasMenu.hidden = true;
                viewasBtn.focus();
            }
        });
    }

    // Course zone — on a course using the AI Course Format (format_aicourse), with the
    // "Combine course navigation into the top bar" setting on, move that course format's own
    // hero controls into the top bar and hide the original hero banner. Real DOM nodes are
    // moved, not cloned or rebuilt, so any click handlers format_aicourse's own JS already bound
    // to them (the AI Tutor toggle, the manual-completion toggle, the banner generate/remove
    // buttons) keep working exactly as before — this theme never touches format_aicourse's code.
    //
    // format_aicourse only renders the hero straight into the page HTML on the course home page
    // (course/view.php, via its format.php). Everywhere else — a section page, an activity page,
    // a report — format_aicourse's own format_aicourse/heroinject AMD module parks the hero
    // markup inert inside a <template>, then moves it into #region-main itself, on its own
    // DOMContentLoaded listener or as soon as that AMD module finishes loading. Both scripts are
    // footer scripts, so there's no guarantee of order: running this once, immediately, found
    // nothing on those pages (the hero wasn't out of its <template> yet) and silently did
    // nothing — which is why the original banner kept showing no matter what, only on exactly
    // those page types. heroinject dispatches a 'format_aicourse:heroplaced' event right after it
    // finishes moving the hero into place, so run this both ways: once now (covers the course
    // home page, where the hero is already there) and once more on that event (covers everywhere
    // else). relocateCoursezone() is written to be a safe no-op if there's nothing to find yet.
    var relocateCoursezone = function() {
        var coursezone = document.querySelector('[data-ll-coursezone]');
        if (!coursezone || coursezone.childElementCount) {
            // No course zone on this page, or already filled in by the earlier of the two calls.
            return;
        }
        var hero = document.querySelector('[data-aicourse-hero]');
        if (hero) {
            // The hero's own inline style carries the course's accent-colour custom properties.
            // Copy it onto the new container so anything relocated out of the hero still resolves
            // the same colours instead of falling back to the page default.
            if (hero.getAttribute('style')) {
                coursezone.setAttribute('style',
                    (coursezone.getAttribute('style') || '') + ';' + hero.getAttribute('style'));
            }

            // These three arrive from format_aicourse styled for its own dark hero banner —
            // some with their own inline size/colour (the AI Tutor toggle in particular has an
            // inline accent-filled background). Strip that so all three end up the same small,
            // plain icon button as everything else already in the top bar, not a one-off.
            var stripInlineLook = function(el) {
                if (el) { el.removeAttribute('style'); }
                return el;
            };

            var home = stripInlineLook(hero.querySelector('.aicourse-hero-home'));
            var grades = stripInlineLook(hero.querySelector('.aicourse-hero-grades'));
            var aitutor = stripInlineLook(hero.querySelector('.aicourse-ai-toggle'));
            var manualToggle = hero.querySelector('.aicourse-hero-completion-toggle');
            var staticCompletion = !manualToggle ? hero.querySelector('.aicourse-completion-ring-container') : null;
            var courseRing = hero.querySelector('.aicourse-progress-ring-container');
            var prevNav = hero.querySelector('.aicourse-hero-nav-prev');
            var nextNav = hero.querySelector('.aicourse-hero-nav-next');
            var titleEl = hero.querySelector('.aicourse-hero-title');
            // format_aicourse sizes its own title via a tier class (aicourse-title-xs/sm/md/lg/xl)
            // picked per course, styled for a banner's own big display title. The CSS below also
            // forces .ll-cz-title's own font-size with !important as a second line of defence,
            // but dropping the tier class here is the cleaner fix where it's safe to do (this
            // class is purely presentational, unlike the functional classes on the icons, which
            // format_aicourse's own click handlers still need and must keep).
            if (titleEl) {
                Array.prototype.slice.call(titleEl.classList).forEach(function(cls) {
                    if (cls.indexOf('aicourse-title-') === 0) {
                        titleEl.classList.remove(cls);
                    }
                });
            }
            var sectionLabelEl = hero.querySelector('.aicourse-hero-section-label');
            var completionLabelEl = hero.querySelector('.aicourse-completion-label');
            var generateBtn = stripInlineLook(hero.querySelector('.aicourse-ai-generate-banner'));
            var removeBtn = stripInlineLook(hero.querySelector('.aicourse-ai-delete-banner'));

            // Left cluster: Course home, Grades, AI Tutor — same on every page this appears on.
            if (home) { home.classList.add('ll-cz-icon'); coursezone.appendChild(home); }
            if (grades) { grades.classList.add('ll-cz-icon'); coursezone.appendChild(grades); }
            if (aitutor) { aitutor.classList.add('ll-cz-icon'); coursezone.appendChild(aitutor); }

            // Detect by the section-name label, not by completion state: an activity with
            // completion tracking off ("No completion tracking") has none of the four completion
            // variants, which would otherwise misread it as a course/section page and silently
            // drop its prev/next activity controls. Only activity_hero.mustache has this label.
            var isActivity = !!sectionLabelEl;

            // Course home and a single section share one hero template (hero.mustache) with no
            // class of its own telling the two apart on the title itself — issection only changes
            // what's rendered *inside* the progress block. So tell them apart by what that block
            // actually contains: a section renders one numbered circle per activity
            // (.aicourse-activity-number-circles), the course home renders the plain progress bar
            // (.aicourse-progress-bar-track) instead — one or the other is always there when
            // completion tracking is on. When it's off neither renders, so fall back to Moodle's
            // own core marker for a single-section page (core_course_renderer, every format), which
            // doesn't depend on completion tracking at all.
            var isSection = !isActivity && (
                !!hero.querySelector('.aicourse-activity-number-circles') ||
                !!document.querySelector('.single-section')
            );
            // Rendered server-side into data attributes on the container itself (templates/
            // saas.mustache), not loaded via M.util.get_string: that needs the string requested
            // into M.str with $PAGE->requires->strings_for_js() first, which nothing here does,
            // and this way needs no separate request to keep in step with it.
            var eyebrowText = isActivity ? coursezone.dataset.llLabelActivity :
                isSection ? coursezone.dataset.llLabelSection :
                coursezone.dataset.llLabelCourse;

            // Builds the two-line heading: a small-caps "COURSE"/"SECTION"/"ACTIVITY" eyebrow (our
            // own element — format_aicourse has nothing like it) stacked above the relocated title,
            // so which of the three views this is stays visible at a glance everywhere the bar
            // appears, not just inferred from the page underneath it.
            var buildTitlewrap = function(tooltip) {
                if (!titleEl) { return; }
                var titlewrap = document.createElement('div');
                titlewrap.className = 'll-cz-titlewrap';
                if (tooltip) { titlewrap.title = tooltip; }
                var eyebrow = document.createElement('span');
                eyebrow.className = 'll-cz-eyebrow';
                eyebrow.textContent = eyebrowText;
                titlewrap.appendChild(eyebrow);
                titleEl.classList.add('ll-cz-title');
                titlewrap.appendChild(titleEl);
                coursezone.appendChild(titlewrap);
            };

            if (isActivity) {
                // One combined tooltip (section name + completion condition), built from text
                // already in the page — no change needed in format_aicourse to get it.
                var section = sectionLabelEl ? sectionLabelEl.textContent.trim() : '';
                var condition = completionLabelEl ? completionLabelEl.textContent.trim() : '';
                var combined = section && condition ? (section + ' · ' + condition) : (section || condition);

                if (prevNav) { prevNav.classList.add('ll-cz-nav'); coursezone.appendChild(prevNav); }

                var completionEl = manualToggle || staticCompletion;
                if (completionEl) {
                    completionEl.classList.add('ll-cz-completion');
                    if (combined) { completionEl.title = combined; }
                    coursezone.appendChild(completionEl);
                }
                buildTitlewrap(combined);
                if (nextNav) { nextNav.classList.add('ll-cz-nav'); coursezone.appendChild(nextNav); }
            } else {
                if (courseRing) { courseRing.classList.add('ll-cz-ring'); coursezone.appendChild(courseRing); }
                buildTitlewrap(null);
            }

            // Teachers' banner management (generate/remove) has no other home once the original
            // hero is hidden, so it rides along at the end rather than being lost.
            if (generateBtn) { generateBtn.classList.add('ll-cz-icon'); coursezone.appendChild(generateBtn); }
            if (removeBtn) { removeBtn.classList.add('ll-cz-icon'); coursezone.appendChild(removeBtn); }

            // Nothing left in the original banner needs to be seen — everything useful in it has
            // been relocated, not duplicated. The plain `hidden` attribute isn't enough here:
            // format_aicourse's sticky hero wrapper sets its own display (for the sticky
            // behaviour) with !important, which otherwise beats the UA [hidden] rule and leaves
            // it visible — as it did on the activity-creation screen. An inline !important wins
            // over that every time, so set both.
            hero.hidden = true;
            hero.style.setProperty('display', 'none', 'important');
        }
    };
    relocateCoursezone();
    document.addEventListener('format_aicourse:heroplaced', relocateCoursezone, {once: true});

    // Need help — icon toggles a popover, each row copies its value to the clipboard.
    var contact = document.querySelector('[data-ll-contact]');
    if (contact) {
        var contactBtn = contact.querySelector('[data-ll-contact-toggle]');
        var contactMenu = contact.querySelector('[data-ll-contact-menu]');
        contactBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            contactMenu.hidden = !contactMenu.hidden;
            contactBtn.setAttribute('aria-expanded', contactMenu.hidden ? 'false' : 'true');
        });
        document.addEventListener('click', function(e) {
            if (!contactMenu.hidden && !contact.contains(e.target)) {
                contactMenu.hidden = true;
                contactBtn.setAttribute('aria-expanded', 'false');
            }
        });
        contact.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                contactMenu.hidden = true;
                contactBtn.focus();
            }
        });
        contactMenu.querySelectorAll('[data-ll-copy]').forEach(function(row) {
            row.addEventListener('click', function() {
                var value = row.getAttribute('data-ll-copy');
                var done = function() {
                    toast(row.getAttribute('data-ll-copied'));
                    contactMenu.hidden = true;
                    contactBtn.setAttribute('aria-expanded', 'false');
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(value).then(done).catch(function() {
                        toast(str('contact_copy_failed'), true);
                    });
                } else {
                    var temp = document.createElement('textarea');
                    temp.value = value;
                    temp.style.position = 'fixed';
                    temp.style.opacity = '0';
                    document.body.appendChild(temp);
                    temp.select();
                    try {
                        document.execCommand('copy');
                        done();
                    } catch (e) {
                        toast(str('contact_copy_failed'), true);
                    }
                    temp.remove();
                }
            });
        });
    }

    // Avatar menu.
    var um = document.querySelector('[data-ll-um]');
    if (um) {
        var umBtn = um.querySelector('[data-ll-um-toggle]');
        var umMenu = um.querySelector('[data-ll-um-menu]');
        var umSet = function(open) {
            umMenu.hidden = !open;
            umBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var first = umMenu.querySelector('.ll-um-item');
                if (first) {
                    first.focus();
                }
            }
        };
        umBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            umSet(umMenu.hidden);
        });
        document.addEventListener('click', function(e) {
            if (!umMenu.hidden && !um.contains(e.target)) {
                umSet(false);
            }
        });
        um.addEventListener('keydown', function(e) {
            var items = Array.prototype.slice.call(umMenu.querySelectorAll('.ll-um-item'));
            var i = items.indexOf(document.activeElement);
            if (e.key === 'Escape') {
                umSet(false);
                umBtn.focus();
            } else if (e.key === 'ArrowDown' && !umMenu.hidden) {
                e.preventDefault();
                items[(i + 1) % items.length].focus();
            } else if (e.key === 'ArrowUp' && !umMenu.hidden) {
                e.preventDefault();
                items[(i - 1 + items.length) % items.length].focus();
            }
        });
    }

    // ---------- Top bar shortcuts ----------
    // Each person pins pages from their own role-aware menus, with an icon and tooltip of their choice.
    var sc = document.querySelector('[data-ll-sc]');
    if (sc && cfg.shortcuts) {
        var scBtn = sc.querySelector('[data-ll-sc-toggle]');
        var scPop = sc.querySelector('[data-ll-sc-pop]');
        var scBar = sc.querySelector('[data-ll-sc-bar]');
        var scData = null;
        var scForm = null;
        var scBusy = false;
        // Which set is being edited: the person's own, or (Site Owners) the teacher or student default.
        var scTarget = 'me';

        // The full list being edited, and the positions shown: a person's own panel hides shortcuts
        // they cannot open on this page (they come back wherever they can use them).
        var scFull = function() {
            return (scTarget === 'me' ? scData.saved : scData.defaults[scTarget]) || [];
        };
        var scShown = function() {
            var out = [];
            scFull().forEach(function(s, n) {
                if (scTarget !== 'me' || s.here) {
                    out.push(n);
                }
            });
            return out;
        };

        var scPost = function(action, list) {
            var fd = new FormData();
            fd.append('sesskey', cfg.sesskey);
            fd.append('action', action);
            fd.append('courseid', cfg.shortcuts.courseid || 0);
            fd.append('target', scTarget);
            (list || []).forEach(function(s, n) {
                fd.append('k[' + n + ']', s.k);
                fd.append('i[' + n + ']', s.i);
                fd.append('t[' + n + ']', s.t || '');
            });
            return window.LLApi.call('shortcuts', fd)
                .then(function(r) {
                    return r.json();
                })
                .then(function(res) {
                    if (!res || !res.ok) {
                        throw new Error('fail');
                    }
                    return res;
                });
        };

        var scIcon = function(name) {
            return (scData && scData.icons[name]) || (scData && scData.icons.link) || '';
        };

        var scItem = function(key) {
            for (var n = 0; n < scData.items.length; n++) {
                if (scData.items[n].k === key) {
                    return scData.items[n];
                }
            }
            return null;
        };

        var scRenderBar = function(bar) {
            var here = window.location.href.split('#')[0];
            scBar.innerHTML = bar.map(function(b) {
                var active = b.url === here;
                return '<a class="ll-iconbtn ll-sc-link' + (active ? ' is-active' : '') + '" href="' + escapeHtml(b.url) +
                    '" aria-label="' + escapeHtml(b.tip) + '" data-sc-tip="' + escapeHtml(b.tip) + '"' +
                    (active ? ' aria-current="page"' : '') + '>' + b.icon + '</a>';
            }).join('');
        };

        var scSave = function(list, action) {
            if (scBusy) {
                return;
            }
            scBusy = true;
            scPost(action || 'save', list)
                .then(function(res) {
                    scData = res;
                    scRenderBar(res.bar);
                    toast(res.message || str('sc_saved'));
                    scForm = null;
                    scRender();
                    // Keep keyboard focus in the panel after it is redrawn.
                    var next = scPop.querySelector('.ll-sc-addbtn') || scPop.querySelector('[data-sc="close"]');
                    if (next) {
                        next.focus();
                    }
                })
                .catch(function() {
                    toast(str('sc_failed'), true);
                })
                .then(function() {
                    scBusy = false;
                });
        };

        var scHead = function(title, sub) {
            return '<div class="ll-pop-head ll-sc-head"><div><div class="ll-pop-title">' + escapeHtml(title) + '</div>' +
                (sub ? '<div class="ll-pop-sub">' + escapeHtml(sub) + '</div>' : '') + '</div>' +
                '<button type="button" class="ll-iconbtn ll-sc-x" data-sc="close" aria-label="' +
                escapeHtml(str('sc_close')) + '">' + scData.ui.x + '</button></div>';
        };

        var scRenderList = function() {
            var full = scFull();
            var shown = scShown();
            var subs = {me: str('sc_help', full.length + ' / ' + scData.max), teacher: str('sc_def_teacher_help'),
                student: str('sc_def_student_help')};
            var html = scHead(str('sc_title'), subs[scTarget]);
            if (scData.canmanage) {
                html += '<div class="ll-sc-tabs" role="tablist">' + ['me', 'teacher', 'student'].map(function(k) {
                    return '<button type="button" role="tab" class="ll-sc-tab' + (k === scTarget ? ' is-on' : '') +
                        '" data-sc="tab" data-t="' + k + '" aria-selected="' + (k === scTarget ? 'true' : 'false') + '">' +
                        escapeHtml(str('sc_tab_' + k)) + '</button>';
                }).join('') + '</div>';
            }
            if (scTarget === 'me' && scData.usingdefault) {
                html += '<p class="ll-sc-note ll-sc-banner">' + escapeHtml(str('sc_usingdefault')) + '</p>';
            }
            if (!shown.length) {
                html += '<p class="ll-sc-empty">' + escapeHtml(str(scTarget === 'me' ? 'sc_empty' : 'sc_def_empty')) + '</p>';
            } else {
                html += '<ul class="ll-sc-list">' + shown.map(function(n, pos) {
                    var s = full[n];
                    return '<li class="ll-sc-row">' +
                        '<span class="ll-sc-ico">' + scIcon(s.i) + '</span>' +
                        '<span class="ll-sc-name"><strong>' + escapeHtml(s.t) + '</strong>' +
                        (s.c ? '<em class="ll-sc-tag">' + escapeHtml(str('sc_incourse')) + '</em>' : '') + '</span>' +
                        '<span class="ll-sc-acts">' +
                        '<button type="button" class="ll-sc-act" data-sc="up" data-n="' + n + '"' + (pos === 0 ? ' disabled' : '') +
                        ' aria-label="' + escapeHtml(str('sc_up')) + '" title="' + escapeHtml(str('sc_up')) + '">&larr;</button>' +
                        '<button type="button" class="ll-sc-act" data-sc="down" data-n="' + n + '"' +
                        (pos === shown.length - 1 ? ' disabled' : '') + ' aria-label="' + escapeHtml(str('sc_down')) +
                        '" title="' + escapeHtml(str('sc_down')) + '">&rarr;</button>' +
                        '<button type="button" class="ll-sc-act" data-sc="edit" data-n="' + n + '"' +
                        (scTarget !== 'me' || s.here ? '' : ' disabled') + '>' + escapeHtml(str('sc_edit')) + '</button>' +
                        '<button type="button" class="ll-sc-act is-danger" data-sc="remove" data-n="' + n + '">' +
                        escapeHtml(str('sc_remove')) + '</button>' +
                        '</span></li>';
                }).join('') + '</ul>';
            }
            if (full.length >= scData.max) {
                html += '<p class="ll-sc-note ll-sc-pad">' + escapeHtml(str('sc_full', scData.max)) + '</p>';
            } else {
                html += '<button type="button" class="ll-sc-addbtn" data-sc="new">' + scData.ui.plus + '<span>' +
                    escapeHtml(str('sc_add')) + '</span></button>';
            }
            if (scTarget === 'me' && scData.ownset && scData.hasdefault) {
                html += '<button type="button" class="ll-sc-reset" data-sc="reset">' + escapeHtml(str('sc_reset')) + '</button>';
            }
            scPop.innerHTML = html;
        };

        var scRenderPicks = function() {
            var box = scPop.querySelector('[data-sc-picks]');
            if (!box) {
                return;
            }
            var q = scForm.q.toLowerCase();
            var html = '';
            var group = null;
            var count = 0;
            scData.items.forEach(function(it) {
                if (q && (it.n + ' ' + it.g).toLowerCase().indexOf(q) === -1) {
                    return;
                }
                if (it.g !== group) {
                    group = it.g;
                    html += '<div class="ll-sc-pickgroup">' + escapeHtml(group) + '</div>';
                }
                count++;
                var on = it.k === scForm.k;
                html += '<button type="button" class="ll-sc-pick' + (on ? ' is-on' : '') + '" data-sc="pick" data-k="' +
                    escapeHtml(it.k) + '" aria-pressed="' + (on ? 'true' : 'false') + '">' + it.s +
                    '<span>' + escapeHtml(it.n) + '</span></button>';
            });
            box.innerHTML = count ? html : '<p class="ll-sc-empty">' + escapeHtml(str('sc_nomatch')) + '</p>';
        };

        var scRenderForm = function() {
            var html = scHead(scForm.n < 0 ? str('sc_add') : str('sc_edit'), '');
            html += '<div class="ll-sc-field"><label class="ll-sc-label" for="ll-sc-q">' + escapeHtml(str('sc_linkto')) + '</label>' +
                '<input type="search" id="ll-sc-q" class="ll-sc-input" data-sc-q autocomplete="off" placeholder="' +
                escapeHtml(str('sc_search')) + '" value="' + escapeHtml(scForm.q) + '">' +
                '<div class="ll-sc-picks" data-sc-picks role="group"></div>' +
                (scData.incourse ? '' : '<p class="ll-sc-note">' + escapeHtml(str('sc_opencourse')) + '</p>') +
                (scTarget === 'me' ? '' : '<p class="ll-sc-note">' + escapeHtml(str('sc_def_hint')) + '</p>') + '</div>';
            html += '<div class="ll-sc-field"><div class="ll-sc-label">' + escapeHtml(str('sc_icon')) + '</div>' +
                '<div class="ll-sc-icons" role="radiogroup" aria-label="' + escapeHtml(str('sc_icon')) + '">' +
                Object.keys(scData.icons).map(function(name) {
                    var on = name === scForm.i;
                    return '<button type="button" class="ll-sc-iconopt' + (on ? ' is-on' : '') + '" data-sc="icon" data-i="' +
                        name + '" role="radio" aria-checked="' + (on ? 'true' : 'false') + '" aria-label="' + name + '">' +
                        scData.icons[name] + '</button>';
                }).join('') + '</div></div>';
            html += '<div class="ll-sc-field"><label class="ll-sc-label" for="ll-sc-t">' + escapeHtml(str('sc_tooltip')) + '</label>' +
                '<div class="ll-sc-tiprow"><span class="ll-sc-preview" data-sc-preview>' + scIcon(scForm.i) + '</span>' +
                '<input type="text" id="ll-sc-t" class="ll-sc-input" data-sc-t maxlength="' + scData.tipmax + '" value="' +
                escapeHtml(scForm.t) + '"></div><small class="ll-sc-hint">' + escapeHtml(str('sc_tooltip_help')) + '</small></div>';
            html += '<div class="ll-sc-foot"><button type="button" class="mds-btn btn btn-secondary" data-sc="back">' +
                escapeHtml(str('sc_back')) + '</button><button type="button" class="mds-btn btn btn-primary" data-sc="save">' +
                escapeHtml(str('sc_save')) + '</button></div>';
            scPop.innerHTML = html;
            scRenderPicks();
        };

        // Update the open form in place, so the page list keeps its scroll position.
        var scSync = function() {
            scPop.querySelectorAll('.ll-sc-pick').forEach(function(o) {
                var on = o.getAttribute('data-k') === scForm.k;
                o.classList.toggle('is-on', on);
                o.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            scPop.querySelectorAll('.ll-sc-iconopt').forEach(function(o) {
                var on = o.getAttribute('data-i') === scForm.i;
                o.classList.toggle('is-on', on);
                o.setAttribute('aria-checked', on ? 'true' : 'false');
            });
            var pv = scPop.querySelector('[data-sc-preview]');
            if (pv) {
                pv.innerHTML = scIcon(scForm.i);
            }
            var t = scPop.querySelector('[data-sc-t]');
            if (t && t.value !== scForm.t) {
                t.value = scForm.t;
            }
        };

        var scRender = function() {
            if (scForm) {
                scRenderForm();
            } else {
                scRenderList();
            }
        };

        var scOpen = function(open) {
            scPop.hidden = !open;
            scBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (!open) {
                scForm = null;
                scTarget = 'me';
                return;
            }
            if (scData) {
                scRender();
                return;
            }
            scPop.innerHTML = '<p class="ll-sc-empty">' + escapeHtml(str('sc_loading')) + '</p>';
            scPost('load')
                .then(function(res) {
                    scData = res;
                    scRender();
                })
                .catch(function() {
                    scPop.innerHTML = '<p class="ll-sc-empty">' + escapeHtml(str('sc_failed')) + '</p>';
                });
        };

        scBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            scOpen(scPop.hidden);
        });
        document.addEventListener('click', function(e) {
            // Re-rendering replaces the clicked node, so a detached target was inside the popover.
            if (!scPop.hidden && document.contains(e.target) && !sc.contains(e.target)) {
                scOpen(false);
            }
        });
        // On the document: after a save redraws the panel, focus is no longer inside it.
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && !scPop.hidden) {
                scOpen(false);
                scBtn.focus();
            }
        });
        scPop.addEventListener('input', function(e) {
            if (!scForm) {
                return;
            }
            if (e.target.hasAttribute('data-sc-q')) {
                scForm.q = e.target.value;
                scRenderPicks();
            } else if (e.target.hasAttribute('data-sc-t')) {
                scForm.t = e.target.value;
                scForm.tipset = true;
            }
        });
        scPop.addEventListener('click', function(e) {
            var b = e.target.closest('[data-sc]');
            if (!b || b.disabled) {
                return;
            }
            var act = b.getAttribute('data-sc');
            var n = parseInt(b.getAttribute('data-n'), 10);
            var list = scData ? scFull().slice() : [];
            if (act === 'close') {
                scOpen(false);
                scBtn.focus();
            } else if (act === 'tab') {
                scTarget = b.getAttribute('data-t');
                scForm = null;
                scRender();
            } else if (act === 'reset') {
                scSave([], 'reset');
            } else if (act === 'up' || act === 'down') {
                // Swap with the neighbour that is shown, so hidden shortcuts keep their place.
                var shown = scShown();
                var pos = shown.indexOf(n);
                var other = shown[act === 'up' ? pos - 1 : pos + 1];
                if (other === undefined) {
                    return;
                }
                var tmp = list[n];
                list[n] = list[other];
                list[other] = tmp;
                scSave(list);
            } else if (act === 'remove') {
                list.splice(n, 1);
                scSave(list);
            } else if (act === 'new') {
                scForm = {n: -1, k: '', i: 'link', t: '', q: '', iconset: false, tipset: false};
                scRender();
                var q = scPop.querySelector('[data-sc-q]');
                if (q) {
                    q.focus();
                }
            } else if (act === 'edit') {
                var s = list[n];
                scForm = {n: n, k: s.k, i: s.i, t: s.t, q: '', iconset: true, tipset: true};
                scRender();
            } else if (act === 'back') {
                scForm = null;
                scRender();
            } else if (act === 'pick') {
                var it = scItem(b.getAttribute('data-k'));
                if (!it) {
                    return;
                }
                scForm.k = it.k;
                if (!scForm.iconset) {
                    scForm.i = scData.icons[it.i] ? it.i : 'link';
                }
                if (!scForm.tipset) {
                    scForm.t = it.n;
                }
                scSync();
            } else if (act === 'icon') {
                scForm.i = b.getAttribute('data-i');
                scForm.iconset = true;
                scSync();
            } else if (act === 'save') {
                if (!scForm.k) {
                    toast(str('sc_pick'), true);
                    return;
                }
                var entry = {k: scForm.k, i: scForm.i, t: (scForm.t || '').trim()};
                var dupe = -1;
                list.forEach(function(x, idx) {
                    if (x.k === entry.k) {
                        dupe = idx;
                    }
                });
                if (scForm.n >= 0) {
                    list[scForm.n] = entry;
                    if (dupe >= 0 && dupe !== scForm.n) {
                        list.splice(dupe, 1);
                    }
                } else if (dupe >= 0) {
                    list[dupe] = entry;
                } else {
                    list.push(entry);
                }
                scSave(list);
            }
        });
    }

    // Messages: the top bar icon and every "Message" button open the full-page inbox instead of Moodle's drawer.
    document.addEventListener('click', function(e) {
        var t = e.target.closest ? e.target.closest('[id^="message-drawer-toggle"], #message-user-button, ' +
            '[data-action="message-user"], a[href*="/message/index.php"]') : null;
        if (!t || e.ctrlKey || e.metaKey || e.shiftKey || !cfg.wwwroot) {
            return;
        }
        var id = t.getAttribute('data-userid') || '';
        var href = t.getAttribute('href') || '';
        var m = href.match(/[?&]id=(\d+)/);
        if (!id && m) {
            id = m[1];
        }
        e.preventDefault();
        e.stopPropagation();
        window.location.href = cfg.wwwroot + '/theme/lmslabs/messages.php' + (id ? '?id=' + id : '');
    }, true);

    // Format sync: keep the course index button's aria-expanded in step with the drawer, however it was
    // toggled. The button's own label is a fixed "Open/Close Course Index" (Jamie, 22 Dec 2026) -- only
    // aria-expanded reflects state, not the title/aria-label text.
    var ciToggle = document.querySelector('.ll-ci-toggle');
    var ciDrawer = document.getElementById('theme_boost-drawers-courseindex');
    if (ciToggle && ciDrawer && window.MutationObserver) {
        var syncCi = function() {
            var open = ciDrawer.classList.contains('show');
            ciToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };
        new MutationObserver(syncCi).observe(ciDrawer, {attributes: true, attributeFilter: ['class']});
        syncCi();
    }

    // Format sync: format_aicourse builds its own close "X" for the merged course index header
    // (class .aicourse-player-close, in its amd/src/player.js) rather than reusing core's drawer
    // close button, so our mustache override of {{$closebuttontext}} never reaches it -- its label
    // comes from format_aicourse's own `player_closeindex` string instead. We never edit
    // format_aicourse's code or language file, so this corrects the label here, the same way
    // (Jamie, 22 Dec 2026, wants both X's to read "Close the Course Index"). Copy the text straight
    // off core's own close button (class .drawertoggle, set via our {{$closebuttontext}} override
    // in saas.mustache) rather than requesting the string again, so the two labels can never drift.
    // format_aicourse creates its button once, the first time the index merges into the top row, so
    // a MutationObserver catching its insertion is enough -- nothing re-sets its label afterwards.
    if (ciDrawer) {
        var fixAicourseClose = function() {
            var coreClose = ciDrawer.querySelector('.drawertoggle[aria-label]');
            var btn = ciDrawer.querySelector('.aicourse-player-close');
            if (btn && coreClose) {
                var label = coreClose.getAttribute('aria-label');
                if (label && btn.getAttribute('title') !== label) {
                    btn.setAttribute('title', label);
                    btn.setAttribute('aria-label', label);
                }
            }
        };
        fixAicourseClose();
        if (window.MutationObserver) {
            new MutationObserver(fixAicourseClose).observe(ciDrawer, {childList: true, subtree: true});
        }
    }

    // Format sync, small screens: Boost's backdrop sits under our frame, so a tap outside the
    // course index closes it here instead.
    if (body.classList.contains('ll-formatsync')) {
        document.addEventListener('click', function(e) {
            var drawer = document.getElementById('theme_boost-drawers-courseindex');
            if (!drawer || !drawer.classList.contains('show') || window.innerWidth >= 992 ||
                    drawer.contains(e.target) || e.target.closest('[data-toggler="drawers"]')) {
                return;
            }
            var close = drawer.querySelector('[data-action="closedrawer"]');
            if (close) {
                close.click();
            }
        });
    }
};

    // "Continue where you left off": animate the ring, bar and number once, then stagger the activity circles in.
    var resume = function() {
        var card = document.querySelector('[data-ll-resume]');
        if (!card) {
            return;
        }
        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var ring = card.querySelector('.ll-rr-bar');
        var fill = card.querySelector('.ll-bar-fill');
        var num = card.querySelector('[data-countup]');
        var run = function() {
            card.classList.add('is-live');
            if (ring) {
                ring.style.strokeDashoffset = ring.getAttribute('data-dash');
            }
            if (fill) {
                fill.style.width = fill.getAttribute('data-width') + '%';
            }
            if (num) {
                var target = parseInt(num.getAttribute('data-countup'), 10) || 0;
                if (reduce || !target) {
                    num.textContent = target;
                    return;
                }
                var t0 = null;
                var step = function(ts) {
                    t0 = t0 === null ? ts : t0;
                    var t = Math.min(1, (ts - t0) / 1200);
                    num.textContent = Math.round(target * (1 - Math.pow(1 - t, 3)));
                    if (t < 1) {
                        window.requestAnimationFrame(step);
                    }
                };
                window.requestAnimationFrame(step);
            }
        };
        if ('IntersectionObserver' in window && !reduce) {
            var io = new IntersectionObserver(function(entries) {
                if (entries[0].isIntersecting) {
                    io.disconnect();
                    run();
                }
            }, {threshold: 0.3});
            io.observe(card);
        } else {
            run();
        }
    };


    /**
     * Plugin pages sometimes show the same licence notice twice. Keep one and mark it as a lock notice.
     */
    var tidyNotices = function() {
        var seen = {};
        document.querySelectorAll('#region-main .alert, #user-notifications .alert').forEach(function(el) {
            var text = el.textContent.replace(/\s+/g, ' ').trim();
            if (!text) {
                return;
            }
            if (seen[text]) {
                el.remove();
                return;
            }
            seen[text] = true;
            if (/requires .*credits to unlock|unlock this plugin/i.test(text)) {
                el.classList.add('ll-locked');
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            start();
            resume();
            tidyNotices();
        });
    } else {
        start();
        resume();
        tidyNotices();
    }
})();
