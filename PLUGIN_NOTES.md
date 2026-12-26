# theme_lmslabs (Premium SaaS) — plugin notes

Durable, code-level knowledge for whoever (human or Claude) next touches this repo. Decisions and
release evidence live in the Claude Project docs; this file is the "how it actually works and what
has bitten us before" reference, versioned with the code.

## What it does

A Boost child theme that turns Moodle into a premium SaaS-style admin panel: left sidebar nav,
light soft-grey design, one-click site colour, one-click Student view, a cut-down "Site Owner"
role for clients (the hosting provider keeps full Boost/site-admin access), and a non-removable
footer/branding bar promoting LMS Labs and LMS Hosting Services. Product name shown to users:
"Premium SaaS" (by LMS Labs) — never "the LMS Labs theme" and never described as "free" anywhere
(pricing may change).

Full feature list and install steps: see the `documentation`/`docs` block the live feed returns
(`https://lms-labs.com/api/plugins/versions` → `theme_lmslabs`), which is the canonical,
up-to-date copy of what ships.

## Architecture, key files

- `layout/saas.php` — the theme's main layout. Decides `$formatsync` (true when the current course
  uses a course format that owns Boost's own course-index drawer — currently the AI course format,
  `theme_lmslabs_drawer_formats()`) and `$courseindexopen`. Builds `$templatecontext`, including the
  `i.*` icon map passed into the mustache template.
- `templates/saas.mustache` — the whole page shell: sidebar, top bar (`.ll-topbar`), the single
  course-index toggle button (`.ll-ci-toggle`, top bar, since v1.9.9), the `theme_boost/drawer`
  partial for the course index itself, blocks drawer, palette/search panel.
- `scss/lmslabs.scss` — one very large stylesheet (17k+ lines). No separate build step; compiled
  live by Moodle. Organised by feature area with comment banners, but **not fully deduplicated** —
  the same selector (e.g. `.main-inner`, `.drawer-left-toggle`) can have more than one rule in
  different places; always `grep -n` for every occurrence of a selector before changing it, not
  just the first hit.
- `javascript/lmslabs.js` — one big IIFE (`start = function() {...}`), loaded directly (not an AMD
  module). Course-index tooltip sync, palette, admin menu, accent colour picker, format-sync
  backdrop-click-to-close, coursezone relocation for the AI course format player, etc.
- `classes/local/icons.php` — the theme's own small SVG icon set (`icons::svg('name')`), Font
  Awesome-style paths. Add new icons here rather than inlining SVG in templates.
- `version.php` — `$plugin->version` is `YYYYMMDDXX` (10 digits), never goes backwards.

## Rule that must never be broken

**Never modify `format_aicourse`'s own code.** It is read-only from this plugin's point of view
(`/home/claude/moodle-format_aicourse` when both are checked out). Jamie: the AI course format's
own look (course index, section bars, top banner) is "perfect" as published — the theme fits
itself to the format, not the other way round, and the format's own index colour/tint settings
must keep working. Every fix for a formatsync page is CSS/JS in this theme, typically with
`!important` to win the cascade against the format's own styles.

## Gotchas found the hard way (most recent first)

