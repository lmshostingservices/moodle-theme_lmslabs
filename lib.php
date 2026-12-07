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
 * Theme functions.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/** Default accent: Moodle Design System brand blue (blue-500). */
define('THEME_LMSLABS_DEFAULT_ACCENT', '#0f6cbf');

/**
 * Preset accent swatches offered in the one-click colour picker.
 *
 * @return array hex => label
 */
function theme_lmslabs_accent_presets(): array {
    // Moodle Design System colour primitives (500 step), plus two neutrals.
    return [
        '#0f6cbf' => 'Moodle blue',
        '#6610f2' => 'Indigo',
        '#613d7c' => 'Purple',
        '#db1a74' => 'Pink',
        '#ca3120' => 'Red',
        '#cc5e13' => 'Orange',
        '#90682f' => 'Gold',
        '#357a32' => 'Green',
        '#13795b' => 'Teal',
        '#008196' => 'Cyan',
        '#495057' => 'Slate',
        '#1d2125' => 'Ink',
    ];
}

/**
 * Normalise a colour to #rrggbb or return null.
 *
 * @param string|null $value
 * @return string|null
 */
function theme_lmslabs_clean_hex(?string $value): ?string {
    $value = strtolower(trim((string)$value));
    if (preg_match('/^#?([0-9a-f]{3})$/', $value, $m)) {
        $value = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
    }
    if (preg_match('/^#?([0-9a-f]{6})$/', $value, $m)) {
        return '#' . $m[1];
    }
    return null;
}

/**
 * Font choices: bundled Noto Sans (the Moodle Design System typeface) plus popular Google Fonts.
 *
 * @return array value => label
 */
function theme_lmslabs_font_choices(): array {
    $google = ['Inter', 'Roboto', 'Open Sans', 'Lato', 'Montserrat', 'Poppins', 'Nunito', 'Nunito Sans', 'Raleway',
        'Work Sans', 'DM Sans', 'Manrope', 'Plus Jakarta Sans', 'Outfit', 'Figtree', 'Onest', 'Urbanist', 'Sora',
        'Lexend', 'Rubik', 'Mulish', 'Karla', 'Source Sans 3', 'IBM Plex Sans', 'PT Sans', 'Ubuntu',
        'Fira Sans', 'Barlow', 'Hind', 'Heebo', 'Quicksand', 'Cabin', 'Josefin Sans', 'Libre Franklin', 'Archivo',
        'Public Sans', 'Red Hat Display', 'Space Grotesk', 'Albert Sans', 'Instrument Sans', 'Be Vietnam Pro',
        'Atkinson Hyperlegible', 'Geist', 'Merriweather', 'Lora', 'Playfair Display', 'Source Serif 4', 'Noto Serif',
        'Libre Baskerville', 'Crimson Pro', 'EB Garamond'];
    $choices = ['' => get_string('font_noto', 'theme_lmslabs'), 'system' => get_string('font_system', 'theme_lmslabs')];
    foreach ($google as $name) {
        $choices[$name] = $name;
    }
    return $choices;
}

/**
 * The font in use: [css family stack, google fonts stylesheet url or null].
 *
 * @return array
 */
function theme_lmslabs_font(): array {
    $fallback = 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif';
    $custom = trim((string)get_config('theme_lmslabs', 'fontcustom'));
    $name = $custom !== '' ? $custom : (string)get_config('theme_lmslabs', 'font');
    $name = preg_replace('/[^A-Za-z0-9 ]/', '', $name);
    if ($name === '') {
        return ['"Noto Sans", ' . $fallback, null];
    }
    if ($name === 'system') {
        return [$fallback, null];
    }
    $url = 'https://fonts.googleapis.com/css2?family=' . str_replace(' ', '+', $name) . ':wght@400;500;600;700&display=swap';
    return ['"' . $name . '", ' . $fallback, $url];
}

/**
 * Base text size in pixels.
 *
 * @return int
 */
