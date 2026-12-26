# Changelog

All notable changes to the Premium SaaS theme (theme_lmslabs) are listed here.

## [v1.9.22] - 2026-12-26

Nothing to do after upgrading. Dropdowns on admin settings pages (every plugin's settings, such as Country, Voice language and Default voice) showed a second box around the real dropdown, with an empty strip on its right. Each dropdown now has one clean box, as everywhere else on the site.

## [v1.9.21] - 2026-12-23

Nothing to do after upgrading. Fixes the course index drawer on activity pages (SCORM packages, quizzes, assignments, content-creator and AI visual-learning activities, and every other activity type): opening the index used to float it on top of the activity, hiding part of it underneath. The index now slides the activity across instead, exactly as it already did on the course home and section pages, so the activity stays fully visible to the right of the open index.

## [v1.9.20] - 2026-12-23

Nothing to do after upgrading. Stacked radio buttons and checkboxes (Completion conditions, Restrict access rules, admin settings radio groups, and anywhere else a group of options lists vertically) now have proper spacing between each option, instead of reading almost touching.

## [v1.9.19] - 2026-12-23

Nothing to do after upgrading. On the Course settings page for a course using the AI Course Format, the page could get stuck part-way down with no way to scroll further, hiding the lower "AI course format" options (hero banner, next/previous arrows and the rest). It now scrolls normally like every other settings page. The page also has a clearer button at the top to open the full, classic Moodle course settings screen, replacing the small text link that used to sit at the bottom of the page.

## [v1.9.18] - 2026-12-23

Nothing to do after upgrading. The left-hand sidebar now reads as elevated above the page, the same way the top bar does, with a soft shadow along its right edge.

## [v1.9.17] - 2026-12-22

Nothing to do after upgrading. In AI Course Format courses the course index drawer has a second close "X" of its own (built by the AI Course Format plugin, not by this theme); it still said "Close course index" after v1.9.16. It now matches the drawer's own close button and says "Close the Course Index" too.

## [v1.9.16] - 2026-12-22

Nothing to do after upgrading. Fixes the tooltip text on the course index's two buttons: the top bar button now always says "Open/Close Course Index" (it no longer switches wording depending on whether the index is open), and the X that closes the index drawer itself now says "Close the Course Index". The top bar's bottom edge now carries the same soft shadow as the course index drawer, so it reads as elevated the same way.

## [v1.9.15] - 2026-12-22

Nothing to do after upgrading. The theme font (Noto Sans, the Moodle Design System typeface, or the font you pick in the theme settings) now wins over a font another plugin publishes, so the whole site and the plugin players use one typeface.

## [v1.9.14] - 2026-12-22

Nothing to do after upgrading. The course index no longer covers the section content (the page moves over to make room), and the extra arrow button beside the page is gone: the top bar button is the only one.

## [v1.9.13] - 2026-12-22

Nothing to do after upgrading. Restores page padding that an earlier change today removed from
every page, not just the full-screen activity player it was meant for.

- An "every page runs edge to edge" change earlier today zeroed the page's own margin everywhere,
  including this theme's admin pages (Courses and categories, People, Programs...), which ended up
  flush against the browser edge on every side. Real padding (top, bottom, left and right) is back
  as the default on every ordinary page, desktop and mobile. Only the course home and the activity
  player itself stay edge to edge, since that's where format_aicourse's own hero banner and the
  course-index drawer are actually designed to meet the frame's edges directly.

## [v1.9.12] - 2026-12-22

Nothing to do after upgrading. The grade badge in the top bar no longer touches the activity title.

## [v1.9.11] - 2026-12-22

Nothing to do after upgrading. The top bar course index button now uses Moodle's standard course index icon.

## [v1.9.10] - 2026-12-22

Nothing to do after upgrading. The course index now floats over the course for every role as intended in 1.9.9 (it
was still shrinking the page on some views).

## [v1.9.9] - 2026-12-22

Nothing to do after upgrading. **One course index button for everyone.** In courses that use the AI course
format, the left arrow in the top bar is now the standard course index button (list icon, "Open course index"
tooltip). It opens and closes the course index for students, teachers and admins alike, and the index floats
over the course instead of taking a column, so the course keeps its full width in every role. The index starts
closed until it has been opened once; a student who closes it can always open it again.

## [v1.9.8] - 2026-12-22

Nothing to do after upgrading. No behaviour change — this release only fixes a CI/process issue
behind v1.9.5 through v1.9.7, which otherwise contain everything this release does.

Moodle Plugin CI has been failing on GitHub since v1.9.5, unnoticed until now: its code-checker
step runs with `--max-warnings 0`, so a plain warning fails the build the same as an error, and
the three new lang strings added for the course/section/activity heading in v1.9.5
(`activity`, `course`, `section`) were inserted out of the file's required alphabetical order,
with an explanatory comment above them that the checker also doesn't allow in the middle of that
list. Both are style-only: the strings themselves were already correct and in use. Re-sorted into
their correct positions with the comment removed; phpcs is now clean under the same
`--max-warnings 0` CI actually runs with, not just a plain run of it.

## [v1.9.7] - 2026-12-22

Nothing to do after upgrading. Two more fixes found during the same round of live testing as
v1.9.6, on a course using the AI Course Format. **Not yet verified against a live Moodle site**
(see note below).

- On a graded activity, the course/section/activity progress indicator in the top bar can show a
  raw mark ("50/100") instead of a plain ring. That mark is rendered by the format as a pill
  sized to its own text, inside the same 32px box we use for the plain ring — so the pill simply
  overflowed that box to the left, landing on top of the activity title beside it. The box now
  sizes itself to whichever of the two it actually holds, instead of clamping both to one fixed
  size.
- Every page's content sat flush against the bottom edge of the top bar, with no breathing room
  at all — a side effect of the edge-to-edge frame fix in v1.9.5, which was meant for the outer
  frame's edges, not the gap between the bar and a page's own heading. Top padding is back; left,
  right and bottom stay flush as before.

## [v1.9.6] - 2026-12-22

Nothing to do after upgrading — this only does anything on a course using the AI Course Format
with its player-style course index. **Not yet verified against a live Moodle site** (see note
below).

Two fixes to the left-hand course index's own header strip (course name, progress ring, course
logo), reported live straight after v1.9.5 shipped:

