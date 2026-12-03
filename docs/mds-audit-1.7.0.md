# Premium SaaS 1.7.0: Moodle Design System audit

Audited 3 December 2026 against Moodle Design System 5.6.0 (`@moodlehq/design-system`, the latest release), on Moodle 5.1.9 with seeded RTO data (Kestrel Ridge Training).

## How it was measured

Every control was measured in a real browser, not judged by eye. A Playwright probe opened **29 screens** as an admin, a learner and a logged-out visitor, and read the rendered box and computed style of **693 controls**: buttons, links styled as buttons, pills, icon buttons, segments, inputs, selects, textareas, badges and nav pills. For each control it recorded height, vertical centre, font size, line height, padding, corner radius and icon glyph size. It then grouped controls that share a row and flagged any row whose centres or heights differ by more than 1px.

A static pass over the SCSS counted raw values (pixel font sizes, radii, spacing and hex colours) against MDS tokens.

The probe script (`audit.py`) can be run again on any release, so the numbers stay comparable.

## Results

| Measure | v1.6.0 | v1.7.0 |
|---|---|---|
| Different heights across buttons, fields, pills, icon buttons and segments | 29 | 4 (32, 42, 48, plus MDS pagination 34) |
| Controls at an on-scale height | 58.6% | 97.5% (the rest are textareas, stat tiles and cards) |
| Clickable controls under 32px | 164 | 0 |
| Button and pill icons drawn under 10px (read as dots) | 41 | 0 |
| Rows of controls out of line (centre or height) | 35 | 1 (buttons inside a field, by design) |
| Controls whose line height is shorter than their text | 6 | 0 |
| Raw pixel font sizes in the theme SCSS | 560 | 13 (10px micro counters, kept on purpose) |
| Raw corner radii in the theme SCSS | 405 | 0 |
| MDS token references in the theme SCSS | 150 | 934 |

## What was wrong, and the fix

1. **No shared control height.** MDS ships no control-height token, so each component took its height from its own padding. On a single screen, buttons were 40px, fields 42px, pills 32px, icon buttons 30px or 34px, the shortcut button 28px and the sort control 19.5px. *Fix:* three tokens, `--ll-control-h-sm` (32px), `--ll-control-h` (42px, the MDS input height) and `--ll-control-h-lg` (48px), declared once in `scss/mds/_controls.scss`. Every button, field, select, pill, icon button and segment now uses one of them.
2. **Buttons beside fields didn't line up.** A 40px button next to a 42px field sat 1px off at both edges, and a 32px pill next to a 40px button sat 4px high. *Fix:* default buttons are 42px. In page bars, toolbars and filter bars, a pill or icon button beside a default button or a field takes the field height, following MDS Premium rule 5.
3. **Icons in buttons looked like dots.** The theme draws Font Awesome glyphs inside a padded square (glyph = box ÷ 1.28) but sized the box at the MDS glyph size. Pills drew a 6px glyph and buttons a 9px one. *Fix:* the box is scaled so the glyph lands exactly on the MDS 12px icon token. Small buttons keep the 12px glyph rather than MDS's 8px (documented deviation: 8px reads as a dot beside 14px text).
4. **Targets too small.** Icon buttons in table rows (98 on People alone) were 30px, the shortcut add button 28px, filter Clear 27.5px and segment buttons 30–31.5px. *Fix:* all are now 32px or more.
5. **Badge text overflowed its line.** MDS Badge uses a 12px line height under 14px text, which is fault 1 in the MDS Premium skill. *Fix:* badges use the body-small line height (17.4px).
6. **Type off the scale.** The theme SCSS used 46 different font sizes (11, 11.5, 12, 12.5, 13, 13.5, 14, 14.5, 15, 17, 22px, assorted rem values and more). *Fix:* sizes map to MDS tokens (body 16, small 14, headings 20/24/28/32/40) plus one LMS Labs caption size, `--ll-font-size-caption` (12px). MDS has nothing below 14px, and table meta, eyebrows and counts need one. Sixteen 9–10.5px micro labels (unread counts, dots) are left as they are on purpose.
7. **Corners off the scale.** There were 20 different radii (2, 3, 5, 7, 9, 10, 11, 13, 14, 15, 17, 18, 20, 28px and more). *Fix:* all map to the MDS radius tokens xs 4, sm 6, md 8, lg 12, xl 16, xxl 32 and pill.
8. **Solid colour block.** The "Visible" status on course cards was a solid green pill, against the house rule (outline plus soft shading, no solid fills). *Fix:* it is now an outlined MDS success badge on a white backing.

## Component inventory

| Theme component | MDS component | Status in 1.7.0 |
|---|---|---|
| `.btn`, `.mds-btn` | Button | MDS markup and anatomy, 32/42/48px |
| `.ll-pill` | Button, small secondary | Bridged to MDS anatomy, 32px (42px in bars) |
| `.ll-iconbtn` | Button, icon-only | Bridged, 32px square (42px beside fields) |
| `.ll-switch-track` | Switch | Bridged to MDS 32×18. Markup not yet MDS (21 uses, JS-bound) |
| `.ll-cm-seg`, `.ll-seg`, `.ll-mc-views` | Nav pill group | LMS Labs segmented pattern, 32px segments |
| Filter bar search and sort | Search input / Select | Bridged, 42px |
| `.mds-badge`, `.badge` | Badge | MDS, line-height fixed |
| Alerts, menus, tooltips, pagination, breadcrumb | Alert, Dropdown, Tooltip, Pagination, Breadcrumb | Bridged (v1.6.0) |
| Landing page and editor (new) | Button, Badge, Link, Nav pill, Avatar, Activity icon, Progress bar, Alert, Input, Textarea, Switch, Choicebox, Checkbox | Native MDS markup throughout |

## Still to do (next pass)

- **Spacing:** 1,479 raw padding, gap and margin values remain in `scss/lmslabs.scss`. Unlike font sizes and radii, these change layout geometry, so they need a screen-by-screen pass rather than a scripted mapping.
- **Colours:** 272 raw hex values remain, mostly status tints and chart colours. Each needs an MDS feedback or primitive token chosen for it.
- **Markup:** 21 switches, 81 icon buttons and 58 pills still use theme markup restyled by the bridge. Moving them to native MDS markup means updating their JavaScript hooks, one screen at a time.
- **`!important`:** 322 declarations, mostly fighting Boost. Each one removed lowers the risk of a future regression.
- Dark mode is not offered yet; the MDS premium dark tokens are ready when it is.