function theme_lmslabs_font_size(): int {
    $size = (int)get_config('theme_lmslabs', 'fontsize');
    return ($size >= 13 && $size <= 19) ? $size : 16;
}

/**
 * The one course format offered in this theme: the setting, else an installed AI format, else Topics.
 *
 * @return string
 */
function theme_lmslabs_course_format(): string {
    $formats = core_component::get_plugin_list('format');
    $chosen = (string)get_config('theme_lmslabs', 'courseformat');
    if ($chosen !== '' && isset($formats[$chosen])) {
        return $chosen;
    }
    foreach (array_keys($formats) as $name) {
        if (strpos($name, 'ai') !== false) {
            return $name;
        }
    }
    return 'topics';
}

/**
 * The current site accent colour.
 *
 * @return string
 */
function theme_lmslabs_accent(): string {
    return theme_lmslabs_clean_hex(get_config('theme_lmslabs', 'brandcolor')) ?? THEME_LMSLABS_DEFAULT_ACCENT;
}

/**
 * Inline CSS that sets the accent variables. Lives in the page head so a colour change
 * applies instantly without a theme cache purge.
 *
 * @param string|null $hex accent colour, or null for the site accent
 * @param string|null $family CSS font-family list, or null for the site font
 * @return string
 */
function theme_lmslabs_accent_css(?string $hex = null, ?string $family = null): string {
    $hex = $hex ?? theme_lmslabs_accent();
    $r = hexdec(substr($hex, 1, 2));
    $g = hexdec(substr($hex, 3, 2));
    $b = hexdec(substr($hex, 5, 2));
    $family = $family ?? theme_lmslabs_font()[0];
    $size = theme_lmslabs_font_size();
    return ':root{--ll-accent:' . $hex . ';--ll-accent-rgb:' . "$r,$g,$b" . ';--ll-font:' . $family .
        ';--ll-size:' . $size . 'px;}';
}

/**
 * The signed-in user's Cohort Branding (local_cohortbranding), normalised for this theme.
 *
 * The theme draws its colours from --ll-accent, its logo from the sidebar brand slot and its font from
 * --ll-font, so Cohort Branding's Boost selectors cannot reach them. This hands the cohort's values to the
 * layout instead. Returns null when the plugin is missing, the user has no enabled branding, or nothing usable is set.
 *
 * @return array|null ['accent' => ?string, 'secondary' => ?string, 'logo' => ?string, 'family' => ?string,
 *                     'fonturl' => ?string]
 */