- The header could scroll out of view. Our own CSS makes the course index's content area scroll
  as one box, and the format inserts this header as the very first thing inside that box, right
  before the activity list — so expanding a section long enough to need scrolling carried the
  header away with it, leaving the top of the sidebar blank. The header is now pinned to the top
  of that scroll area, so it stays on screen no matter how far the list below it scrolls.
- The header could also be stuck permanently blank for anyone who had ever collapsed the old
  drop-down banner before this theme removed its chevron: the format sizes both from one shared
  setting, and with the chevron gone there was no longer any control left to re-expand it. The
  header's size is now forced back to the format's own normal, expanded geometry regardless of
  that saved setting, since this theme's own top bar already shows the course name and progress
  and the banner itself stays hidden either way.

## [v1.9.5] - 2026-12-22

Nothing to do after upgrading — this only does anything on a course using the AI Course Format,
and is on by default there. **Not yet verified against a live Moodle site** (see note below).

Fixed during first-round live testing: the original hero banner wasn't actually disappearing —
format_aicourse's sticky-hero CSS sets its own `display` with `!important` for the sticky
behaviour, which beat the plain `hidden` attribute. Now hidden with an inline `!important` as
well, which always wins. Also: an activity with completion tracking switched off ("No completion
tracking") was being misread as a course/section page, since it was detected by the presence of
a completion indicator rather than something every activity page has — fixed to detect by the
section-name label instead. Also: the AI Tutor toggle (and, in editing mode, the banner
generate/remove buttons) were keeping their own accent-filled hero styling, so they stood out
much larger and more colourful than the icons beside them — all four are now the same plain,
34px icon-button style as the rest of the top bar.

Also fixed: on a site where `theme_lmslabs` was already installed before this release, the new
"Combine course navigation into the top bar" setting's default wasn't actually taking effect —
Moodle only writes an `admin_setting_configcheckbox`'s default into the database on a fresh
plugin install, not when upgrading one already present, so it read as unset rather than on. Now
treated as on unless someone has explicitly switched it off.

Also fixed: the original banner kept showing no matter what, specifically on activity pages,
section pages and reports (it did relocate correctly on the course home page). format_aicourse
only renders its hero straight into the page on the course home page; everywhere else, its own
JS parks the hero inert inside a `<template>` and moves it into the page itself, on its own
timing, as a footer script with no guaranteed order relative to this theme's. This theme's
relocation code was running once, immediately, before format_aicourse had moved its hero out of
that template — found nothing, and quietly did nothing. It now also runs again on the
`format_aicourse:heroplaced` event format_aicourse fires once it has placed the hero, so it
catches both cases.

Also fixed: the AI Tutor toggle, the prev/next chevrons, the completion indicator and the
activity title were still inconsistent in size (and the AI Tutor button still coloured) once
relocated. Stripping their inline `style` attribute (the earlier fix) never addressed this,
because none of it is inline — format_aicourse applies a shared 44px touch-target floor
(`min-inline-size`/`min-block-size`) to every one of these controls via its own class selectors,
and the AI Tutor and banner generate/delete buttons additionally get an accent gradient
background, a coloured box-shadow and an animated shine via their own `aicourse-hero-ai-btn`
class; the activity title gets its font-size from a `aicourse-title-xs/sm/md/lg/xl` tier class
picked per course. All of this is external-stylesheet, class-selector CSS with no `!important`
of its own, so it was quietly beating this theme's own (lower-specificity) styling every time.
Now overridden with `!important` where theirs has none, which reliably wins regardless of their
selector's own specificity; the title's size-tier class is also stripped outright in JS, since
unlike the icons' functional classes it carries no click handler to preserve.

Also fixed: on an AI Course Format course, the page content still sat centred in a capped,
roughly 1400px-wide column with visible grey either side on a wider screen, even after the fix
above. The format itself caps and centres that column for its own default look, with a selector
specific enough to beat this theme's own "full width" rule regardless of load order. Now matched
and beaten on its own terms, so the course content genuinely fills the available width on every
screen size.

Also fixed: the course index (the topic/activity list down the left) was being hidden outright
for every student, with no way to reopen it, any time the course used the AI Course Format --
previously it only showed for a teacher or admin who had switched on "Show the side menu for
teachers and admins inside a course". The course index is a student's own course navigation, not
admin chrome, so it's unrelated to that setting: it's now open by default for everyone and can be
collapsed and reopened same as before, unaffected by whether the viewer can edit the course. A
teacher can still hide it entirely for the whole course via the format's own "Show the course
index" setting, same as before.

Also fixed: a handful of icons that this theme draws itself (not format_aicourse's) were solid
even in places meant to read as quiet, icon-only UI -- the course index toggle, notification bell
and similar. These now draw Font Awesome's regular (outline) style wherever Font Awesome Free
actually ships one, which is the Moodle Design System's own rule for subtle UI; it has none for
several very common shapes (house, graduation cap, the chevrons, the AI sparkle), so those still
draw solid, since Font Awesome Free gives us nothing else to draw there.

Also fixed: every page had a fixed 24px/32px/32px (top/sides/bottom) margin of empty space
around its content, coming from the theme's own page wrapper rather than from Moodle or any
plugin — most visible on a full-screen activity like a SCORM player, which looked boxed-in with
grey margin on all four sides instead of using the screen it had. That wrapper padding is now
removed everywhere (desktop and mobile), so content fills all the space the layout gives it. This
applies to every page, not just activity players — a dashboard or settings page now also runs
edge-to-edge; individual cards, panels and forms still have their own internal spacing, so text
isn't sitting flush against the browser edge.

Also fixed: the content frame itself (everything to the right of the side menu) was floating
inset from the browser's top, right and bottom edges by a small gap, with rounded corners and a
drop shadow framing it like a card — on top of, not instead of, the page-wrapper margin fixed
above. That look is gone: the frame now runs flush to every edge, square corners included, on
every page, with and without the side menu showing.

Also fixed: the relocated top-bar icons for Course home, Grades, AI Tutor and the activity
prev/next chevrons were showing as solid filled shapes instead of the thin outline strokes
format_aicourse itself draws them as. format_aicourse's own markup already draws these with the
SVG's own `fill="none"` plus a 2px `stroke`, but this theme's top-bar icon styling set a CSS
`fill` on the same elements — and CSS always overrules that kind of presentation attribute,
regardless of which colour it's set to — silently turning the outline into a solid shape. Now set
to `fill: none` with the colour on `stroke` instead, so they render as the outline they were
always meant to be.

### Added
- On a course using the AI Course Format (format_aicourse), the course's own Course home, Grades,
  AI Tutor, progress and (on an activity page) previous/next activity controls now move into the
  top bar, and the separate banner underneath it is hidden. The top bar's breadcrumb trail is
  replaced by this while it's active. Any other course format is unaffected either way.
- New setting: **Combine course navigation into the top bar** (Appearance → LMS Labs). On by
  default; switch it off to keep the course format's own banner instead.
- The activity-page completion indicator covers all three real states: the clickable manual
  toggle, the static automatic tick/pending ring, and the graded-activity mark — each with a
  hover tooltip naming the owning section and the completion condition.
- The relocated title in the top bar now carries a small heading above it — COURSE, SECTION or
  ACTIVITY — naming which of the three you're looking at, with the course's, section's or
  activity's own name underneath. The top bar is taller to fit this, and the progress ring and
  all the top-bar icons are a little larger to match.

### Implementation note
This moves the AI Course Format's own hero elements into the top bar with JavaScript (it doesn't
touch format_aicourse's code), so its existing click handlers — the AI Tutor toggle, manual
completion, banner generate/remove — keep working unchanged. It has been checked for syntax and
against Moodle's own code-style checker, but **not yet exercised on a live Moodle course with the
AI Course Format installed** — there wasn't one reachable to test against while building this.
Please click through a real course (home page, a section, and an activity, in both a learner and
a teacher/editing-mode view) before this goes out to anyone.

## [v1.9.4] - 2026-12-22

Nothing to do after upgrading.

### Changed
- The "My courses" back pill, shown in the top bar when the side menu is hidden, is icon-only now — it was showing both the arrow icon and a "My courses" text label, which took up more room than it needed to. The label is still there for screen readers.
- "Need help?" in the top bar is now a single icon that opens a small popover, instead of always showing the full email address and phone number as text. Clicking an address or number in the popover copies it to the clipboard rather than opening a mail or dialer app.

## [v1.9.3] - 2026-12-22

Hotfix for v1.9.2, found in review rather than reported. Nothing to do after upgrading.

### Fixed
- Teachers and site administrators managing a course's competencies lost the Competencies tab from the course tab row once the side menu started hiding for them too (v1.9.1/1.9.2). That removal was only ever meant for learners; it was tied to the same immersive-view flag as the side menu, which went unnoticed while the side menu hid only for learners. It is now tied to edit capability instead, so it only ever removes the tab for people who can't edit the course.

## [v1.9.2] - 2026-12-22

Hotfix for v1.9.1. Nothing to do after upgrading.

### Fixed
- Page scrolling inside a course (for example the course home in editing mode, where the drag-and-drop "Add content" controls live) stopped working for teachers and site administrators after v1.9.1. v1.9.1 skipped loading the course index entirely while the side menu was hidden, which also skipped JavaScript the course content editor depends on. The side menu and course index drawer (icon rail included) are still hidden by default, now purely with CSS, the same way the side menu itself always was — nothing server-side is skipped any more.

## [v1.9.1] - 2026-12-22

Nothing to do after upgrading, but read the new default below.

### Changed
- Inside a course, the side menu is now hidden for every role by default, not just for learners — including teachers and site administrators. This also removes the Boost course index drawer (and its collapsed icon-rail toggle) on those pages, since the drawer was still showing even when the side menu itself was hidden. The top bar's own shortcut icons still get everyone back to their dashboard, My courses or Site admin.
- Add a new setting, "Show the side menu for teachers and admins inside a course" (off by default), under Appearance › Premium SaaS › Courses, to bring the side menu and course index back for teachers and site administrators. Learners stay immersive either way.

## [v1.9.0] - 2026-12-21

Fixes from the Moodle Marketplace review. Nothing to do after upgrading, but read the changes to defaults below.

### Removed
- The LMS Labs footer bar, the "LMS Labs add-ons" menu and its explainer pages, and the Beacon Reports explainer page. Menu links to other plugins only appear when that plugin is installed. Their settings are deleted on upgrade.
- The YouTube link in the help centre. Help guides for other plugins only show when that plugin is installed.

### Security
- People page bulk messaging needs moodle/site:sendmessage and moodle/course:bulkmessaging, and respects each person's messaging privacy.
- The Participants page respects separate groups, email identity settings, hidden last access and the report/progress capabilities. Learners no longer see other people's emails or progress.
- Bulk enrol only offers roles the teacher may assign in that course.
- The course edit page checks Moodle's capability for each field (names, category, ID number, summary, visibility, language, self enrolment). Course images are checked as real images within the upload limit.
- The outgoing mail server settings are for site administrators only.
- The message panel, member search, badge pages and teacher bios only show details the viewer may see.
- Activity overrides only target groups and learners in the teacher's own groups and in that activity.
- Course backup clean-up only deletes course backups.

### Changed
- All ajax pages are now Moodle web services (db/services.php) called through core/ajax.
- Site Owners use the theme's own role (lmslabssiteowner). An existing "siteowner" role is only adopted if it already has the theme's capability.
- Copying admin notices to Site Owners is now opt-in and only covers safe notice types; it is switched off on upgrade.
- The AI course format is opt-in. Existing courses are no longer converted automatically: site administrators can convert them from the Hosting provider page after a confirmation.
- Course creators are only enrolled in their new course when a creator role is configured.
- Privacy export covers every user preference the theme stores.
- Missing strings, GPL headers on JavaScript files.

## [v1.8.7] - 2026-12-21

Nothing to do after upgrading. Sites that already switched the add-ons menu on keep it.

### Changed
- The "LMS Labs add-ons" menu (plugins this site does not have yet) is now off by default. Switch it on in the theme's Hosting settings ("Show LMS Labs add-ons in the menu").
- The add-on and Beacon Reports explainer pages now link to LMS Labs on the Moodle Marketplace instead of lms-labs.com.

## [v1.8.6] - 2026-12-17

Nothing to do after upgrading.

### Fixed
- "View as" no longer throws you onto the Dashboard editor. Every choice now keeps you on the page you're on:
  - Inside a course, Student and Teacher switch your role in that course and reload the same page, and Site Owner switches you back to your own role, still on that page. You can go straight from Student to Teacher and back without returning to your own role first.
  - The role you're currently viewing as is ticked.
  - On the Dashboard and the Dashboard defaults page, the three choices still open that role's live Dashboard, since that is what the Dashboard looks like to them.
  - Elsewhere outside a course, Moodle can only switch roles inside a course, so Student and Teacher are greyed out with "Works inside a course" instead of sending you somewhere else.

## [v1.8.5] - 2026-12-16

Nothing to do after upgrading.

### Fixed
- The "View as" top-bar shortcut always jumped to the Dashboard editor, even when clicked from inside a course. "View as Student" and "View as Teacher" now switch your role in that course and keep you on the page you're on - the same real role-switch the "Student View" pill already uses, so "Return to my view" undoes this too. "View as Site Owner", and any of the three outside a course, still open that role's live Dashboard editor as before.

## [v1.8.4] - 2026-12-16

Nothing to do after upgrading.

### Fixed
- Clicking "Save as default for all [Role]" on the Dashboard defaults page (Site administration, or the new "View as" shortcut from 1.8.3) crashed with "Call to undefined method core\session\manager::restart()". That method doesn't exist in Moodle core; it's now the real one, restart_with_write_lock().

## [v1.8.3] - 2026-12-16

Nothing to do after upgrading.

### Added
- A "View as" shortcut in the top bar, next to Edit mode, for Site Owners. Opens the live Dashboard editor for Students, Teachers or Site Owners directly — no more going through Site administration to find it.

### Fixed
- The "AI" badge beside a nav item that opens an AI-powered plugin (e.g. the left-hand sidebar, the Grading page) could, in some cases, show its hidden explanatory text instead of hiding it — and since the badge and its row had no width limit, that text spilled over the nav item below it, hiding that item's label. The badge is now hard-capped in width and the row now clips anything that doesn't fit, so this can no longer happen.

## [v1.8.2] - 2026-12-16

Moodle Marketplace terms for free plugins. Includes 1.8.1 (Dashboard defaults). Nothing to do after upgrading.

### Changed
- The LMS Labs bar in the footer is now off by default on new sites. Sites that upgrade keep what they had: the setting is now "Show the LMS Labs bar" (Site administration > Appearance > Premium SaaS > Hosting, or the Hosting page).
- The bar no longer carries the "10% more AI credits" promo code link to lms-labs.com pricing.
- The tip on the Grading page now links to LMS Labs on the Moodle Marketplace.

## [v1.8.1] - 2026-12-16

### Added
- **Dashboard defaults** (Site admin › Appearance › Site › Dashboard defaults, Site Owners): three tabs, Students, Teachers and Site Owners, each a real, live-editable Dashboard. Add, remove and drag blocks exactly as that role should see them — it saves the moment you change it, the same as any Dashboard.
- **Save as default for all Students / Teachers / Site Owners**: pushes the layout shown on a tab out to everyone currently holding that role, replacing their Dashboard (including anyone who had customised their own) with it. Confirms first.
- A person's very first Dashboard visit now starts from their own role's default (Student, Teacher or Site Owner) instead of Moodle's single built-in default. Anyone who already has a personal Dashboard, auto-seeded or hand-built, keeps it untouched.
- New capability `theme/lmslabs:managedashboarddefaults`, granted to Site Owner by default.

## [v1.8.0] - 2026-12-15

### Added
- Courses and categories, rebuilt to be quicker to use:
  - **Search finds categories as well as courses.** Type a course name, short name or category name. Matching categories appear as one-click chips above the results, the match is highlighted, and categories that are closed open while you search. When nothing matches, a clear message offers to reset the search and filters.
  - **Category tree on the left** with course counts (including sub-categories). Click a category to see only its courses; the address keeps the choice, so a refresh or a shared link opens the same category. Branches fold and stay folded.
  - **Cards or List.** List view fits a whole category on one screen and shows each course's category. The choice is remembered.
  - **A ⋯ menu on every course:** Open, Course settings, Participants, Move to…, Copy course, Back up, Delete course. Each item shows only for people allowed to use it.
  - **A ⋯ menu on every category:** Edit, Add sub-category, Hide or Show (with every course in it), Make a program, Delete.
  - **Move courses** with Move to… (searchable list of categories), by ticking several and using the bulk bar, or by dragging a course onto a category in the tree.
  - **Bulk actions:** tick courses to show, hide or move them together.
  - **Undo** on the message after every show, hide and move.
- Ctrl K search finds categories. Managers land on that category in Courses and categories; everyone else in the course catalogue.

### Changed
- Category sections in the main area line up instead of stepping in (the tree shows the nesting). Empty categories take one slim line instead of a large card; parent categories whose courses sit in sub-categories show no "empty" line.
- Field tips on this page only appear once (search, filters, New category, New course) instead of on every category and course.
- Help centre: the two Courses and categories guides have new screenshots and steps, plus a new guide, "Course menus, moving and bulk actions".

### Fixed
- Managers and course creators given rights in only some categories can open Courses and categories (as on Moodle's own page) and see it in the menu. Before, they got an error page. "Add a course" in the menu uses a category they can add to.
- Opening Moodle's course management page for a category (`/course/management.php?categoryid=…`) now opens that category, not the whole list.
- LMS Labs add-on pages showed a "missing string" debug message for add-ons in the Users and Courses groups.
- Moodle 4.5 with developer debugging on: a JavaScript error on every page ("Reactive components needs a main DOM element"), because the footer printed Moodle's end-of-page scripts before the debug panel they look for.
- The "add a course" tile used a solid accent fill on hover; it is now a thin outline, as everywhere else.

Nothing to do after upgrading. No database changes.

## [v1.7.4] - 2026-12-12

### Added
- Site Shield (`tool_siteshield`) in **Admin Tools** in the left menu, with its own shield icon. It shows for people who can view Site Shield. On sites without it, site admins see it under LMS Labs add-ons with a short page on what it does.

Nothing to do after upgrading. Pairs with Site Shield 1.0.0 (works without it).

## [v1.7.3] - 2026-12-10

### Added
- Client Portal 2.5: learners whose organisation uses them see **My procedures** and **My licences and tickets** in the left menu, next to the course catalogue. They only show when the person has procedures to read or their organisation tracks licences and tickets.

Nothing to do after upgrading. Pairs with Client Portal 2.5.0 (works without it: the items just don't show).

## [v1.7.2] - 2026-12-07

### Fixed
- Cohort Branding: a logo uploaded for a cohort (Cohort Branding 1.4.4 or later) shows in the sidebar. The theme only read the older Logo URL box, so uploaded logos were missing.
- Dark mode follows the site or cohort accent colour. Since 1.7.0 the dark palette fixed buttons, links and focus rings to Moodle blue, so a cohort's colour (and a custom site accent) disappeared in dark mode. The accent is lifted slightly so it stays readable on dark backgrounds.

Nothing to do after upgrading. Pairs with Cohort Branding 1.4.5.

## [v1.7.1] - 2026-12-04

### Fixed
- Release checks: input that must stay raw (passwords, JSON cleaned before use) carries the LMS Labs release-pipeline review marker, and calls split over several lines follow the pipeline's layout rule. No change in behaviour.
- README: the trademark notice stays; the affiliation disclaimer is gone.

Includes everything in 1.7.0 (course landing pages and the Moodle Design System pass), which never reached the update server. Nothing to do after upgrading.

## [v1.7.0] - 2026-12-03

### Added
- Course landing pages. Every course can switch on a landing page: the page people see before they enrol. With it on, Moodle's Course information page, and the enrolment page for anyone not yet enrolled, open the landing page instead (links into the course from the catalogue land there too).
  - Built from the course itself: title, picture, category, teachers (with their profile bio), sections and activities (with MDS activity icons by type), learner count, dates, badges, certificate and completion tracking, and the price of a paid enrolment method.
  - A sticky enrol card offers the right next step for each visitor: Log in to enrol, Enrol now (or the price), Look inside as a guest, Continue learning (with progress) for enrolled learners, Open course for teachers, or Ask about this course when enrolment is by invitation.
  - Hero with tagline, level and delivery badges, "What you will learn", at-a-glance stat tiles, collapsible course content with Expand all, Who this course is for, Before you start, your trainers, FAQ, related courses, Copy link and Email sharing, an in-page nav that follows the scroll, a trailer that only loads when played, and a buy bar on phones.
  - Landing page editor (course menu > Landing page, for anyone who can edit course settings): an MDS Switch turns the page on at once; tagline, outcomes, level and delivery (choice cards), duration, price, trailer, audience, requirements, FAQ and which parts to show, with a live preview of the real page at desktop size that updates as you type.
  - Teachers looking at their own landing page see a bar saying whether visitors see it, with Edit landing page and Open course.
  - New table `theme_lmslabs_landing` (upgrade step 2026120301); a course's landing page is deleted with the course.

### Changed
- Moodle Design System audit and fixes (measured on 29 screens before and after; see `docs/mds-audit-1.7.0.md`):
  - One set of control heights: 32px small, 42px default, 48px large (new `scss/mds/_controls.scss`). Default buttons are now 42px, the same as fields, so buttons and fields in one row line up. Before: 29 different heights; after: every button, field, select, pill, icon button and segment is one of the three (MDS switch, checkbox and pagination keep their MDS sizes).
  - No clickable control under 32px (was 164: icon buttons in table rows, shortcut add, filter Clear, sort, segment buttons).
  - Icons inside buttons and pills are drawn at the MDS 12px glyph (were 6px in pills and 9px in buttons, so many read as dots).
  - Rows of controls share one centre line: page-header actions, filter bars, toolbars and the top bar (35 misaligned rows down to 1, an input with buttons inside it).
  - Badge text no longer overflows its line (MDS badge line height 12px under 14px text).
  - Type and corners on the MDS scale: 560 raw font sizes (13px, 12.5px, 13.5px, 15px...) now use MDS size tokens plus one caption size (12px); 405 raw corner radii (7px, 9px, 10px, 14px, 18px...) now use the MDS radius tokens.
  - Course card status ("Visible") is an outlined MDS badge instead of a solid green block.

## [v1.6.0] - 2026-12-03

### Changed
- Moodle Design System alignment. The whole theme now follows the Moodle Design System (MDS 5.6.0, `@moodlehq/design-system`), finished in the LMS Labs premium style:
  - MDS design tokens are loaded first, and every theme colour, border, surface and text variable is now an alias of an MDS semantic token, so Moodle core, the theme and LMS Labs plugins share one palette.
  - Noto Sans, the MDS typeface, is built in and is the default font (16px body text, MDS heading scale). Geist moves to the Google Fonts list.
  - Icons are Font Awesome Free 6.7.2, the MDS icon set, in solid style (replacing Lucide). Every icon keeps its place.
  - Default accent is Moodle blue (#0f6cbf). The one-click colour picker now offers the MDS colour primitives. Sites still on the old default colour or text size move to the MDS defaults on upgrade; any colour or size someone chose stays.
  - Standard controls everywhere (Moodle core pages, plugin pages and the theme's own screens) use MDS anatomy, sizes and states: buttons (40px, 32px small, one primary per view), fields (42px, 8px radius, focus outline plus soft halo), checkboxes, radios, switches (32 x 18), badges, alerts, menus, tooltips, nav pills, breadcrumbs, pagination (34px) and progress bars. Empty-state calls to action are now outline buttons so each view keeps a single primary.
  - The MDS component CSS ships with the theme, so any page using MDS markup (`mds-btn`, `mds-badge` and so on) renders correctly.
  - Green status text uses an AA-contrast shade (#18803f); the LMS Labs brand green stays for fills and outlines.
- The theme now passes Moodle's own plugin checks (Code Checker, PHPDoc Checker and stylelint) with no errors or warnings. Inline SVG data images in the styles moved to `pix/mds/` and are loaded through the theme's image server. Nothing changes for clients.

### Added
- Responsible AI (EU AI Act). Every menu entry and marking button that opens an AI-powered LMS Labs plugin (AI Course Builder, AI revision, AI Essay Grader) carries an "AI" badge (Art 50(1)). The Help centre gains a "Using AI on this site" panel listing the site's AI-powered plugins, what each does, and five plain rules for using them responsibly (Art 4 AI literacy). The panel appears only when the site has AI-powered plugins. The theme itself makes no AI requests and holds no AI keys. See `docs/eu-ai-act.md`.
- Bring your own AI. When AI Grader Central Config 1.1.0 or later is installed, "Bring your own AI" appears in the Admin tools menu (with an AI badge) for people who can manage it. It opens the page where a site chooses, for each kind of AI, Moodle AI, its own key or LMS Labs credits. The theme stores no keys.

## [v1.5.43] - 2026-11-17

### Added
- "Course catalogue" in the left menu and the shortcut picker, under My courses, for anyone who belongs to a client when Client Portal 2.1 or later is installed. It lists the courses of the person's organisations and the site's courses open to join.

## [v1.5.42] - 2026-11-13

### Added
- "Clients report" in the left menu's Reports group when Client Portal 2.0.1 or later is installed. It opens the site owner's report on every client: courses built, trainers, learners, active learners, enrolments, LMS Labs credits used and the amount to invoice. Shown only to people who can manage clients. The Reports group now also appears without Beacon if this report is available.

## [v1.5.41] - 2026-11-13

### Added
- Popular admin tasks at the top of the shortcut picker: Add a new user, All users, Upload users, Bulk user actions, Add a cohort, Cohorts, Courses and categories, Add a course, Upload courses, Restore a course, Programs, Install plugins, Site notifications, Theme settings and Purge caches. As with every shortcut, each person only sees the tasks their role can open.
- Default shortcuts for teachers and students. Site Owners (and site admins) get Mine / Teachers / Students tabs in the shortcuts panel and set one default set for all teachers and one for all students. Anyone who has not made their own set sees their group's default, with a note saying so. Changing anything makes the set their own, and "Reset to the default shortcuts" goes back. New capability `theme/lmslabs:manageshortcuts`, given to Site Owners and Managers by default.

### Changed
- Shortcuts a person cannot open on the current page are now hidden in the shortcuts panel too, not just in the top bar (no more "not available" rows). They stay saved and come back wherever the person can use them.

## [v1.5.40] - 2026-11-12

### Added
- Personal shortcuts in the top bar, beside the Dashboard, My courses and Site admin icons. Admins, teachers and students each pin up to 8 pages with the + button: choose the page, choose an icon and set the tooltip shown on hover. Reorder, edit or remove them from the same panel; changes save instantly.
- Shortcuts are role aware. The page list offers exactly what that person already has in their own menus (sidebar, site admin menu and avatar menu), and every shortcut is rebuilt from those menus on each page, so it only shows where the person can open it. Course tools (Grades, Participants, Grading and so on) are pinned from inside a course and then appear in every course where the person can use them, and step aside in Student view.
- Shortcuts are stored as a user preference (`theme_lmslabs_shortcuts`) and included in the privacy export.

### Fixed
- Escape now closes the shortcuts panel after a save too (the panel redraws, which used to move keyboard focus out of it). Focus stays in the panel after each save.
- Inside a course, a pinned course tool the person cannot use there (for example Marking in Student view) now says "Not available to you here" instead of "Shows inside your courses".

## [v1.5.39] - 2026-11-12

### Added
- Client portal (local_clientportal) now appears in the left menu under Users, opening its Clients page for anyone allowed to manage clients (site admins, Managers and Site Owners). When it is not installed, site admins see it under LMS Labs add-ons with a short explanation.

### Fixed
- AI Course Builder now shows in the Courses menu for teachers who were given the builder in their own course category, not only for site-wide builders. Before, they could open the builder but had no link to it.
- The menu now keeps an LMS Labs add-on highlighted on its inner pages too (editing a cohort branding, CSV import, the course builder wizard and plan review, a client's staff and owned enrolments), so you never lose your place.
- AI Course Builder and Client portal pages get the full-width tool layout, like the other LMS Labs plugins.

## [v1.5.38] - 2026-11-11

### Fixed
- Cohort Branding now applies in the Premium SaaS theme. The theme's colours come from `--ll-accent`, its logo from the sidebar brand slot and its font from `--ll-font`, none of which Cohort Branding's Boost selectors reach. The layout now reads the signed-in user's cohort branding and uses its primary colour as the accent (sidebar, buttons, links, focus rings, Bootstrap runtime variables), its logo in the sidebar, and its font. Users without cohort branding still get the site settings.
- The admin colour picker no longer wipes the font and text-size variables while previewing a colour.

## [v1.5.37] - 2026-11-11

### Fixed
- LMS Labs plugin tool pages (Cohort branding, Training matrix, Recertification and the rest) now give plain Moodle tables the full content width and the theme's soft card edge, so a table no longer stops part-way across the page or loses its bottom and right borders.
- Icon-only buttons (such as the back arrow on the cohort members screen, program move/edit buttons and people paging) no longer get a "?" tip icon squashed inside them; they show their tip on hover.

## [v1.5.36] - 2026-11-10

### Fixed
- Pages using the Premium SaaS layout no longer fail with "Class theme_lmslabs\\local\\setup not found". The Get started helper class was missing from the v1.5.35 package; it is restored as `classes/local/getstarted.php` (renamed so no theme file ends in setup.php), with the checklist steps, progress and the hide-card preference.
- The sidebar Get started card can no longer break a page: if its helper is unavailable or a check fails, the card is simply left out.
- The hide-card preference is now included in privacy exports.

## [v1.5.35] - 2026-11-09
- Include the Course Builder and conditional Course Report entries in the LMS Labs course navigation.

## [v1.5.34] - 2026-11-07
- Add the AI Course Builder entry and conditional Course Report link to course navigation.

## [v1.5.33] - 2026-11-05

### Added
- Report Studio now appears in the left menu under Reports › Beacon Reports, after Charts, and is highlighted while you're on it. It only shows when the installed Beacon includes Report Studio (Beacon 2.14 or later).
- The "Beacon Reports is not installed" page and the Beacon help guide now mention Report Studio.

## [v1.5.32] - 2026-11-04

### Fixed
- AI course format: when the course index is hidden, the banner and cards now fill the full width instead of leaving a blank column on the left. Reopening the index brings the column back.

## [v1.5.31] - 2026-11-04

### Fixed
- Pages no longer show the same heading twice. When a plugin repeats the page title just under the top bar, the repeat is hidden and the title with its (i) explanation stays.

## [v1.5.30] - 2026-11-04

### Changed
- When your site has a logo, it stands alone at the top of the menu with no site name beside it, sized by height so wide and square logos both fit. Without a logo, the initial and site name still show.

## [v1.5.29] - 2026-11-04

### Fixed
- Beacon Reports, Help centre, Members, My badges and Notifications now check the right permission at the top of the page, so the release checks no longer warn.

## [v1.5.28] - 2026-11-04

### Added
- Remedial learning (local_aiquizremedial) fits the theme: trainers get Remedial learning and learners get My revision in the Workplace training menu, its pages open full width with no course index, and every filter, button and page heading has a tip.
- A page heading with the course name for Remedial learning insights opened inside a course.

## [v1.5.27] - 2026-11-04

### Changed
- Help centre screenshots retaken to show the Workplace training menu, field tips and the full-width plugin pages. The help chapter is renamed Workplace training to match the video.

## [v1.5.26] - 2026-11-04

### Added
- Every page heading on the LMS Labs plugin pages and the main admin pages has a (i) that explains, in a sentence or two, what the page is for.
- Field and button tips for Email students, Group management, Course availability, Recertification, Auto-suspend, Course prerequisites, Training matrix, Training pathways, Evidence export, Media optimiser and Cohort branding.

### Changed
- Plugin pages opened for one course (Group management, Course availability, Recertification, Auto-suspend, Prerequisites) now use the full width, with no course index down the left.
- The Training menu group is now called Workplace training.

## [v1.5.25] - 2026-11-04

### Added
- The Help centre now follows the full video tutorial chapter by chapter: every screen, in the same order, with a 4K screenshot, numbered pins and the video timestamp for each step.
- Guides for Email students, Group management, Course availability, Recertification, Auto-suspend, Course prerequisites, Evidence export, Media optimiser and Cohort branding.

## [v1.5.24] - 2026-11-06

### Added
- Help centre guides for Training matrix and pathways, and for the LMS Labs add-ons in the left menu.

### Fixed
- Licence notices from plugins are shown once, in a clear lock card, instead of repeating on a blank page.
- Spacing under tables on plugin pages, and a cleaner list box where a plugin uses a multi-select.
- The Training matrix header is a quiet card in your accent colour.
- Developer notices about optional sources are hidden from learners on My training.
- The Purge all caches link no longer shows at the foot of every page (it stays in the menu).

## [v1.5.23] - 2026-11-06

### Fixed
- Group access banner from the Group management plugin was hidden behind the sidebar and top bar. It now shows under the top bar.
- Training matrix, staff cards and pathways blocks now use the theme accent, spacing and type, and stay compact on the dashboard.

## [v1.5.22] - 2026-11-06

### Added
- LMS Labs add-ons in the menu: Email students, Group management, Course availability, Recertification, Auto-suspend, Course prerequisites, Training matrix, Training pathways, Evidence export, Media optimiser and Cohort branding appear in the right menu section when installed, and open the plugin's own page.
- New Training menu section for the training matrix, pathways and evidence export. Learners see "My training" and "My pathways".
- Add-ons a site does not have yet show to site admins in one quiet, collapsed "LMS Labs add-ons" group with an Add-on tag, a tooltip and an info page. A theme setting hides it.
- Notifications page redesigned: grouped by day, unread dot, one-click mark as read, icons by type.

### Removed
- Tenants and branding. Per-cohort logos, colours and site names now come from the Cohort branding plugin. The old table and logos are removed on upgrade.

## [v1.5.21] - 2026-11-03
### Added
- Gradebook: choose how marks show (S / NYS, marks, percent, grade or points), filled green and magenta cells, a colour changer for each teacher, smart column widths, sticky learner column, a live Cohort row and stat chips. A "Needs marking" cell opens the marking screen (Fast Grade for assignments, the AI essay grader for quiz essays when installed).
- Course settings: an "AI course format" card so teachers can change the banner, arrows, course index and cards without leaving the page.
- My courses: new top section, kept compact: title row (Programs button beside it), the Continue card first and a short progress card beside it with a segmented status bar and a one-line legend. Numbers inside the progress rings are now centred.
- My courses and Today: the resume card shows a progress ring and the next activities as circles.
### Changed
- Release checks: request values are read through Moodle functions instead of PHP superglobals, free-text fields no longer use raw parameter types, site name and email-host settings are listed under this theme, and code style fixes (function spacing, class braces, multi-line calls) across all PHP files.
- Help centre: every numbered circle now joins a thin line to an accent-coloured outline box around the exact part of the screen. All guide screenshots were retaken in 4K on Moodle 5.3 and each box is measured from the live page, so it always sits on the right control. Hovering a step lights its box.
- Help centre: fixed a database error that stopped the Help centre opening for teachers who are not allowed to create courses site-wide.
- Back to Premium SaaS view from the Moodle site administration pages now opens the Dashboard instead of an unstyled copy of the admin tree.
- Help centre: screenshots now show at full resolution in a wider column, with numbered markers on the screenshot that match the steps (hover a step to light its marker). Longer tutorials use tall screenshots that scroll.
- Speed: the Dashboard Today panel (progress, marking counts, calendar) is cached for a minute per person, so it no longer runs those queries on every load.
- Speed: every link click now lights the menu item and starts a progress bar immediately; pages cross-fade while the sidebar stays put (browser view transitions).
- Help centre: all screenshots recaptured sharper and larger; popup now shows text on the left and the screenshot on the right, and opens above the whole page; card images load as you scroll.
- Help centre: guides open in a large centred popup (big screenshot, steps beside it, close button) instead of the narrow side panel; the page and cards use the full width.
- Help centre: new Full tutorials topic with 10 long guides (Programs, Speed Up, 2FA, SSO, Beacon reports, new site setup).
- The top-bar admin menu now has a Help centre link.
- Dashboard greeting box: removed the coloured gradient shading; it is now plain white.
- Faster view switching: "Advanced settings" and "Back to Premium SaaS view" now go straight to the page in one step (no separate switch request), with an instant progress bar.
- Double headings: a heading in the page body that repeats the page title (for example Purge caches) is now hidden.
- Dashboard and My courses: the Continue card and its neighbour are now both soft grey, with an accent edge and a small lift on hover.
- AI course format: the player-style course index (course title, total time, time on each activity) and the format's own banner arrows and tutor now load inside Premium SaaS course pages.
- AI course format pages show the format exactly as designed, with the site's accent colour: 51px section rows, edge to edge, level with the banner.
- AI course format banner arrow appears when you hover the banner (always visible on touch screens and when the banner is closed).
- Site administration menu icon is now always in the top bar for site managers, in the same position on every page.
- Footer: "Data retention summary" and "Get the mobile app" links removed.
- Admin Tools menu: Simple 2FA and SSO (auth_simple2fa) appears automatically for site admins when installed.
- Help centre: a searchable, filterable guide library with screenshots, in a new Help group in the left menu. Guides open in a side panel; search highlights matches, and it opens on the guides for your role.
- Get started page moved to getstarted.php: some web servers block any address ending in setup.php, which made the page fail to load.
- Empty "all clear" messages (dashboard, calendar, reports) are a quiet grey line with a small green tick instead of a solid green box.
- "Back to Premium SaaS view" button moved to the bottom left so it never covers Continue and other buttons.
- Dashboard and My courses: Continue and its neighbour card now match: same height, same flat edge, no raised glow, and an empty week is one calm centred line.
- Field tips use a modern "?" icon.
- Greens across the theme use #24c45f; the pale green and yellow tints are gone.

## [v1.4.0] - 2026-11-02
### Added
- Gradebook page: every learner and every mark in one grid. Type a mark and press Enter to save; the course total and averages update at once. Filters for work waiting to be marked and for gaps, learner search, CSV download.
- Overrides page for assignments and quizzes: one screen per activity, quick buttons for extra time, a new due date or extra attempts, for people or groups.
- Course Badges page: create, switch on, award and review badges in one place.
- Question bank page with banks, categories, preview and edit links.
- Tenants and branding: tenants with their own cohort, accent colour, logo and site name, picked from a sign-in link.
- Search is aware of where you are: search this course or the whole site, Tab switches between them.
- Hosting provider page rebuilt in the Premium SaaS style.
- Tooltips on every control of Programs, People, Courses and categories, Groups, Members and Get started.
### Changed
- The LMS Labs bar no longer shows on the sign-in page, and learners do not see it inside a course.
- Theme pages keep the Premium SaaS look when an administrator is in Boost view.
### Fixed
- Message drawer script error on Moodle 5.0 to 5.2 (its markup now loads before its script).
- Course index script error on theme pages inside a course.

## [v1.3.0] - 2026-11-02
### Added
- People page replaces Moodle's browse list of users: quick-filter cards, one row of filters (cohort, category, course, group, role, status, profile field), removable chips, saved views with a default, sort, and a bulk bar (suspend, reactivate, add to cohort, Moodle bulk actions).
- Courses and categories on one page: category sections with course cards, Visible/Hidden badges, one-click visibility switch, drag to reorder, filters, search and a Make a program button per category.
- Program badges on course cards (step number and unlock rule).
- Grading page in every course: assignments and essay quizzes with counts waiting, one click into Fast Grade or AI Essay Grader when installed.
- Hosting provider settings page (site administrators only) with a switch to hide the LMS Labs bar.
- LMS Labs AI credits promo button (10% more credits) in the LMS Labs bar.
- One-click file uploads on theme settings.
- LMS Labs flask browser tab icon.
### Changed
- Theme renamed to Premium SaaS (component stays theme_lmslabs).
- AI Course Format courses use Boost's own course index drawer so the format's player and index work as designed.
- Fast Grade's floating button sits inside the frame and above sticky Save bars.
- Speed Up shows only to people who can open it; Site Owners get read-only access when it is installed.
### Fixed
- Pages frozen (no scrolling) on AI Course Format courses.
- Trainers in Student view could be locked out of a program course with no way back.
- A "completed" unlock rule on a course without completion tracking could never be met; it now falls back to "everything submitted".
- Program lock check could fail if the completion library was not loaded.
- The bulk edit footer left an 8 px sliver visible.

## [v1.2.0] - 2026-11-01
### Added
- Programs by audience (cohort, category, course, group, standard and custom profile fields, any/all).
- Redesigned groups, group members and cohort members pages.
- Beacon Reports sub-menu and Admin Tools section (Speed Up, Purge caches).
- Get started checklist for Site Owners.
### Fixed
- Logo URL handling on sites with protocol-relative file URLs.

## [v1.1.0] - 2026-11-01
### Added
- My courses as Programs with progress rings, headings, ordering and unlock rules.
- Immersive course view for learners.
- Premium login page; site, brand, typography, contact and SMTP settings.
- Site Owner role.

## [v1.0.0] - 2026-11-01
### Added
- First release: left sidebar app shell on Boost, one-click accent colour, one-click student view, command search (Ctrl K), Boost view for site administrators, LMS Labs footer bar.
