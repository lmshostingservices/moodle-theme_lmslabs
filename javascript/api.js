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
 * Calls the theme's web services (db/services.php) through Moodle's core/ajax.
 *
 * The theme's pages build their requests as form data, as they did for the old ajax/*.php pages.
 * LLApi.call(name, body) turns that form data into web service arguments ("key[]" and "key[0]" fields become
 * lists, and the session key is handled by core/ajax), calls theme_lmslabs_<name>, and resolves with an
 * object that has json() like a fetch() response, so each page reads the result the same way.
 *
 * Loaded in the page head on every page (THEME->javascripts in config.php).
 *
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var toArgs = function(body) {
        var args = {};
        var add = function(key, value) {
            if (key === 'sesskey' || (typeof value !== 'string' && typeof value !== 'number' && typeof value !== 'boolean')) {
                return;
            }
            value = value === true || value === 'true' ? '1' : (value === false || value === 'false' ? '0' : String(value));
            var list = /^([A-Za-z0-9_]+)\[\d*\]$/.exec(key);
            if (list) {
                key = list[1];
                args[key] = args[key] || [];
                args[key].push(value);
            } else if (value !== '') {
                // An empty field means "not given": the service then uses its default.
                args[key] = value;
            }
        };
        if (body && typeof body.forEach === 'function' && typeof body.append === 'function') {
            body.forEach(function(value, key) {
                add(key, value);
            });
        } else if (body) {
            Object.keys(body).forEach(function(key) {
                [].concat(body[key]).forEach(function(value) {
                    add(key, value);
                });
            });
        }
        return args;
    };

    var whenReady = function() {
        return new Promise(function(resolve) {
            var check = function() {
                if (typeof window.require === 'function' && window.M && window.M.cfg) {
                    resolve();
                } else {
                    window.setTimeout(check, 30);
                }
            };
            check();
        });
    };

    var call = function(name, body) {
        return whenReady().then(function() {
            return new Promise(function(resolve, reject) {
                window.require(['core/ajax'], function(Ajax) {
                    Ajax.call([{methodname: 'theme_lmslabs_' + name, args: toArgs(body)}])[0].then(function(response) {
                        var data = JSON.parse(response.json);
                        resolve({
                            ok: true,
                            status: 200,
                            json: function() {
                                return Promise.resolve(data);
                            }
                        });
                        return data;
                    }).catch(function(error) {
                        // The pages show the message the same way they showed the old pages' errors.
                        var data = {error: (error && (error.message || error.error)) || String(error)};
                        resolve({
                            ok: false,
                            status: 400,
                            json: function() {
                                return Promise.resolve(data);
                            }
                        });
                    });
                }, reject);
            });
        });
    };

    window.LLApi = {call: call, toArgs: toArgs};
})();
