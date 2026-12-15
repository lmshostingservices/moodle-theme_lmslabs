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
 * Courses and categories: category tree, search across courses and categories, filters,
 * cards or list, course and category menus, one-click visibility, move (menu, bulk or drag
 * onto the tree), drag to reorder, and Undo on every change that can be undone.
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var start = function() {
        var root = document.querySelector('[data-ll-cm]');
        if (!root) {
            return;
        }
        var readJson = function(sel, fallback) {
            var el = root.querySelector(sel);
            try {
                return el ? JSON.parse(el.textContent) : fallback;
            } catch (e) {
                return fallback;
            }
        };
        var str = readJson('[data-cm-str]', {});
        var targets = readJson('[data-cm-targets]', []);
        var t = function(key, value) {
            return (str[key] || key).replace('{name}', value === undefined ? '' : value);
        };
        var ajax = root.dataset.ajax;
        var sesskey = root.dataset.sesskey;
        var all = function(sel, scope) {
            return Array.prototype.slice.call((scope || root).querySelectorAll(sel));
        };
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
                    if (v === null) {
                        window.localStorage.removeItem(k);
                    } else {
                        window.localStorage.setItem(k, v);
                    }
                } catch (e) {
                    // Storage unavailable: the choice just isn't remembered.
                }
            }
        };
        var escapeHtml = function(s) {
            return String(s).replace(/[&<>"']/g, function(c) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
            });
        };

        // Toast with optional Undo.
        var toastEl = root.querySelector('[data-cm-toast]');
        var toastText = root.querySelector('[data-cm-toasttext]');
        var undoBtn = root.querySelector('[data-cm-undo]');
        var toastTimer = null;
        var undoFn = null;
        var toast = function(text, bad, undo) {
            toastText.textContent = text;
            toastEl.classList.toggle('is-bad', !!bad);
            undoFn = undo || null;
            undoBtn.hidden = !undoFn;
            toastEl.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function() {
                toastEl.hidden = true;
                undoFn = null;
            }, undoFn ? 7000 : 2600);
        };
        undoBtn.addEventListener('click', function() {
            var fn = undoFn;
            undoFn = null;
            toastEl.hidden = true;
            if (fn) {
                fn();
            }
        });

        var post = function(params) {
            var body = new URLSearchParams(params);
            body.append('sesskey', sesskey);
            return fetch(ajax, {method: 'POST', body: body, credentials: 'same-origin'}).then(function(r) {
                return r.json();
            }).then(function(j) {
                if (!j || !j.ok) {
                    throw new Error(j && j.error ? j.error : 'failed');
                }
                return j;
            });
        };

        var sections = all('.ll-cat');
        var sectionById = function(id) {
            return root.querySelector('.ll-cat[data-cat="' + id + '"]');
        };
        var cards = function() {
            return all('.ll-ccourse');
        };
        var inPath = function(path, id) {
            return path.indexOf('/' + id + '/') !== -1;
        };

        // State.
        var filter = 'all';
        var q = '';
        var selected = parseInt(root.dataset.selected || '0', 10) || 0;
        if (selected && !sectionById(selected)) {
            selected = 0;
        }

        // Search highlighting: wrap the match in <mark>, from the original text.
        var highlight = function(el) {
            if (el.dataset.plain === undefined) {
                el.dataset.plain = el.textContent;
            }
            var text = el.dataset.plain;
            var i = q ? text.toLowerCase().indexOf(q) : -1;
            if (i === -1) {
                if (el.querySelector('mark')) {
                    el.textContent = text;
                }
                return;
            }
            el.innerHTML = escapeHtml(text.slice(0, i)) + '<mark>' + escapeHtml(text.slice(i, i + q.length)) + '</mark>' +
                escapeHtml(text.slice(i + q.length));
        };

        var searchInput = root.querySelector('[data-cm-q]');
        var clearBtn = root.querySelector('[data-cm-clear]');
        var noResults = root.querySelector('[data-cm-noresults]');
        var contextBox = root.querySelector('[data-cm-context]');
        var catHits = root.querySelector('[data-cm-cathits]');

        var apply = function() {
            var filtering = q !== '' || filter !== 'all';
            root.classList.toggle('is-filtering', filtering);
            var anyShown = false;
            var hits = [];
            sections.forEach(function(sec) {
                var inScope = !selected || inPath(sec.dataset.path, selected);
                var catMatch = q !== '' && sec.dataset.search.indexOf(q) !== -1;
                if (catMatch && inScope) {
                    hits.push(sec);
                }
                var shown = 0;
                var secCards = all('.ll-ccourse', sec);
                secCards.forEach(function(card) {
                    var ok = inScope && (q === '' || catMatch || card.dataset.search.indexOf(q) !== -1) &&
                        (filter === 'all' || (filter === 'visible' && card.dataset.visible === '1') ||
                         (filter === 'hidden' && card.dataset.visible === '0') ||
                         (filter === 'empty' && card.dataset.empty === '1'));
                    card.hidden = !ok;
                    if (ok) {
                        shown++;
                    }
                });
                var add = sec.querySelector('[data-cm-addtile]');
                if (add) {
                    add.hidden = filtering || !secCards.length;
                }
                var empty = sec.querySelector('[data-cm-catempty]');
                if (empty) {
                    // A parent category's courses live in its sub-categories: no "empty" line.
                    empty.hidden = secCards.length > 0 || empty.dataset.haschildren === '1' || filtering;
                }
                sec.hidden = !inScope || (filtering && shown === 0 && !(catMatch && filter === 'all'));
                if (!sec.hidden) {
                    anyShown = true;
                }
                all('[data-cm-hl]', sec).forEach(highlight);
            });

            // Matching categories as one-click chips above the results.
            var list = catHits.querySelector('[data-cm-cathits-list]');
            list.innerHTML = '';
            hits.slice(0, 8).forEach(function(sec) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'll-cm-cathit';
                b.dataset.treeGo = sec.dataset.cat;
                b.textContent = sec.dataset.pathname;
                list.appendChild(b);
            });
            catHits.hidden = !hits.length;
            all('.ll-tree-row[data-tree]').forEach(function(row) {
                var sec = sectionById(row.dataset.tree);
                row.classList.toggle('is-hit', !!sec && q !== '' && sec.dataset.search.indexOf(q) !== -1);
            });

            // Nothing at all to show.
            noResults.hidden = anyShown || !sections.length;
            if (!anyShown) {
                noResults.querySelector('[data-cm-noresults-title]').textContent = q ? t('nomatchq', searchInput.value.trim()) :
                    t('nomatchq', '').replace(/\s*[“"]\s*[”"]\s*$/, '');
            }
            clearBtn.hidden = q === '';

            // Which category is open.
            if (selected) {
                var sel = sectionById(selected);
                contextBox.querySelector('[data-cm-context-text]').textContent = t('showing', sel.dataset.pathname);
            }
            contextBox.hidden = !selected;
        };

        // Filters and search.
        all('[data-cm-filter]').forEach(function(btn) {
            btn.addEventListener('click', function() {
                filter = btn.dataset.cmFilter;
                all('[data-cm-filter]').forEach(function(b) {
                    b.classList.toggle('is-on', b === btn);
                    b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
                });
                apply();
            });
        });
        searchInput.addEventListener('input', function() {
            q = searchInput.value.trim().toLowerCase();
            apply();
        });
        searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && searchInput.value) {
                e.preventDefault();
                searchInput.value = '';
                q = '';
                apply();
            }
        });
        clearBtn.addEventListener('click', function() {
            searchInput.value = '';
            q = '';
            apply();
            searchInput.focus();
        });
        root.querySelector('[data-cm-reset]').addEventListener('click', function() {
            searchInput.value = '';
            q = '';
            filter = 'all';
            all('[data-cm-filter]').forEach(function(b) {
                var on = b.dataset.cmFilter === 'all';
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            selectCat(0);
        });

        // Category tree.
        var treeKey = function(id) {
            return 'll-cm-tree-closed-' + id;
        };
        var syncTreeItems = function() {
            var closed = all('.ll-tree-item[data-tree-item]').filter(function(li) {
                return li.classList.contains('is-closed');
            }).map(function(li) {
                return li.dataset.treeItem;
            });
            all('.ll-tree-item[data-tree-item]').forEach(function(li) {
                li.hidden = closed.some(function(id) {
                    return id !== li.dataset.treeItem && inPath(li.dataset.path, id);
                });
            });
        };
        var setTreeOpen = function(li, open, remember) {
            li.classList.toggle('is-closed', !open);
            var exp = li.querySelector('[data-tree-exp]');
            if (exp) {
                exp.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            if (remember) {
                store.set(treeKey(li.dataset.treeItem), open ? null : '1');
            }
        };
        all('.ll-tree-item[data-tree-item]').forEach(function(li) {
            if (store.get(treeKey(li.dataset.treeItem)) === '1' && li.querySelector('[data-tree-exp]')) {
                setTreeOpen(li, false, false);
            }
        });
        var selectCat = function(id, focusMain) {
            selected = parseInt(id, 10) || 0;
            all('.ll-tree-row[data-tree]').forEach(function(row) {
                var on = parseInt(row.dataset.tree, 10) === selected;
                row.classList.toggle('is-on', on);
                if (on) {
                    row.setAttribute('aria-current', 'true');
                } else {
                    row.removeAttribute('aria-current');
                }
            });
            // Open the branch that holds the chosen category.
            if (selected) {
                var sec = sectionById(selected);
                all('.ll-tree-item[data-tree-item]').forEach(function(li) {
                    if (li.dataset.treeItem !== String(selected) && inPath(sec.dataset.path, li.dataset.treeItem)) {
                        setTreeOpen(li, true, true);
                    }
                });
                // A chosen category always shows its courses.
                all('.ll-cat').forEach(function(s) {
                    if (inPath(s.dataset.path, selected) && s.classList.contains('is-closed')) {
                        setOpen(s, true);
                    }
                });
            }
            syncTreeItems();
            try {
                var url = new URL(window.location.href);
                if (selected) {
                    url.searchParams.set('category', selected);
                } else {
                    url.searchParams.delete('category');
                }
                window.history.replaceState(null, '', url.toString());
            } catch (e) {
                // Old browser: the address just doesn't follow the selection.
            }
            apply();
            syncToggleAll();
            if (focusMain) {
                var main = root.querySelector('.ll-cm-main');
                if (main.getBoundingClientRect().top < 0) {
                    main.scrollIntoView({block: 'start', behavior: 'smooth'});
                }
            }
        };
        root.addEventListener('click', function(e) {
            var exp = e.target.closest('[data-tree-exp]');
            if (exp) {
                e.preventDefault();
                e.stopPropagation();
                var li = exp.closest('.ll-tree-item');
                setTreeOpen(li, li.classList.contains('is-closed'), true);
                syncTreeItems();
                return;
            }
            var go = e.target.closest('[data-tree], [data-tree-go]');
            if (go) {
                selectCat(go.dataset.tree !== undefined ? go.dataset.tree : go.dataset.treeGo, true);
            }
        });

        // View: cards or list, remembered.
        var setView = function(view) {
            root.classList.toggle('is-list', view === 'list');
            all('[data-cm-view]').forEach(function(b) {
                var on = b.dataset.cmView === view;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
            store.set('ll-cm-view', view === 'list' ? 'list' : null);
        };
        all('[data-cm-view]').forEach(function(b) {
            b.addEventListener('click', function() {
                setView(b.dataset.cmView);
            });
        });
        setView(store.get('ll-cm-view') === 'list' ? 'list' : 'cards');

        // Collapse / expand sections, remembered per category.
        var key = function(cat) {
            return 'll-cm-closed-' + cat.dataset.cat;
        };
        var setOpen = function(cat, open) {
            cat.classList.toggle('is-closed', !open);
            cat.querySelector('[data-cm-collapse]').setAttribute('aria-expanded', open ? 'true' : 'false');
            store.set(key(cat), open ? null : '1');
        };
        sections.forEach(function(cat) {
            if (store.get(key(cat)) === '1') {
                setOpen(cat, false);
            }
            cat.querySelector('[data-cm-collapse]').addEventListener('click', function() {
                setOpen(cat, cat.classList.contains('is-closed'));
                syncToggleAll();
            });
        });
        var toggleAll = root.querySelector('[data-cm-toggleall]');
        var shownSections = function() {
            return sections.filter(function(s) {
                return !s.hidden;
            });
        };
        var syncToggleAll = function() {
            var anyOpen = shownSections().some(function(s) {
                return !s.classList.contains('is-closed');
            });
            toggleAll.textContent = anyOpen ? t('collapseall') : t('expandall');
        };
        toggleAll.addEventListener('click', function() {
            var anyOpen = shownSections().some(function(s) {
                return !s.classList.contains('is-closed');
            });
            shownSections().forEach(function(cat) {
                setOpen(cat, !anyOpen);
            });
            syncToggleAll();
        });

        // Counts.
        var countEls = {
            visible: root.querySelector('[data-cm-count="visible"]'),
            hidden: root.querySelector('[data-cm-count="hidden"]')
        };
        var recount = function() {
            var v = 0;
            var h = 0;
            cards().forEach(function(c) {
                if (c.dataset.visible === '1') {
                    v++;
                } else {
                    h++;
                }
            });
            countEls.visible.textContent = v;
            countEls.hidden.textContent = h;
            var own = {};
            sections.forEach(function(sec) {
                var n = all('.ll-ccourse', sec).length;
                own[sec.dataset.cat] = n;
                sec.querySelector('[data-cat-count]').textContent = n;
            });
            all('[data-tree-n]').forEach(function(el) {
                var id = el.dataset.treeN;
                var total = 0;
                sections.forEach(function(sec) {
                    if (inPath(sec.dataset.path, id)) {
                        total += own[sec.dataset.cat];
                    }
                });
                el.textContent = total;
            });
        };

        // Course visibility (switch or bulk), with Undo.
        var setCardVisible = function(card, show) {
            card.classList.toggle('is-hidden', !show);
            card.dataset.visible = show ? '1' : '0';
            var input = card.querySelector('[data-cm-visibility]');
            if (input) {
                input.checked = show;
            }
        };
        var setVisibility = function(list, show, silent) {
            var before = list.map(function(c) {
                return {card: c, visible: c.dataset.visible === '1'};
            });
            list.forEach(function(c) {
                setCardVisible(c, show);
            });
            recount();
            apply();
            return post({action: 'visibility', show: show ? 1 : 0, ids: JSON.stringify(list.map(function(c) {
                return parseInt(c.dataset.course, 10);
            }))}).then(function(j) {
                var done = (j.done || []).map(String);
                before.forEach(function(b) {
                    if (done.indexOf(b.card.dataset.course) === -1) {
                        setCardVisible(b.card, b.visible);
                    }
                });
                recount();
                apply();
                if (silent) {
                    return;
                }
                var text = done.length === 1 ? t(show ? 'nowvisible' : 'nowhidden',
                    root.querySelector('.ll-ccourse[data-course="' + done[0] + '"] .ll-ccourse-name').dataset.plain ||
                    root.querySelector('.ll-ccourse[data-course="' + done[0] + '"] .ll-ccourse-name').textContent) :
                    t(show ? 'shownmany' : 'hiddenmany', done.length);
                toast(text, false, function() {
                    var wasOn = before.filter(function(b) {
                        return b.visible && done.indexOf(b.card.dataset.course) !== -1;
                    }).map(function(b) {
                        return b.card;
                    });
                    var wasOff = before.filter(function(b) {
                        return !b.visible && done.indexOf(b.card.dataset.course) !== -1;
                    }).map(function(b) {
                        return b.card;
                    });
                    if (wasOn.length) {
                        setVisibility(wasOn, true, true);
                    }
                    if (wasOff.length) {
                        setVisibility(wasOff, false, true);
                    }
                });
            }).catch(function() {
                before.forEach(function(b) {
                    setCardVisible(b.card, b.visible);
                });
                recount();
                apply();
                toast(t('error'), true);
            });
        };
        root.addEventListener('change', function(e) {
            var input = e.target.closest('[data-cm-visibility]');
            if (!input) {
                return;
            }
            input.disabled = true;
            setVisibility([input.closest('.ll-ccourse')], input.checked).then(function() {
                input.disabled = false;
            });
        });

        // Menus (course and category).
        var closeMenus = function(except) {
            all('[data-cm-menu][aria-expanded="true"]').forEach(function(btn) {
                if (btn === except) {
                    return;
                }
                btn.setAttribute('aria-expanded', 'false');
                btn.nextElementSibling.hidden = true;
                var host = btn.closest('.ll-ccourse, .ll-cat-head');
                if (host) {
                    host.classList.remove('is-menuopen');
                }
                var sec = btn.closest('.ll-cat');
                if (sec) {
                    sec.classList.remove('is-menuopen');
                }
            });
        };
        root.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-cm-menu]');
            if (btn) {
                var menu = btn.nextElementSibling;
                var open = btn.getAttribute('aria-expanded') !== 'true';
                closeMenus(btn);
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                menu.hidden = !open;
                var host = btn.closest('.ll-ccourse, .ll-cat-head');
                if (host) {
                    host.classList.toggle('is-menuopen', open);
                }
                // Lift the whole category above the ones after it, so the menu isn't covered.
                var sec = btn.closest('.ll-cat');
                if (sec) {
                    sec.classList.toggle('is-menuopen', open);
                }
                if (open) {
                    // Open upwards when there's no room below.
                    menu.classList.remove('is-up');
                    if (menu.getBoundingClientRect().bottom > window.innerHeight - 8) {
                        menu.classList.add('is-up');
                    }
                    var first = menu.querySelector('[role="menuitem"]');
                    if (first) {
                        first.focus();
                    }
                }
                return;
            }
            if (!e.target.closest('.ll-cm-menu')) {
                closeMenus();
            }
        });
        root.addEventListener('keydown', function(e) {
            var menu = e.target.closest('.ll-cm-menu');
            if (!menu) {
                return;
            }
            var items = all('[role="menuitem"]', menu);
            var i = items.indexOf(e.target);
            if (e.key === 'Escape') {
                e.preventDefault();
                var btn = menu.previousElementSibling;
                closeMenus();
                btn.focus();
            } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                var n = (i + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % items.length;
                items[n].focus();
            }
        });
        document.addEventListener('click', function(e) {
            if (!root.contains(e.target)) {
                closeMenus();
            }
        });

        // Category show / hide.
        var setCatVisible = function(sec, show) {
            sec.classList.toggle('is-hiddencat', !show);
            sec.querySelector('[data-cat-hiddenbadge]').hidden = show;
            var row = root.querySelector('.ll-tree-row[data-tree="' + sec.dataset.cat + '"]');
            if (row) {
                row.classList.toggle('is-hiddencat', !show);
            }
        };
        var catVisibility = function(sec, show, silent) {
            setCatVisible(sec, show);
            post({action: 'catvisibility', id: sec.dataset.cat, show: show ? 1 : 0}).then(function() {
                if (!silent) {
                    toast(t(show ? 'catshown' : 'cathidden', sec.dataset.pathname), false, function() {
                        catVisibility(sec, !show, true);
                    });
                }
            }).catch(function() {
                setCatVisible(sec, !show);
                toast(t('error'), true);
            });
        };
        root.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-cat-vis]');
            if (!btn) {
                return;
            }
            closeMenus();
            var sec = btn.closest('.ll-cat');
            catVisibility(sec, sec.classList.contains('is-hiddencat'));
        });

        // Selection and bulk bar.
        var bulkbar = root.querySelector('[data-cm-bulkbar]');
        var selectedCards = function() {
            return cards().filter(function(c) {
                var box = c.querySelector('[data-cm-select]');
                return box && box.checked;
            });
        };
        var syncBulk = function() {
            var sel = selectedCards();
            cards().forEach(function(c) {
                var box = c.querySelector('[data-cm-select]');
                c.classList.toggle('is-selected', !!box && box.checked);
            });
            root.classList.toggle('is-selecting', sel.length > 0);
            bulkbar.hidden = !sel.length;
            root.querySelector('[data-cm-bulkcount]').textContent = t('selected', sel.length);
            var anyVis = sel.some(function(c) {
                return c.dataset.canvis === '1';
            });
            var anyMove = sel.some(function(c) {
                return c.dataset.canmove === '1';
            });
            all('[data-cm-bulk="show"], [data-cm-bulk="hide"]').forEach(function(b) {
                b.hidden = !anyVis;
            });
            var mv = root.querySelector('[data-cm-bulk="move"]');
            if (mv) {
                mv.hidden = !anyMove;
            }
        };
        var clearSelection = function() {
            all('[data-cm-select]').forEach(function(box) {
                box.checked = false;
            });
            syncBulk();
        };
        root.addEventListener('change', function(e) {
            if (e.target.closest('[data-cm-select]')) {
                syncBulk();
            }
        });
        bulkbar.addEventListener('click', function(e) {
            var b = e.target.closest('[data-cm-bulk]');
            if (!b) {
                return;
            }
            var sel = selectedCards();
            var action = b.dataset.cmBulk;
            if (action === 'clear') {
                clearSelection();
            } else if (action === 'show' || action === 'hide') {
                setVisibility(sel.filter(function(c) {
                    return c.dataset.canvis === '1';
                }), action === 'show');
                clearSelection();
            } else if (action === 'move') {
                openMove(sel.filter(function(c) {
                    return c.dataset.canmove === '1';
                }));
            }
        });

        // Moving courses.
        var targetName = function(id) {
            var tg = targets.filter(function(x) {
                return String(x.id) === String(id);
            })[0];
            return tg ? tg.name : '';
        };
        var placeCard = function(card, catid) {
            var sec = sectionById(catid);
            if (!sec) {
                return;
            }
            var oldSec = sectionById(card.dataset.category);
            var grid = sec.querySelector('[data-cm-grid]');
            var add = grid.querySelector('[data-cm-addtile]');
            grid.insertBefore(card, add);
            if (oldSec) {
                card.dataset.search = card.dataset.search.replace(oldSec.dataset.pathname.toLowerCase(), '') + ' ' +
                    sec.dataset.pathname.toLowerCase();
            }
            card.dataset.category = catid;
            var cn = card.querySelector('[data-cm-catname]');
            if (cn) {
                cn.textContent = sec.querySelector('.ll-cat-name [data-cm-hl]').dataset.plain ||
                    sec.querySelector('.ll-cat-name [data-cm-hl]').textContent;
            }
            card.draggable = sec.dataset.canorder === '1';
        };
        var refreshGrids = function() {
            all('[data-cm-grid]').forEach(function(grid) {
                grid.dataset.order = all('.ll-ccourse', grid).map(function(c) {
                    return c.dataset.course;
                }).join(',');
            });
        };
        var move = function(list, catid, silent) {
            if (!list.length) {
                return;
            }
            var ids = list.map(function(c) {
                return parseInt(c.dataset.course, 10);
            });
            return post({action: 'move', category: catid, ids: JSON.stringify(ids)}).then(function(j) {
                var from = j.from || {};
                var moved = (j.moved || []).map(String);
                moved.forEach(function(id) {
                    placeCard(root.querySelector('.ll-ccourse[data-course="' + id + '"]'), catid);
                });
                recount();
                refreshGrids();
                apply();
                clearSelection();
                if (silent) {
                    return;
                }
                if (!moved.length) {
                    toast(t('cannotmove'), true);
                    return;
                }
                var text = moved.length === 1 ? t('moved', targetName(catid)) :
                    t('movedmany', moved.length) + ' · ' + targetName(catid);
                toast(text, false, function() {
                    var back = {};
                    moved.forEach(function(id) {
                        (back[from[id]] = back[from[id]] || []).push(root.querySelector('.ll-ccourse[data-course="' + id + '"]'));
                    });
                    Object.keys(back).forEach(function(cat) {
                        move(back[cat], cat, true);
                    });
                });
            }).catch(function() {
                toast(t('error'), true);
            });
        };

        // Move to... dialog.
        var dlg = root.querySelector('[data-cm-movedlg]');
        var dlgList = dlg.querySelector('[data-cm-movelist]');
        var dlgQ = dlg.querySelector('[data-cm-moveq]');
        var dlgGo = dlg.querySelector('[data-cm-movego]');
        var moving = [];
        var choice = null;
        var lastFocus = null;
        var drawTargets = function() {
            var needle = dlgQ.value.trim().toLowerCase();
            var current = moving.length === 1 ? moving[0].dataset.category : null;
            dlgList.innerHTML = '';
            targets.filter(function(tg) {
                return !needle || tg.name.toLowerCase().indexOf(needle) !== -1;
            }).forEach(function(tg) {
                var li = document.createElement('li');
                li.setAttribute('role', 'option');
                li.tabIndex = 0;
                li.dataset.target = tg.id;
                li.className = 'll-cm-moveopt';
                var isCurrent = String(tg.id) === String(current);
                if (isCurrent) {
                    li.classList.add('is-current');
                    li.setAttribute('aria-disabled', 'true');
                }
                li.setAttribute('aria-selected', String(choice) === String(tg.id) ? 'true' : 'false');
                li.textContent = tg.name;
                dlgList.appendChild(li);
            });
            dlgGo.disabled = !choice;
        };
        var openMove = function(list) {
            if (!list.length) {
                return;
            }
            moving = list;
            choice = null;
            lastFocus = document.activeElement;
            var title = list.length === 1 ? t('movetitle', list[0].querySelector('.ll-ccourse-name').dataset.plain ||
                list[0].querySelector('.ll-ccourse-name').textContent) : t('movetitlemany', list.length);
            dlg.querySelector('[data-cm-movetitle]').textContent = title;
            dlgQ.value = '';
            drawTargets();
            dlg.hidden = false;
            document.body.classList.add('ll-picker-open');
            dlgQ.focus();
        };
        var closeMove = function() {
            dlg.hidden = true;
            document.body.classList.remove('ll-picker-open');
            if (lastFocus && lastFocus.focus) {
                lastFocus.focus();
            }
        };
        var pick = function(li) {
            if (!li || li.classList.contains('is-current')) {
                return;
            }
            choice = li.dataset.target;
            all('.ll-cm-moveopt', dlgList).forEach(function(o) {
                o.setAttribute('aria-selected', o === li ? 'true' : 'false');
            });
            dlgGo.disabled = false;
        };
        dlgQ.addEventListener('input', drawTargets);
        dlgQ.addEventListener('keydown', function(e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                var first = dlgList.querySelector('.ll-cm-moveopt:not(.is-current)');
                if (first) {
                    first.focus();
                    pick(first);
                }
            } else if (e.key === 'Enter' && choice) {
                e.preventDefault();
                dlgGo.click();
            }
        });
        dlgList.addEventListener('click', function(e) {
            pick(e.target.closest('.ll-cm-moveopt'));
        });
        dlgList.addEventListener('dblclick', function(e) {
            pick(e.target.closest('.ll-cm-moveopt'));
            if (choice) {
                dlgGo.click();
            }
        });
        dlgList.addEventListener('keydown', function(e) {
            var opts = all('.ll-cm-moveopt:not(.is-current)', dlgList);
            var i = opts.indexOf(e.target);
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                var n = opts[Math.max(0, Math.min(opts.length - 1, i + (e.key === 'ArrowDown' ? 1 : -1)))];
                if (n) {
                    n.focus();
                    pick(n);
                }
            } else if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                pick(e.target.closest('.ll-cm-moveopt'));
                if (e.key === 'Enter' && choice) {
                    dlgGo.click();
                }
            }
        });
        all('[data-cm-moveclose]', dlg).forEach(function(b) {
            b.addEventListener('click', closeMove);
        });
        dlg.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                e.preventDefault();
                closeMove();
            }
        });
        dlgGo.addEventListener('click', function() {
            if (!choice) {
                return;
            }
            var list = moving;
            var cat = choice;
            closeMove();
            move(list, cat);
        });
        root.addEventListener('click', function(e) {
            var b = e.target.closest('[data-cm-moveone]');
            if (b) {
                closeMenus();
                openMove([b.closest('.ll-ccourse')]);
            }
        });

        // Drag: reorder within a category, or drop onto a category in the tree to move.
        var dragging = null;
        sections.forEach(function(sec) {
            var grid = sec.querySelector('[data-cm-grid]');
            grid.addEventListener('dragstart', function(e) {
                var card = e.target.closest('.ll-ccourse');
                if (!card || !card.draggable) {
                    return;
                }
                dragging = card;
                card.classList.add('is-dragging');
                root.classList.add('is-dragging');
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', card.dataset.course);
            });
            grid.addEventListener('dragover', function(e) {
                if (!dragging || dragging.parentNode !== grid || sec.dataset.canorder !== '1') {
                    return;
                }
                e.preventDefault();
                var over = e.target.closest('.ll-ccourse');
                if (!over || over === dragging) {
                    return;
                }
                var r = over.getBoundingClientRect();
                var after = root.classList.contains('is-list') ? (e.clientY - r.top) > r.height / 2 :
                    (e.clientX - r.left) > r.width / 2;
                grid.insertBefore(dragging, after ? over.nextSibling : over);
            });
            grid.addEventListener('dragend', function() {
                root.classList.remove('is-dragging');
                all('.ll-tree-row.is-drop').forEach(function(r) {
                    r.classList.remove('is-drop');
                });
                if (!dragging) {
                    return;
                }
                dragging.classList.remove('is-dragging');
                dragging = null;
                var ids = all('.ll-ccourse', grid).map(function(c) {
                    return parseInt(c.dataset.course, 10);
                });
                if ((grid.dataset.order || '') === ids.join(',')) {
                    return;
                }
                grid.dataset.order = ids.join(',');
                post({action: 'reorder', category: sec.dataset.cat, ids: JSON.stringify(ids)}).then(function() {
                    toast(t('ordersaved'));
                }).catch(function() {
                    toast(t('error'), true);
                });
            });
        });
        refreshGrids();
        all('.ll-tree-row[data-drop]').forEach(function(row) {
            row.addEventListener('dragover', function(e) {
                if (!dragging || dragging.dataset.canmove !== '1' || row.dataset.tree === dragging.dataset.category) {
                    return;
                }
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                row.classList.add('is-drop');
            });
            row.addEventListener('dragleave', function() {
                row.classList.remove('is-drop');
            });
            row.addEventListener('drop', function(e) {
                e.preventDefault();
                row.classList.remove('is-drop');
                if (!dragging) {
                    return;
                }
                var box = dragging.querySelector('[data-cm-select]');
                var list = box && box.checked ? selectedCards().filter(function(c) {
                    return c.dataset.canmove === '1';
                }) : [dragging];
                move(list, row.dataset.tree);
            });
        });

        // First paint.
        if (selected) {
            selectCat(selected, false);
        } else {
            syncTreeItems();
            apply();
            syncToggleAll();
        }
        syncBulk();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
