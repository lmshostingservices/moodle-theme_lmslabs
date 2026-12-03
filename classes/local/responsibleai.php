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

namespace theme_lmslabs\local;

/**
 * Responsible AI (EU AI Act) support in the theme.
 *
 * The theme itself is not an AI system: it makes no AI requests, holds no AI keys and sends no data to any AI
 * service. It does open AI-powered LMS Labs plugins, so it helps the site meet its transparency and AI literacy
 * duties (EU AI Act Art 50(1) and Art 4) by labelling every entry that opens one with an "AI" badge and by
 * explaining, in the Help centre, which AI features this site has and how to use them responsibly.
 * See docs/eu-ai-act.md.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class responsibleai {
    /** Menu item keys that open an AI-powered plugin. */
    const NAV_KEYS = ['byok', 'addon_coursebuilder', 'addon_remedial', 'addonmissing_coursebuilder', 'addonmissing_remedial'];

    /** Known AI-powered LMS Labs components => what the AI does, as a lang string id. */
    const KNOWN = [
        'quiz_aigrader' => 'rai_use_aigrader',
        'local_aicoursebuilder' => 'rai_use_coursebuilder',
        'local_aiquizremedial' => 'rai_use_remedial',
    ];

    /**
     * Whether a menu item key opens an AI-powered plugin.
     *
     * @param string $key
     * @return bool
     */
    public static function is_ai_key(string $key): bool {
        return in_array($key, self::NAV_KEYS, true);
    }

    /**
     * The AI-powered plugins installed on this site: the known LMS Labs ones plus any plugin whose name marks it as AI
     * (component name part starting with "ai", e.g. mod_aiknowledgecheck).
     *
     * @return array[] each ['component', 'name', 'use']
     */
    public static function installed(): array {
        $out = [];
        $types = ['local', 'mod', 'quiz', 'block', 'qtype', 'tool', 'report', 'assignfeedback', 'gradingform'];
        foreach ($types as $type) {
            foreach (\core_component::get_plugin_list($type) as $name => $dir) {
                $component = $type . '_' . $name;
                if (!isset(self::KNOWN[$component]) && strpos($name, 'ai') !== 0) {
                    continue;
                }
                // The AI login page plugin only styles the login screen; it makes no AI decisions.
                if ($component === 'local_ailogin') {
                    continue;
                }
                $sm = get_string_manager();
                $label = $sm->string_exists('pluginname', $component) ? get_string('pluginname', $component) : $component;
                $use = isset(self::KNOWN[$component]) ? get_string(self::KNOWN[$component], 'theme_lmslabs')
                    : get_string('rai_use_generic', 'theme_lmslabs');
                $out[] = ['component' => $component, 'name' => $label, 'use' => $use];
            }
        }
        \core_collator::asort_array_of_arrays_by_key($out, 'name');
        return array_values($out);
    }

    /**
     * Help centre panel data, or null when the site has no AI-powered plugins (then nothing is shown).
     *
     * @return array|null
     */
    public static function panel(): ?array {
        $plugins = self::installed();
        if (!$plugins) {
            return null;
        }
        $points = [];
        foreach (['rai_p_person', 'rai_p_check', 'rai_p_limits', 'rai_p_learners', 'rai_p_report'] as $i => $id) {
            $points[] = ['n' => $i + 1, 'text' => get_string($id, 'theme_lmslabs')];
        }
        return [
            'plugins' => $plugins,
            'count' => count($plugins),
            'points' => $points,
            'icon' => icons::svg('robot'),
            'scale' => icons::svg('scale'),
        ];
    }

    /**
     * The "AI" badge shown beside an entry that opens an AI-powered plugin.
     *
     * @return string HTML
     */
    public static function badge(): string {
        $title = s(get_string('rai_badge_title', 'theme_lmslabs'));
        return '<em class="ll-ai-badge" title="' . $title . '">' . icons::svg('robot') .
            get_string('rai_badge', 'theme_lmslabs') . '<span class="visually-hidden">: ' . $title . '</span></em>';
    }
}