function theme_lmslabs_cohort_brand(): ?array {
    global $USER;
    static $resolved = [];
    $userid = (int)($USER->id ?? 0);
    if (array_key_exists($userid, $resolved)) {
        return $resolved[$userid];
    }
    $resolved[$userid] = null;
    if (
        during_initial_install() || !$userid || !isloggedin() || isguestuser() ||
            !class_exists('\\local_cohortbranding\\manager')
    ) {
        return null;
    }
    $manager = '\\local_cohortbranding\\manager';
    try {
        $record = $manager::get_user_branding($userid);
    } catch (\Throwable $e) {
        debugging('theme_lmslabs: cohort branding lookup failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        return null;
    }
    if (!$record || empty($record->enabled)) {
        return null;
    }
    $accent = theme_lmslabs_clean_hex($record->primarycolor ?? null);
    $secondary = theme_lmslabs_clean_hex($record->secondarycolor ?? null);
    // Cohort Branding 1.4.4+ stores an uploaded logo file; get_logo_url() prefers it over the logo URL box.
    if (method_exists($manager, 'get_logo_url')) {
        $logo = (string)$manager::get_logo_url($record) ?: null;
    } else {
        $logo = !empty($record->logourl) ? ($manager::validate_url((string)$record->logourl) ?: null) : null;
    }
    $family = null;
    $fonturl = null;
    if (!empty($record->fontfamily)) {
        $name = trim(preg_replace('/[^A-Za-z0-9 ]/', '', (string)$record->fontfamily));
        if ($name !== '') {
            $family = '"' . $name . '", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, ' .
                '"Helvetica Neue", Arial, sans-serif';
            if (!empty($record->fonturl)) {
                $fonturl = $manager::validate_font_url((string)$record->fonturl) ?: null;
            }
        }
    }
    if (!$accent && !$secondary && !$logo && !$family) {
        return null;
    }
    $resolved[$userid] = [
        'accent' => $accent,
        'secondary' => $secondary,
        'logo' => $logo,
        'family' => $family,
        'fonturl' => $fonturl,
    ];
    return $resolved[$userid];
}

/**
 * Head CSS for the current user: the site accent and font, or the user's cohort brand when they have one.
 * Bootstrap's compiled $primary is site-wide, so its runtime variables are re-pointed too.
 *
 * @return string
 */
function theme_lmslabs_user_accent_css(): string {
    $brand = theme_lmslabs_cohort_brand();
    if (!$brand) {
        return theme_lmslabs_accent_css();
    }
    $css = theme_lmslabs_accent_css($brand['accent'], $brand['family']);
    $vars = [];
    if ($brand['accent']) {
        $hex = $brand['accent'];
        $rgb = hexdec(substr($hex, 1, 2)) . ',' . hexdec(substr($hex, 3, 2)) . ',' . hexdec(substr($hex, 5, 2));
        $vars[] = '--cohort-primary:' . $hex;
        $vars[] = '--bs-primary:' . $hex;
        $vars[] = '--bs-primary-rgb:' . $rgb;
        $vars[] = '--bs-link-color:' . $hex;
        $vars[] = '--bs-link-color-rgb:' . $rgb;
        $vars[] = '--primary:' . $hex;
    }
    if ($brand['secondary']) {
        $vars[] = '--cohort-secondary:' . $brand['secondary'];
    }
    if ($vars) {
        $css .= ':root{' . implode(';', $vars) . ';}';
    }
    if ($brand['accent']) {
        // Links compiled from the site $primary.
        $css .= 'body.ll-app #region-main a:not(.btn):not(.dropdown-item):not(.nav-link){color:var(--ll-accent);}';
    }
    return $css;
}

/**
 * Google Fonts stylesheet URL for the current user (cohort font first, then the site font).
 *
 * @return string|null
 */
function theme_lmslabs_user_font_url(): ?string {
    $brand = theme_lmslabs_cohort_brand();
    if ($brand && $brand['family']) {
        return $brand['fonturl'];
    }
    return theme_lmslabs_font()[1];
}

/**
 * Sidebar logo for the current user (cohort logo first, then the site logo).
 *
 * @param int $size
 * @return string|null
 */
function theme_lmslabs_user_logo_url(int $size = 80): ?string {
    $brand = theme_lmslabs_cohort_brand();
    if ($brand && $brand['logo']) {
        return $brand['logo'];
    }
    return theme_lmslabs_logo_url($size);
}

/**
 * Boost's layouts for the running version, with Boost's drawers layout swapped for ours.
 *
 * @return array [layouts, activityheaderconfig]
 */
function theme_lmslabs_boost_layouts(): array {
    $file = core_component::get_plugin_directory('theme', 'boost') . '/config.php';
    $boost = (function () use ($file) {
        global $CFG;
        $THEME = new stdClass();
        require($file);
        return $THEME;
    })();
    $layouts = $boost->layouts;
    foreach ($layouts as $name => $layout) {
        if (($layout['file'] ?? '') === 'drawers.php') {
            $layouts[$name]['file'] = 'saas.php';
        }
    }
    $layouts['login']['file'] = 'login.php';
    return [$layouts, $boost->activityheaderconfig ?? []];
}

/**
 * Main SCSS: MDS tokens, Boost's default preset, this theme, then the Moodle Design System layers.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_lmslabs_get_main_scss_content($theme): string {
    $boostdir = core_component::get_plugin_directory('theme', 'boost');
    // Moodle Design System 5.6.0 tokens first, so Boost, the theme and plugins can all read them.
    $scss = file_get_contents(__DIR__ . '/scss/mds/_tokens.scss');
    $scss .= "\n" . file_get_contents($boostdir . '/scss/preset/default.scss');
    $scss .= "\n" . file_get_contents(__DIR__ . '/scss/lmslabs.scss');
    // MDS components, the LMS Labs premium layer, then the bridge that applies both to Moodle markup.
    foreach (['_components', '_premium', '_bridge', '_controls'] as $part) {
        $scss .= "\n" . file_get_contents(__DIR__ . '/scss/mds/' . $part . '.scss');
    }
    // Course landing page and its editor (LMS Labs patterns built from MDS tokens).
    $scss .= "\n" . file_get_contents(__DIR__ . '/scss/landing.scss');
    return $scss;
}

/**
 * Variables injected before Bootstrap compiles.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_lmslabs_get_pre_scss($theme): string {
    $accent = theme_lmslabs_accent();
    $pre = file_get_contents(__DIR__ . '/scss/pre.scss');
    return '$primary: ' . $accent . ";\n" . $pre;
}

/**
 * Extra SCSS added after everything else.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_lmslabs_get_extra_scss($theme): string {
    return (string)get_config('theme_lmslabs', 'customscss');
}

/**
 * Is the major Moodle version at least the given branch (e.g. 500)?
 *
 * @param int $branch
 * @return bool
 */
function theme_lmslabs_branch_at_least(int $branch): bool {
    global $CFG;
    return (int)$CFG->branch >= $branch;
}

/**
 * Brand logo URL: the theme's own upload, then Moodle's compact logo, then Moodle's logo.
 *
 * @param int $size
 * @return string|null
 */
function theme_lmslabs_logo_url(int $size = 80): ?string {
    global $OUTPUT, $PAGE;
    $theme = theme_config::load('lmslabs');
    if (!empty($theme->settings->logo)) {
        $url = theme_lmslabs_absolute_url($theme->setting_file_url('logo', 'logo'));
        if ($url) {
            return $url;
        }
    }
    // Ask for a wide box so a landscape logo keeps its shape (it is shown by height).
    $url = $OUTPUT->get_compact_logo_url($size * 4, $size) ?: $OUTPUT->get_logo_url($size * 4, $size);
    return $url ? $url->out(false) : null;
}

/**
 * Contact details for the help card, or null when none are set.
 *
 * @return array|null
 */
function theme_lmslabs_contact(): ?array {
    $email = trim((string)get_config('theme_lmslabs', 'contactemail'));
    $phone = trim((string)get_config('theme_lmslabs', 'contactphone'));
    if ($email === '' && $phone === '') {
        return null;
    }
    return [
        'email' => $email ?: null,
        'phone' => $phone ?: null,
        'phonelink' => preg_replace('/[^0-9+]/', '', $phone),
    ];
}

/**
 * Serve the uploaded logo.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_lmslabs_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && ($filearea === 'logo' || $filearea === 'loginimage')) {
        $theme = theme_config::load('lmslabs');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}

/**
 * Login page image URL, if one was uploaded.
 *
 * @return string|null
 */
function theme_lmslabs_login_image_url(): ?string {
    $theme = theme_config::load('lmslabs');
    if (empty($theme->settings->loginimage)) {
        return null;
    }
    return theme_lmslabs_absolute_url($theme->setting_file_url('loginimage', 'loginimage'));
}

/**
 * theme_config::setting_file_url() returns a protocol-relative URL ("//host/..."); make it absolute.
 *
 * @param string|null $url
 * @return string|null
 */
function theme_lmslabs_absolute_url(?string $url): ?string {
    global $CFG;
    if (empty($url)) {
        return null;
    }
    if (strpos($url, '//') === 0) {
        return parse_url($CFG->wwwroot, PHP_URL_SCHEME) . ':' . $url;
    }
    return $url;
}

/**
 * Course formats that rely on Boost's course index drawer and get it unchanged.
 *
 * @return string[]
 */
function theme_lmslabs_drawer_formats(): array {
    return ['aicourse'];
}
