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
 * Landing page editor: switch the course's landing page on, write its selling points, see it live.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use theme_lmslabs\local\icons;
use theme_lmslabs\local\landing;

$id = required_param('id', PARAM_INT);
$course = get_course($id);
$context = context_course::instance($course->id);
require_login($course, false);
require_capability('moodle/course:update', $context);

// Saves come in by fetch() and answer with JSON; the page itself is a plain GET.
$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '' && confirm_sesskey()) {
    $data = (array)data_submitted();
    if ($action === 'toggle') {
        $data = ['enabled' => optional_param('enabled', 0, PARAM_BOOL)];
    } else {
        // Unticked checkboxes aren't sent: every flag the form shows counts as off unless it came in.
        foreach (landing::FLAGS as $f) {
            $data[$f] = !empty($data[$f]) ? 1 : 0;
        }
    }
    $rec = landing::save($course->id, $data);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'enabled' => (bool)$rec->enabled,
        'saved' => get_string(
            'lpe_savedat',
            'theme_lmslabs',
            userdate($rec->timemodified, get_string('strftimetime', 'langconfig'))
        ),
    ]);
    die();
}

$PAGE->set_context($context);
$PAGE->set_url(new moodle_url('/theme/lmslabs/landingedit.php', ['id' => $course->id]));
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('lpe_title', 'theme_lmslabs'));
$PAGE->set_heading(get_string('lpe_title', 'theme_lmslabs'));
$PAGE->add_body_class('ll-landingedit-page');
$PAGE->requires->strings_for_js(['lpe_unsaved', 'lpe_saving', 'lpe_savefailed', 'lpe_nowon', 'lpe_nowoff'], 'theme_lmslabs');
$PAGE->requires->js(new moodle_url('/theme/lmslabs/javascript/landingedit.js'));

$rec = landing::get($course->id);
$choices = function (array $keys, string $prefix, string $current, array $icons) {
    $out = [];
    foreach ($keys as $k) {
        $out[] = [
            'value' => $k,
            'label' => get_string($prefix . $k, 'theme_lmslabs'),
            'help' => get_string('lpe_' . $prefix . $k, 'theme_lmslabs'),
            'icon' => icons::svg($icons[$k]),
            'checked' => $current === $k,
        ];
    }
    return $out;
};

$flags = [];
foreach (landing::FLAGS as $f) {
    $flags[] = ['name' => $f, 'label' => get_string('lpe_' . $f, 'theme_lmslabs'), 'checked' => !empty($rec->$f)];
}
$text = function (string $f) use ($rec) {
    return (string)$rec->$f;
};

$data = [
    'courseid' => $course->id,
    'coursename' => format_string($course->fullname, true, ['context' => $context]),
    'sesskey' => sesskey(),
    'actionurl' => $PAGE->url->out(false),
    'previewurl' => landing::url($course->id, ['embed' => 1, 'draft' => 1])->out(false),
    'pageurl' => landing::url($course->id)->out(false),
    'enabled' => !empty($rec->enabled),
    'tagline' => $text('tagline'),
    'outcomes' => $text('outcomes'),
    'audience' => $text('audience'),
    'requirements' => $text('requirements'),
    'duration' => $text('duration'),
    'price' => $text('price'),
    'videourl' => $text('videourl'),
    'faq' => $text('faq'),
    'levels' => $choices(landing::LEVELS, 'lp_level_', (string)$rec->level, [
        'beginner' => 'circle-play', 'intermediate' => 'trending-up', 'advanced' => 'trophy', 'alllevels' => 'layers']),
    'deliveries' => $choices(landing::DELIVERY, 'lp_delivery_', (string)$rec->delivery, [
        'selfpaced' => 'globe', 'blended' => 'repeat', 'facetoface' => 'users-round', 'virtual' => 'video']),
    'flags' => $flags,
    'i' => [
        'eye' => icons::svg('eye'), 'save' => icons::svg('save'), 'arrow' => icons::svg('arrow-up-right'),
        'copy' => icons::svg('copy'), 'info' => icons::svg('circle-info'),
    ],
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('theme_lmslabs/landingedit', $data);
echo $OUTPUT->footer();
