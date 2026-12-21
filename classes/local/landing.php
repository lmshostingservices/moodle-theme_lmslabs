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

use context_course;
use core_course_category;
use moodle_url;

/**
 * Course landing pages: the page a visitor sees before they enrol.
 *
 * Each course can switch its landing page on. When it is on, Moodle's Course information page and the
 * enrolment page (for people who aren't enrolled yet) open the landing page instead. Everything on it comes
 * from the course itself (sections, activities, teachers, enrolment methods), plus a few optional selling
 * points the teacher writes in the landing page editor.
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class landing {
    /** Text fields a teacher can edit. */
    const TEXT = ['tagline', 'outcomes', 'audience', 'requirements', 'duration', 'level', 'delivery', 'price', 'videourl', 'faq'];

    /** On/off fields a teacher can edit. */
    const FLAGS = ['showcurriculum', 'showteachers', 'showrelated', 'showlearners'];

    /** Level choices (string keys). */
    const LEVELS = ['beginner', 'intermediate', 'advanced', 'alllevels'];

    /** Delivery choices (string keys). */
    const DELIVERY = ['selfpaced', 'blended', 'facetoface', 'virtual'];

    /** Enrolment methods people use on their own (self enrolment and paid enrolment). */
    const SELFSERVICE = ['self', 'fee', 'paypal', 'stripepayment', 'sellcourses'];

    /** Moodle activity purpose => MDS Activity icon category. */
    const CATEGORY = [
        'assessment' => 'assessment', 'collaboration' => 'collaboration', 'communication' => 'communication',
        'interactivecontent' => 'interactive', 'content' => 'resource', 'other' => 'other',
    ];

    /** @var array courseid => record */
    protected static $cache = [];

    /**
     * The landing page settings for a course (defaults when it has none yet).
     *
     * @param int $courseid
     * @return \stdClass
     */
    public static function get(int $courseid): \stdClass {
        global $DB;
        if (!isset(self::$cache[$courseid])) {
            $rec = $DB->get_record('theme_lmslabs_landing', ['courseid' => $courseid]);
            if (!$rec) {
                $rec = (object)['id' => 0, 'courseid' => $courseid, 'enabled' => 0, 'timemodified' => 0];
                foreach (self::TEXT as $f) {
                    $rec->$f = '';
                }
                foreach (self::FLAGS as $f) {
                    $rec->$f = 1;
                }
            }
            self::$cache[$courseid] = $rec;
        }
        return clone self::$cache[$courseid];
    }

    /**
     * Whether the course's landing page is switched on.
     *
     * @param int $courseid
     * @return bool
     */
    public static function enabled(int $courseid): bool {
        if ($courseid <= 0 || $courseid == SITEID) {
            return false;
        }
        return !empty(self::get($courseid)->enabled);
    }

    /**
     * Settings with unsaved changes applied (for the editor's live preview, or before saving).
     *
     * @param \stdClass $rec current settings
     * @param array $data submitted values (only known fields are used)
     * @return \stdClass
     */
    public static function merge(\stdClass $rec, array $data): \stdClass {
        foreach (self::TEXT as $f) {
            if (array_key_exists($f, $data)) {
                $value = trim(clean_param((string)$data[$f], PARAM_TEXT));
                $max = in_array($f, ['duration', 'level', 'delivery', 'price'], true) ? 64 : ($f === 'tagline' ? 255 : 0);
                $rec->$f = $max ? \core_text::substr($value, 0, $max) : $value;
            }
        }
        if (array_key_exists('videourl', $data)) {
            $rec->videourl = self::video_embed($rec->videourl) ? \core_text::substr(clean_param($rec->videourl, PARAM_URL), 0, 1333)
                : '';
        }
        if (!in_array($rec->level, self::LEVELS, true)) {
            $rec->level = '';
        }
        if (!in_array($rec->delivery, self::DELIVERY, true)) {
            $rec->delivery = '';
        }
        foreach (self::FLAGS as $f) {
            if (array_key_exists($f, $data)) {
                $rec->$f = empty($data[$f]) ? 0 : 1;
            }
        }
        if (array_key_exists('enabled', $data)) {
            $rec->enabled = empty($data['enabled']) ? 0 : 1;
        }
        return $rec;
    }

    /**
     * Save a course's landing page settings.
     *
     * @param int $courseid
     * @param array $data submitted values
     * @return \stdClass the saved record
     */
    public static function save(int $courseid, array $data): \stdClass {
        global $DB;
        $rec = self::merge(self::get($courseid), $data);
        $rec->timemodified = time();
        if (!empty($rec->id)) {
            $DB->update_record('theme_lmslabs_landing', $rec);
        } else {
            unset($rec->id);
            $rec->id = $DB->insert_record('theme_lmslabs_landing', $rec);
        }
        self::$cache[$courseid] = clone $rec;
        return $rec;
    }

    /**
     * Non-empty, trimmed lines of a multi-line field.
     *
     * @param string|null $text
     * @return string[]
     */
    public static function lines(?string $text): array {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$text)), 'strlen'));
    }

    /**
     * Privacy-friendly embed URL for a YouTube or Vimeo link, or null.
     *
     * @param string|null $url
     * @return string|null
     */
    public static function video_embed(?string $url): ?string {
        $url = trim((string)$url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0&modestbranding=1';
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $url, $m)) {
            return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
        }
        return null;
    }

    /**
     * Where a Moodle page should go instead, when it belongs to a course with a landing page.
     *
     * Course information always opens the landing page. The enrolment page opens it for people who aren't
     * enrolled (enrolled people are sent on to the course by Moodle anyway). Teachers and admins coming from
     * Enrolment methods use other pages, so they are not affected.
     *
     * @param string $path URL path
     * @param array $get query parameters
     * @return moodle_url|null
     */
    public static function redirect_for(string $path, array $get): ?moodle_url {
        global $USER;
        if (!in_array($path, ['/course/info.php', '/enrol/index.php'], true)) {
            return null;
        }
        $id = (int)($get['id'] ?? 0);
        $keys = array_diff(array_keys($get), ['id']);
        if (!$id || $keys || !self::enabled($id)) {
            return null;
        }
        if (
            $path === '/enrol/index.php' && isloggedin() && !isguestuser()
                && is_enrolled(context_course::instance($id), $USER, '', true)
        ) {
            return null;
        }
        return self::url($id);
    }

    /**
     * The landing page URL for a course.
     *
     * @param int $courseid
     * @param array $params
     * @return moodle_url
     */
    public static function url(int $courseid, array $params = []): moodle_url {
        return new moodle_url('/theme/lmslabs/landing.php', ['id' => $courseid] + $params);
    }

    /**
     * Price text from the course's paid enrolment methods (lowest price), or null when enrolment is free.
     *
     * @param \stdClass[] $instances enabled enrolment instances
     * @return string|null
     */
    protected static function enrol_price(array $instances): ?string {
        $best = null;
        foreach ($instances as $inst) {
            $cost = isset($inst->cost) ? (float)unformat_float($inst->cost, true) : 0.0;
            if ($cost > 0 && ($best === null || $cost < $best[0])) {
                $best = [$cost, (string)($inst->currency ?? '')];
            }
        }
        if (!$best) {
            return null;
        }
        if ($best[1] !== '' && class_exists('\core_payment\helper')) {
            return \core_payment\helper::get_cost_as_string($best[0], $best[1]);
        }
        return format_float($best[0], 2);
    }

    /**
     * What the enrol card offers the person looking at the page.
     *
     * @param \stdClass $course
     * @param context_course $ctx
     * @param \stdClass $rec landing settings
     * @return array
     */
    protected static function cta(\stdClass $course, context_course $ctx, \stdClass $rec): array {
        global $USER, $CFG;
        $instances = enrol_get_instances($course->id, true);
        $canself = false;
        $guest = false;
        foreach ($instances as $inst) {
            $plugin = enrol_get_plugin($inst->enrol);
            if (!$plugin) {
                continue;
            }
            if ($inst->enrol === 'guest') {
                $guest = true;
                continue;
            }
            // Logged-out visitors can't be checked against the method's rules yet, so the self-service methods count.
            if ($plugin->show_enrolme_link($inst) || (!isloggedin() && in_array($inst->enrol, self::SELFSERVICE, true))) {
                $canself = true;
            }
        }
        $loggedin = isloggedin() && !isguestuser();
        $enrolled = $loggedin && is_enrolled($ctx, $USER, '', true);
        $staff = $loggedin && !$enrolled && has_capability('moodle/course:view', $ctx);
        $view = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $enrol = (new moodle_url('/enrol/index.php', ['id' => $course->id, 'nolanding' => 1]))->out(false);

        $price = $rec->price !== '' ? s($rec->price) : self::enrol_price($instances);
        $out = [
            'price' => $price,
            'free' => $price === null && ($canself || $guest),
            'primary' => null,
            'secondary' => null,
            'note' => null,
            'progress' => null,
        ];
        if ($enrolled) {
            $pct = null;
            if (!empty($course->enablecompletion) && class_exists('\core_completion\progress')) {
                $pct = \core_completion\progress::get_course_progress_percentage($course, $USER->id);
            }
            $out['primary'] = ['label' => get_string('lp_continue', 'theme_lmslabs'), 'url' => $view, 'icon' => icons::svg('play')];
            $out['note'] = get_string('lp_enrolled', 'theme_lmslabs');
            if ($pct !== null) {
                $pct = (int)round($pct);
                $out['progress'] = ['pct' => $pct, 'label' => get_string('lp_progress', 'theme_lmslabs', $pct)];
            }
            $out['free'] = false;
            $out['price'] = null;
        } else if ($staff) {
            $out['primary'] = ['label' => get_string('lp_opencourse', 'theme_lmslabs'), 'url' => $view,
                'icon' => icons::svg('arrow-up-right')];
        } else if (!$loggedin) {
            // The enrolment page asks them to log in first, then brings them straight back to enrol.
            $out['primary'] = ['label' => get_string('lp_logintoenrol', 'theme_lmslabs'), 'url' => $enrol,
                'icon' => icons::svg('log-in')];
            if (!empty($CFG->registerauth) && empty($CFG->authpreventaccountcreation)) {
                $out['secondary'] = ['label' => get_string('lp_createaccount', 'theme_lmslabs'),
                    'url' => (new moodle_url('/login/signup.php'))->out(false)];
            }
            if ($guest && !empty($CFG->guestloginbutton)) {
                $out['note'] = get_string('lp_guestnote', 'theme_lmslabs');
            }
        } else if ($canself) {
            $label = $price !== null ? get_string('lp_buy', 'theme_lmslabs') : get_string('lp_enrolnow', 'theme_lmslabs');
            $out['primary'] = ['label' => $label,
                'url' => $enrol, 'icon' => icons::svg('graduation-cap')];
            if ($guest) {
                $out['secondary'] = ['label' => get_string('lp_previewguest', 'theme_lmslabs'), 'url' => $enrol];
            }
        } else if ($guest) {
            $out['primary'] = [
                'label' => get_string('lp_previewguest', 'theme_lmslabs'), 'url' => $enrol, 'icon' => icons::svg('eye'),
            ];
        } else {
            $out['note'] = get_string('lp_byinvite', 'theme_lmslabs');
            $contact = theme_lmslabs_contact();
            $email = $contact['email'] ?? ($CFG->supportemail ?? '');
            if ($email) {
                $subject = rawurlencode(get_string('lp_asksubject', 'theme_lmslabs', format_string($course->fullname)));
                $out['secondary'] = [
                    'label' => get_string('lp_ask', 'theme_lmslabs'), 'url' => 'mailto:' . $email . '?subject=' . $subject,
                ];
            }
        }
        return $out;
    }

    /**
     * Sections and their activities, as visitors may see them.
     *
     * @param \stdClass $course
     * @return array [sections, counts]
     */
    protected static function curriculum(\stdClass $course): array {
        $modinfo = get_fast_modinfo($course, -1);
        $sections = [];
        $counts = ['activities' => 0, 'assessments' => 0, 'resources' => 0, 'sections' => 0, 'certificate' => false];
        $purposemap = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            if (!$section->visible || !empty($section->component)) {
                continue;
            }
            $items = [];
            foreach ($modinfo->sections[$section->section] ?? [] as $cmid) {
                $cm = $modinfo->cms[$cmid];
                if (!$cm->visible || !$cm->visibleoncoursepage || $cm->deletioninprogress || $cm->modname === 'label') {
                    continue;
                }
                if (!isset($purposemap[$cm->modname])) {
                    $purpose = plugin_supports('mod', $cm->modname, FEATURE_MOD_PURPOSE, MOD_PURPOSE_OTHER);
                    $purposemap[$cm->modname] = (string)($purpose ?: MOD_PURPOSE_OTHER);
                }
                $purpose = $purposemap[$cm->modname];
                $archetype = plugin_supports('mod', $cm->modname, FEATURE_MOD_ARCHETYPE, MOD_ARCHETYPE_OTHER);
                if ($purpose === MOD_PURPOSE_ASSESSMENT) {
                    $counts['assessments']++;
                } else if ($archetype == MOD_ARCHETYPE_RESOURCE || $purpose === MOD_PURPOSE_CONTENT) {
                    $counts['resources']++;
                }
                if (in_array($cm->modname, ['customcert', 'coursecertificate', 'certificate'], true)) {
                    $counts['certificate'] = true;
                }
                $counts['activities']++;
                $items[] = [
                    'name' => format_string($cm->name, true, ['context' => $cm->context]),
                    'type' => get_string('modulename', $cm->modname),
                    'icon' => $cm->get_icon_url()->out(false),
                    'purpose' => $purpose,
                    'category' => self::CATEGORY[$purpose] ?? 'other',
                ];
            }
            if ($section->section == 0 && !$items) {
                continue;
            }
            $summary = trim(html_to_text(format_text(
                $section->summary,
                $section->summaryformat,
                ['context' => context_course::instance($course->id), 'noclean' => false]
            ), 0, false));
            $sections[] = [
                'num' => count($sections) + 1,
                'name' => get_section_name($course, $section),
                'summary' => $summary !== '' ? shorten_text($summary, 220) : null,
                'items' => $items,
                'count' => count($items),
                'countlabel' => get_string(count($items) == 1 ? 'lp_activity1' : 'lp_activitiesn', 'theme_lmslabs', count($items)),
                'open' => count($sections) === 0,
            ];
        }
        $counts['sections'] = count($sections);
        return [$sections, $counts];
    }

    /**
     * Whether the current visitor may read this teacher's profile description.
     *
     * @param \stdClass $user
     * @param \stdClass $course
     * @return bool
     */
    protected static function can_see_bio(\stdClass $user, \stdClass $course): bool {
        global $CFG;
        require_once($CFG->dirroot . '/user/lib.php');
        if (!user_can_view_profile($user, $course)) {
            return false;
        }
        $hidden = array_filter(array_map('trim', explode(',', (string)($CFG->hiddenuserfields ?? ''))));
        return !in_array('description', $hidden) ||
            has_capability('moodle/course:viewhiddenuserfields', \context_course::instance($course->id));
    }

    /**
     * The course's teachers (Moodle's course contacts), with a short bio.
     *
     * @param \stdClass $course
     * @return array
     */
    protected static function teachers(\stdClass $course): array {
        global $DB, $CFG, $PAGE;
        $list = new \core_course_list_element($course);
        $contacts = $list->get_course_contacts();
        if (!$contacts) {
            return [];
        }
        $ids = array_keys($contacts);
        $users = $DB->get_records_list(
            'user',
            'id',
            $ids,
            '',
            'id, picture, imagealt, email, description, descriptionformat, ' .
                implode(', ', \core_user\fields::get_picture_fields())
        );
        $roles = array_filter(array_map('intval', explode(',', (string)($CFG->coursecontact ?? ''))));
        $taught = [];
        if ($roles) {
            [$uin, $uparams] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED, 'u');
            [$rin, $rparams] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED, 'r');
            $taught = $DB->get_records_sql_menu(
                "SELECT ra.userid, COUNT(DISTINCT ctx.instanceid)
                   FROM {role_assignments} ra
                   JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :lvl
                  WHERE ra.userid $uin AND ra.roleid $rin
               GROUP BY ra.userid",
                $uparams + $rparams + ['lvl' => CONTEXT_COURSE]
            );
        }
        $out = [];
        foreach ($contacts as $uid => $contact) {
            $u = $users[$uid] ?? null;
            if (!$u) {
                continue;
            }
            $usercontext = \context_user::instance($uid, IGNORE_MISSING);
            $bio = '';
            // The bio is part of the profile: show it only to visitors who may view that profile.
            if ($usercontext && trim((string)$u->description) !== '' && self::can_see_bio($u, $course)) {
                $desc = file_rewrite_pluginfile_urls($u->description, 'pluginfile.php', $usercontext->id, 'user', 'profile', null);
                $bio = shorten_text(
                    trim(html_to_text(format_text($desc, $u->descriptionformat, ['context' => $usercontext]), 0, false)),
                    260
                );
            }
            $picture = null;
            if (!empty($u->picture)) {
                $up = new \user_picture($u);
                $up->size = 100;
                $picture = $up->get_url($PAGE)->out(false);
            }
            $n = (int)($taught[$uid] ?? 1);
            $out[] = [
                'name' => fullname($u),
                'role' => $contact['rolename'],
                'picture' => $picture,
                'initials' => \core_text::strtoupper(
                    \core_text::substr($u->firstname, 0, 1) . \core_text::substr($u->lastname, 0, 1)
                ),
                'bio' => $bio !== '' ? $bio : null,
                'courses' => get_string($n == 1 ? 'lp_teaches1' : 'lp_teachesn', 'theme_lmslabs', $n),
                'profileurl' => isloggedin() && !isguestuser()
                    ? (new moodle_url('/user/profile.php', ['id' => $uid]))->out(false) : null,
            ];
        }
        return $out;
    }

    /**
     * Learners in a set of courses (people holding a student-type role).
     *
     * @param int[] $ids
     * @return array courseid => count
     */
    protected static function learner_counts(array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$in, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        return $DB->get_records_sql_menu(
            "SELECT ctx.instanceid, COUNT(DISTINCT ra.userid)
               FROM {role_assignments} ra
               JOIN {role} r ON r.id = ra.roleid AND r.archetype = 'student'
               JOIN {context} ctx ON ctx.id = ra.contextid AND ctx.contextlevel = :lvl
              WHERE ctx.instanceid $in
           GROUP BY ctx.instanceid",
            $params + ['lvl' => CONTEXT_COURSE]
        );
    }

    /**
     * Up to three other courses to look at next: the same category first.
     *
     * @param \stdClass $course
     * @return array
     */
    protected static function related(\stdClass $course): array {
        global $DB, $USER;
        $picked = $DB->get_records_select(
            'course',
            'id <> :id AND id <> :site AND visible = 1 AND category = :cat',
            ['id' => $course->id, 'site' => SITEID,
            'cat' => $course->category],
            'sortorder',
            'id, category, fullname, shortname, visible, summary, summaryformat',
            0,
            3
        );
        if (count($picked) < 3) {
            $more = $DB->get_records_select(
                'course',
                'id <> :id AND id <> :site AND visible = 1 AND category <> :cat',
                ['id' => $course->id, 'site' => SITEID,
                'cat' => $course->category],
                'timecreated DESC',
                'id, category, fullname, shortname, visible, summary, summaryformat',
                0,
                3 - count($picked)
            );
            $picked += $more;
        }
        $counts = self::learner_counts(array_keys($picked));
        $loggedin = isloggedin() && !isguestuser();
        $out = [];
        foreach ($picked as $c) {
            $cctx = context_course::instance($c->id);
            $cat = core_course_category::get($c->category, IGNORE_MISSING, true);
            $enrolled = $loggedin && is_enrolled($cctx, $USER, '', true);
            $n = (int)($counts[$c->id] ?? 0);
            $out[] = [
                'name' => format_string($c->fullname, true, ['context' => $cctx]),
                'code' => format_string($c->shortname, true, ['context' => $cctx]),
                'category' => $cat ? $cat->get_formatted_name() : null,
                'image' => courseimage::url($c),
                'tint' => $c->id % 6,
                'initials' => \core_text::strtoupper(\core_text::substr(preg_replace('/[^\pL\pN]/u', '', $c->shortname), 0, 2)),
                'learners' => $n ? get_string($n == 1 ? 'lp_learners1' : 'lp_learnersn', 'theme_lmslabs', $n) : null,
                'url' => $enrolled ? (new moodle_url('/course/view.php', ['id' => $c->id]))->out(false)
                    : (self::enabled((int)$c->id) ? self::url((int)$c->id)->out(false)
                    : (new moodle_url('/course/info.php', ['id' => $c->id]))->out(false)),
            ];
        }
        return $out;
    }

    /**
     * Everything the landing page template needs.
     *
     * @param \stdClass $course
     * @param \stdClass|null $rec settings to show (defaults to the saved ones)
     * @param bool $embed rendering inside the editor's preview
     * @return array
     */
    public static function export(\stdClass $course, ?\stdClass $rec = null, bool $embed = false): array {
        global $CFG;
        $ctx = context_course::instance($course->id);
        $rec = $rec ?? self::get($course->id);
        $canedit = !$embed && has_capability('moodle/course:update', $ctx);

        $name = format_string($course->fullname, true, ['context' => $ctx]);
        $summaryhtml = file_rewrite_pluginfile_urls($course->summary, 'pluginfile.php', $ctx->id, 'course', 'summary', null);
        $summaryhtml = format_text($summaryhtml, $course->summaryformat, ['context' => $ctx, 'overflowdiv' => false]);
        $summarytext = trim(html_to_text($summaryhtml, 0, false));
        $lead = $rec->tagline !== '' ? $rec->tagline : ($summarytext !== '' ? shorten_text($summarytext, 180) : null);

        $cat = core_course_category::get($course->category, IGNORE_MISSING, true);
        [$sections, $counts] = self::curriculum($course);
        $teachers = $rec->showteachers ? self::teachers($course) : [];
        $learners = (int)(self::learner_counts([$course->id])[$course->id] ?? 0);
        $langs = get_string_manager()->get_list_of_translations();
        $lang = $course->lang ?: ($CFG->lang ?? 'en');
        $langname = isset($langs[$lang]) ? trim(preg_replace('/[\s\x{200E}\x{200F}]*\(.*$/u', '', $langs[$lang])) : $lang;

        $outcomes = self::lines($rec->outcomes);
        $outcomesfromsections = false;
        if (!$outcomes) {
            // No outcomes written yet: what the course covers, from its section names.
            $outcomes = array_slice(array_column($sections, 'name'), 0, 8);
            $outcomesfromsections = true;
        }
        $faq = [];
        foreach (self::lines($rec->faq) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
                $faq[] = ['q' => $parts[0], 'a' => $parts[1]];
            }
        }

        $badges = 0;
        if (!empty($CFG->enablebadges) && !empty($CFG->badges_allowcoursebadges)) {
            global $DB;
            [$sin, $sparams] = $DB->get_in_or_equal([1, 3], SQL_PARAMS_NAMED);
            $badges = $DB->count_records_select('badge', "courseid = :cid AND status $sin", ['cid' => $course->id] + $sparams);
        }

        // What the course includes (shown in the enrol card).
        $includes = [];
        $add = function (string $icon, string $text) use (&$includes) {
            $includes[] = ['icon' => icons::svg($icon), 'text' => $text];
        };
        if ($counts['sections']) {
            $key = $counts['sections'] == 1 ? 'lp_sections1' : 'lp_sectionsn';
            $add('layers', get_string($key, 'theme_lmslabs', $counts['sections']));
        }
        if ($counts['resources']) {
            $add('file-text', get_string(
                $counts['resources'] == 1 ? 'lp_resources1' : 'lp_resourcesn',
                'theme_lmslabs',
                $counts['resources']
            ));
        }
        if ($counts['assessments']) {
            $add('list-checks', get_string(
                $counts['assessments'] == 1 ? 'lp_assess1' : 'lp_assessn',
                'theme_lmslabs',
                $counts['assessments']
            ));
        }
        if ($rec->duration !== '') {
            $add('clock', s($rec->duration));
        }
        if ($badges) {
            $add('award', get_string($badges == 1 ? 'lp_badges1' : 'lp_badgesn', 'theme_lmslabs', $badges));
        }
        if ($counts['certificate']) {
            $add('medal', get_string('lp_certificate', 'theme_lmslabs'));
        }
        if (!empty($course->enablecompletion)) {
            $add('circle-check', get_string('lp_tracking', 'theme_lmslabs'));
        }
        $add('globe', get_string('lp_access', 'theme_lmslabs'));

        // Quick facts under the title.
        $facts = [];
        if ($rec->showlearners && $learners) {
            $facts[] = ['icon' => icons::svg('users'),
                'text' => get_string($learners == 1 ? 'lp_learners1' : 'lp_learnersn', 'theme_lmslabs', $learners)];
        }
        if ($rec->duration !== '') {
            $facts[] = ['icon' => icons::svg('clock'), 'text' => s($rec->duration)];
        }
        $facts[] = ['icon' => icons::svg('languages'), 'text' => $langname];
        $facts[] = ['icon' => icons::svg('calendar'), 'text' => get_string(
            'lp_updated',
            'theme_lmslabs',
            userdate(max((int)$course->timemodified, (int)$rec->timemodified), get_string('strftimemonthyear', 'langconfig'))
        )];

        $badgesrow = [['text' => format_string($course->shortname, true, ['context' => $ctx])]];
        if ($rec->level !== '') {
            $badgesrow[] = ['text' => get_string('lp_level_' . $rec->level, 'theme_lmslabs'), 'info' => true];
        }
        if ($rec->delivery !== '') {
            $badgesrow[] = ['text' => get_string('lp_delivery_' . $rec->delivery, 'theme_lmslabs')];
        }

        $glance = [
            ['value' => $counts['sections'], 'label' => get_string('lp_g_sections', 'theme_lmslabs')],
            ['value' => $counts['activities'], 'label' => get_string('lp_g_activities', 'theme_lmslabs')],
            ['value' => $counts['assessments'], 'label' => get_string('lp_g_assessments', 'theme_lmslabs')],
        ];
        if ($rec->showlearners && $learners) {
            $glance[] = ['value' => $learners, 'label' => get_string('lp_g_learners', 'theme_lmslabs')];
        }

        $dates = [];
        $datefmt = get_string('strftimedate', 'langconfig');
        if (!empty($course->startdate)) {
            $dates[] = ['label' => get_string('startdate'), 'value' => userdate($course->startdate, $datefmt)];
        }
        if (!empty($course->enddate)) {
            $dates[] = ['label' => get_string('enddate'), 'value' => userdate($course->enddate, $datefmt)];
        }

        $audience = self::lines($rec->audience);
        $requirements = self::lines($rec->requirements);
        $showcurriculum = $rec->showcurriculum && $sections;
        $nav = [['id' => 'll-lp-overview', 'label' => get_string('lp_nav_overview', 'theme_lmslabs')]];
        if ($showcurriculum) {
            $nav[] = ['id' => 'll-lp-curriculum', 'label' => get_string('lp_nav_curriculum', 'theme_lmslabs')];
        }
        if ($teachers) {
            $nav[] = ['id' => 'll-lp-teachers', 'label' => get_string(
                count($teachers) == 1 ? 'lp_nav_teacher' : 'lp_nav_teachers',
                'theme_lmslabs'
            )];
        }
        if ($faq) {
            $nav[] = ['id' => 'll-lp-faq', 'label' => get_string('lp_nav_faq', 'theme_lmslabs')];
        }

        $cta = self::cta($course, $ctx, $rec);
        $video = self::video_embed($rec->videourl);
        $total = $counts['activities'];
        $pageurl = self::url($course->id)->out(false);

        return [
            'courseid' => $course->id,
            'name' => $name,
            'lead' => $lead,
            'badges' => $badgesrow,
            'category' => $cat ? ['name' => $cat->get_formatted_name(),
                'url' => (new moodle_url('/course/index.php', ['categoryid' => $cat->id]))->out(false)] : null,
            'facts' => $facts,
            'teachersline' => $teachers ? [
                'avatars' => array_slice($teachers, 0, 3),
                'text' => count($teachers) == 1 ? get_string('lp_taughtby1', 'theme_lmslabs', $teachers[0]['name'])
                    : get_string('lp_taughtbyn', 'theme_lmslabs', (object)[
                        'name' => $teachers[0]['name'], 'n' => count($teachers) - 1,
                    ]),
            ] : null,
            'image' => courseimage::url($course),
            'initials' => \core_text::strtoupper(\core_text::substr(preg_replace('/[^\pL\pN]/u', '', $course->shortname), 0, 2)),
            'tint' => $course->id % 6,
            'video' => $video,
            'outcomes' => $outcomes ? ['items' => array_map(function ($t) {
                return ['text' => $t];
            }, $outcomes), 'heading' => get_string($outcomesfromsections ? 'lp_covers' : 'lp_learn', 'theme_lmslabs')] : null,
            'summary' => $summarytext !== '' ? $summaryhtml : null,
            'glance' => $glance,
            'dates' => $dates,
            'curriculum' => $showcurriculum ? [
                'sections' => $sections,
                'meta' => get_string('lp_curriculummeta', 'theme_lmslabs', (object)['s' => count($sections), 'a' => $total]),
                'expandable' => count($sections) > 1,
            ] : null,
            'audience' => $audience ? array_map(function ($t) {
                return ['text' => $t];
            }, $audience) : null,
            'requirements' => $requirements ? array_map(function ($t) {
                return ['text' => $t];
            }, $requirements) : null,
            'hasaudiencereq' => $audience || $requirements,
            'teachers' => $teachers ?: null,
            'faq' => $faq ?: null,
            'related' => $rec->showrelated ? (self::related($course) ?: null) : null,
            'nav' => $nav,
            'cta' => $cta,
            'includes' => $includes,
            'pageurl' => $pageurl,
            'mailurl' => 'mailto:?subject=' . rawurlencode($name) . '&body=' . rawurlencode($pageurl),
            'enabled' => (bool)$rec->enabled,
            'owner' => $canedit ? [
                'editurl' => (new moodle_url('/theme/lmslabs/landingedit.php', ['id' => $course->id]))->out(false),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
                'on' => (bool)$rec->enabled,
            ] : null,
            'embed' => $embed,
            'i' => [
                'check' => icons::svg('check'), 'play' => icons::svg('play'), 'chevron' => icons::svg('chevron-down'),
                'copy' => icons::svg('copy'), 'mail' => icons::svg('mail'), 'pencil' => icons::svg('pencil'),
                'eye' => icons::svg('eye'), 'eyeoff' => icons::svg('eye-off'), 'arrow' => icons::svg('arrow-up-right'),
                'users' => icons::svg('users'), 'info' => icons::svg('circle-info'), 'book' => icons::svg('book-open'),
                'target' => icons::svg('target'), 'user' => icons::svg('user-round'), 'list' => icons::svg('list-checks'),
                'question' => icons::svg('file-question'), 'star' => icons::svg('sparkles'), 'cap' => icons::svg('graduation-cap'),
                'layers' => icons::svg('layers'), 'calendar' => icons::svg('calendar-days'), 'share' => icons::svg('share'),
            ],
        ];
    }
}