- **`$isthemetool` silently disables the formatsync scroll fix too, not just the drawer.** Theme tool
  pages (`addcourse.php`, `manage.php`, `people.php`...) force `$courseindex = ''` and therefore
  `$formatsync = false`, regardless of the actual course's format -- intentional, since these pages
  never show the course-index drawer. But Moodle core still adds the plain `format-<name>` body class
  from `$PAGE->course->format` on its own, independent of `$isthemetool`. So a theme tool page that
  edits/shows an AI course format course carries `format-aicourse` on `<body>` without `ll-formatsync`.
  format_aicourse's own CSS reacts to `format-aicourse` alone and sets `#page { overflow-y: visible }`
  (meant for its own player frame to be the scroller instead) -- with no `.ll-formatsync` override to
  win it back on a theme tool page, `#page` simply can't scroll at all, and anything below the fold
  (addcourse.php's "AI course format" settings section, when editing a course in that format) is
  unreachable with no scrollbar and no error (found 23 Dec 2026, Jamie: "i cant scroll down"; v1.9.19
  adds a targeted `body.ll-app.format-aicourse:not(.ll-formatsync) #page {...}` rule). **Lesson: a
  format-detection flag like `$formatsync` can be false for reasons unrelated to the course's actual
  format (here, which page type we're on) while a plain Moodle body class from the course's format
  still fires regardless -- check what the format's own CSS reacts to (the class), not just what our
  own flag says, before assuming a formatsync-gated fix covers every page that needs it.**
- **A selector scoped too narrowly, or not scoped at all, bites differently.** Three padding bugs
  in one day (22 Dec 2026), all from the same root cause in opposite directions:
  1. A change meant only for the full-screen activity player (SCORM-style) zeroed `.main-inner`
     padding with a *plain* `body.ll-app .main-inner` selector — no formatsync/player scoping at
     all — so it hit **every** page, including this theme's own admin pages (Courses and
     categories, People...), which ended up flush against the browser edge on every side.
  2. A follow-up commit "restored" padding but only on the *top*, reasoning that "format_aicourse's
     own hero and the course-index drawer already run edge to edge below this bar" — true for
     course/activity pages, false for every other page, so left/right/bottom stayed broken
     everywhere.
  3. Fixed (v1.9.13) by making real padding-on-every-side the *default* on the plain
     `body.ll-app .main-inner` rule, and pushing the edge-to-edge treatment down into a narrowly
     scoped override: `body.ll-app.ll-formatsync.path-course-view #page .main-inner,
     body.ll-app.ll-formatsync.path-mod #page .main-inner`. **Lesson: when a padding/spacing fix is
     "for this one special page/mode", scope the selector to that exact body-class combination from
     the start — never fix it on the general rule and hope to re-add the exception everywhere
     else.** Check every page type (admin pages, formatsync pages that are *not* course-view/mod —
     grader report, participants — and the actual course/activity pages) before calling any
     spacing change done.
- **One icon that is really two buttons reads as a stuck tooltip.** Boost's native course-index
  drawer uses two separate buttons — an "open" toggle in the top bar (hidden once the drawer is
  open) and a "close" button inside the drawer itself (hidden once it's closed) — each with its own
  static, correct tooltip. They can sit in different screen positions. To a user this reads as "one
  icon, and it's stuck saying Close course index", because they only ever see whichever button
  matches the drawer's *default* state. Fixed (v1.9.9) by building one real button
  (`.ll-ci-toggle`) in the top bar that does both jobs and whose `title`/`aria-label` are kept in
  sync via a `MutationObserver` on the drawer's own `show` class, reading the two label strings
  Moodle itself already rendered (`data-open-label`/`data-close-label`) so it stays translated.
  Before building a *new* single-button replacement for a Moodle-native toggle pair, check live in
  the browser (`javascript_tool`, read the real computed `title`/`aria-label`/rect of both buttons)
  rather than reasoning from the markup alone — the two buttons can both be technically "correct"
  and still produce this complaint.
- **A phpcs warning fails CI exactly like an error.** `moodle-plugin-ci phpcs` runs with
  `--max-warnings 0`; a plain local `phpcs --standard=moodle` run (no `--max-warnings 0`) can look
  clean while CI is red. Always check CI's actual job log, not just a local run, before trusting a
  release.
- **Multiple sessions can work this repo at once.** `git push --dry-run` first, and if `git fetch
  origin main` shows commits you don't have locally, read them (`git log <base>..origin/main
  --stat`, then `git show <sha> -- <files>`) before assuming your own fix is still needed — it may
  already be superseded by a better, already-shipped version. Don't force-push over it.

## How to test

- Live test site: `moodle.cbplugins.com` (admin access). Course id `10537` ("AI Visual Learning",
  uses the AI course format, so it exercises every formatsync/`.ll-ci-toggle` code path) — e.g.
  `course/view.php?id=10537` and a graded activity `mod/visuallearning/view.php?id=1599`.
- Install the **official downloaded release ZIP**, not a local build — see
  `moodle-plugin-live-everywhere` skill §6 for the exact steps (installaddon, confirm, purge
  caches, check `/admin/plugins.php` for the version string).
- Check an **admin/theme page** (e.g. Courses and categories, People), an **ordinary course page**
  outside the AI course format, and the **AI course format's course home + an activity page** —
  these are three genuinely different CSS code paths for spacing and the course-index toggle, and a
  fix that looks right on one can be wrong on another.
- `phpcs --standard=moodle --extensions=php .` and Moodle's own stylelint on `scss/lmslabs.scss`
  are necessary but not sufficient — they don't catch `--max-warnings 0` CI failures or visual
  regressions. Always confirm the real GitHub Actions run is green, and look at the page.

## Clients / release channel

Released and distributed entirely through the LMS Labs pipeline: GitHub (source of truth) → the
`lms-labs-plugin-release` pipeline → `lms-labs.com` storefront/docs/Replit → Quick Links
(`block_aiplugin_nav`) → Moodle Marketplace (separately). See `moodle-plugin-live-everywhere` for
the full checklist of places a release has to reach.

- Font: another plugin can publish `--site-font-family` (Inter) and apply it to body, headings and controls; `scss/mds/_bridge.scss` redefines that variable to the theme font with `!important` (1.9.15).
- Course index tooltips are fixed strings, not dynamic (1.9.16, Jamie 22 Dec 2026): the top bar
  `.ll-ci-toggle` button always says "Open/Close Course Index" (`theme_lmslabs/courseindextoggle`),
  and the drawer's own native close "X" always says "Close the Course Index"
  (`theme_lmslabs/courseindexclose`, wired through the `{{$closebuttontext}}` override block in
  `theme_boost/drawer`). The JS `MutationObserver` on the drawer's `show` class only keeps
  `aria-expanded` in sync now — it no longer swaps the title/aria-label text between an
  open/close pair (that was the 1.9.9–1.9.12 behaviour; Jamie asked for a fixed label instead).
- `.ll-topbar`'s bottom edge carries the same `box-shadow: 0 16px 40px rgba(15, 23, 42, .22)` as the
  open course-index drawer (`#theme_boost-drawers-courseindex.show`), so the two read as similarly
  "elevated" (1.9.16). Declared `!important` because something elsewhere in the cascade was already
  setting a much lighter `0 2px 4px rgba(0,0,0,.08)` on `.ll-topbar` that would otherwise win; its
  source was never tracked down (not in this repo's own scss under a plain grep for "2px 4px") —
  worth finding properly if a future shadow change on the top bar doesn't take effect.
- On an AI Course Format page, the course index drawer has TWO close buttons, not one (1.9.17,
  Jamie 22 Dec 2026): core's own (class `.drawertoggle`, label from our `{{$closebuttontext}}`
  override) and a second one format_aicourse builds itself (class `.aicourse-player-close`, in its
  `amd/src/player.js`, "merged" into the top row — core's own button is left behind, hidden, in the
  collapsed strip). format_aicourse's button takes its label from its own `player_closeindex`
  string, which our mustache override never reaches. We never edit format_aicourse's code or lang
  file, so `javascript/lmslabs.js` copies the label straight off core's close button (`.drawertoggle
  [aria-label]`) onto `.aicourse-player-close` with a `MutationObserver` on the drawer (the button is
  built once, the first time the index merges, so no re-sync is needed after that). If this label
  ever looks wrong again, check the live DOM for `.aicourse-player-close` specifically — it is a
  different element from the one `{{$closebuttontext}}` in `templates/saas.mustache` controls.
- Sidebar elevation shadow (1.9.18, Jamie 23 Dec 2026): `.ll-sidebar` carries `--ll-shadow-edge-r`,
  not `--ll-shadow-pop` or the top bar's own `box-shadow`. Those two other shadows spread in every
  direction, which is right for a popover/drawer or a thin strip, but wrong for a fixed, 100dvh-tall
  panel -- most of an omnidirectional shadow would fall above/below it, off-screen. `--ll-shadow-edge-r`
  is the same recipe (hairline ring, tight lift, soft spread) rotated onto the one edge that actually
  borders content (positive x offsets instead of y). The small-screen off-canvas drawer keeps
  `--ll-shadow-pop` in its own `@media (max-width: 991.98px)` override further down the file --
  that one really does pop in over the page from every side, so don't "fix" it to match.
- Stacked .form-check/.custom-control spacing (1.9.20, Jamie 23 Dec 2026): Bootstrap's own
  `.form-check`/`.custom-control` carry only ~2px of margin-bottom, which this theme had never
  patched -- so any felement that stacks more than one radio/checkbox option (Completion
  conditions, Restrict access rules, admin settings radio groups, etc.) read as cramped, options
  almost touching. Fixed with one unscoped rule just before the "Moodle forms, Premium SaaS style"
  block (~line 12451): `.form-check:not(.form-check-inline)` / `.custom-control:not(.form-check-
  inline)` get `margin-bottom: var(--mds-spacing-xs, 8px)`, zeroed on `:last-child`. Deliberately
  unscoped (not just inside `.mform`) so it also reaches admin settings pages. Inline variants
  (`.form-check-inline`) are excluded and keep whatever gap they already had. If a *new* cramped
  stacked-options screen turns up, check first whether it's really using `.form-check`/
  `.custom-control` markup at all (some custom JS-driven option lists, like the Restrict access
  "add condition" picker, build their own markup and won't be covered by this rule).

## Admin select double box (1.9.22)
Moodle core admin settings render `<div class="form-select defaultsnext"><select class="custom-select">`. Under Bootstrap 5, `.form-select` is field chrome, so the theme's field rule in `scss/mds/_bridge.scss` boxed the wrapper as well as the select. `.form-select:not(select)` now resets the wrapper. Any future field-chrome rule must target `select.form-select` (or keep that reset after it).
