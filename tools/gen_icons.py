"""Rebuild classes/local/icons.php from Font Awesome Free 6.7.2 SVGs (MDS icon set).

Keeps the theme's existing icon names so every call site keeps working.
Usage: python3 gen_icons.py <fa-package-dir> <theme-dir>
"""
import re
import sys
from pathlib import Path

FA = Path(sys.argv[1]) / 'svgs'
THEME = Path(sys.argv[2])

MAP = {
    'link': 'link', 'chevron-left': 'chevron-left', 'chevron-right': 'chevron-right', 'send': 'paper-plane',
    'download': 'download', 'trash': 'trash-can', 'copy': 'copy', 'user-minus': 'user-minus', 'trophy': 'trophy',
    'calendar-days': 'calendar-days', 'filter': 'filter', 'share': 'share-nodes', 'map-pin': 'location-dot',
    'repeat': 'repeat', 'type': 'font', 'building-2': 'building', 'refresh': 'arrows-rotate',
    'circle-alert': 'circle-exclamation', 'medal': 'medal', 'file-text': 'file-lines', 'at-sign': 'at',
    'paperclip': 'paperclip', 'star-off': 'star-half-stroke', 'list-filter': 'bars-staggered', 'notebook': 'book',
    'target': 'bullseye', 'percent': 'percent', 'wand': 'wand-magic-sparkles', 'save': 'floppy-disk',
    'history': 'clock-rotate-left', 'key': 'key', 'toggle': 'toggle-on', 'video': 'video', 'lightbulb': 'lightbulb',
    'phone': 'phone', 'house': 'house', 'layout-dashboard': 'table-cells-large', 'book-open': 'book-open',
    'calendar': 'calendar', 'chart-column': 'chart-column', 'award': 'award', 'message-square': 'message',
    'users': 'users', 'user-plus': 'user-plus', 'upload': 'upload', 'list-checks': 'list-check',
    'contact-round': 'address-card', 'shield-check': 'shield-halved', 'shield': 'shield', 'key-round': 'key',
    'folder-tree': 'folder-tree', 'square-plus': 'square-plus', 'file-up': 'file-arrow-up',
    'archive-restore': 'box-archive', 'sliders-horizontal': 'sliders', 'door-open': 'door-open',
    'puzzle': 'puzzle-piece', 'chart-pie': 'chart-pie', 'scroll-text': 'scroll', 'activity': 'wave-square',
    'panel-top': 'window-maximize', 'palette': 'palette', 'image': 'image', 'lock-keyhole': 'lock',
    'mail': 'envelope', 'languages': 'language', 'package-plus': 'box-open', 'clock': 'clock',
    'construction': 'person-digging', 'rotate-ccw': 'rotate-left', 'bell': 'bell', 'gauge': 'gauge',
    'square-terminal': 'terminal', 'search': 'magnifying-glass', 'chevron-down': 'chevron-down', 'gift': 'gift',
    'check-check': 'check-double', 'inbox': 'inbox', 'zap': 'bolt', 'play': 'play', 'route': 'route',
    'layout-grid': 'table-cells', 'list': 'list', 'ellipsis': 'ellipsis', 'folder-plus': 'folder-plus',
    'panel-left-close': 'angles-left', 'panel-left-open': 'angles-right', 'panel-left': 'table-columns',
    'menu': 'bars', 'x': 'xmark', 'check': 'check', 'eye': 'eye', 'undo-2': 'arrow-rotate-left',
    'pencil': 'pencil', 'settings': 'gear', 'external-link': 'arrow-up-right-from-square',
    'circle-play': 'circle-play', 'life-buoy': 'life-ring', 'globe': 'globe', 'sparkles': 'wand-magic-sparkles',
    'server': 'server', 'users-round': 'user-group', 'circle-check-big': 'circle-check',
    'chart-line': 'chart-line', 'file-question': 'file-circle-question', 'hard-drive-download': 'hard-drive',
    'import': 'file-import', 'library': 'book-bookmark', 'panel-right': 'table-columns', 'command': 'keyboard',
    'graduation-cap': 'graduation-cap', 'trending-up': 'arrow-trend-up', 'user-round': 'user',
    'log-out': 'right-from-bracket', 'arrow-up-right': 'arrow-up-right-from-square', 'layers': 'layer-group',
    'plus': 'plus', 'pipette': 'eye-dropper', 'folder-open': 'folder-open', 'grip-vertical': 'grip-vertical',
    'eye-off': 'eye-slash', 'chevron-up': 'chevron-up', 'arrow-left': 'arrow-left', 'circle-check': 'circle-check',
    'lock': 'lock', 'bookmark': 'bookmark', 'star': 'star', 'arrow-up-down': 'arrows-up-down',
    'user-check': 'user-check', 'user-x': 'user-xmark', 'clock-alert': 'hourglass-half', 'moon': 'moon',
    'briefcase': 'briefcase', 'folder': 'folder', 'calendar-clock': 'calendar-week', 'more-horizontal': 'ellipsis',
    'log-in': 'right-to-bracket', 'user-cog': 'user-gear',
    # New for v1.6.0 (EU AI Act transparency).
    'robot': 'robot', 'circle-info': 'circle-info', 'scale': 'scale-balanced',
    # New for v1.9.4 (Need help popover).
    'circle-question': 'circle-question',
}

src = (THEME / 'classes/local/icons.php').read_text()
existing = re.findall(r"^\s*'([a-z0-9-]+)' =>", src, re.M)
missing = [n for n in existing if n not in MAP]
if missing:
    sys.exit('Unmapped icons: ' + ', '.join(missing))


def load(fa: str):
    # Regular (outline) first, for the Moodle Design System's "regular for subtle UI" rule --
    # this icon set is used almost entirely as plain icon-only buttons in chrome/toolbars, not as
    # the one emphasised action on a page. Font Awesome Free ships no regular glyph for every
    # icon, so fall back to solid where that's the only style the free tier has.
    for style in ('regular', 'solid'):
        f = FA / style / (fa + '.svg')
        if f.exists():
            svg = f.read_text()
            w, h = re.search(r'viewBox="0 0 (\d+) (\d+)"', svg).groups()
            paths = re.findall(r'<path d="([^"]+)"', svg)
            return int(w), int(h), paths
    sys.exit('Font Awesome icon not found: ' + fa)


lines = []
for name, fa in MAP.items():
    w, h, paths = load(fa)
    d = ''.join('<path d="%s"/>' % p for p in paths)
    # Moodle code checker: no line over 180 characters (and it warns past 132), so long paths are
    # split into concatenated pieces. The first piece shares its line with "        'name' => [w, h, ",
    # which a longer icon name can make 30+ characters long on its own -- so the chunk size has to
    # leave headroom for that, not just fit under the limit on its own.
    pieces = [d[i:i + 80] for i in range(0, len(d), 80)]
    body = (' .\n' + ' ' * 12).join("'%s'" % x for x in pieces)
    lines.append("        '%s' => [%d, %d, %s]," % (name, w, h, body))

php = '''<?php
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

namespace theme_lmslabs\\local;

/**
 * Icons from Font Awesome Free 6.7.2 (the Moodle Design System icon set), as inline SVG.
 *
 * Regular (outline) style by default, per the Moodle Design System's own rule that subtle UI --
 * which is what every one of these icon-only buttons is -- takes the regular style rather than
 * solid. A handful of names have no regular glyph in the Free tier and fall back to solid (see
 * tools/gen_icons.py). Each glyph is drawn inside a padded square so it sits at the same optical
 * size as the text beside it. Generated by tools/gen_icons.py; the names are the theme's own so
 * every call site stays the same.
 * Icons: CC BY 4.0, Fonticons, Inc. https://fontawesome.com/license/free
 *
 * @package    theme_lmslabs
 * @copyright  2026 LMS Hosting Services
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class icons {
    /** @var array icon name => [width, height, inner SVG markup]. */
    const PATHS = [
%s
    ];

    /**
     * Render an icon.
     *
     * @param string $name
     * @param string $class
     * @return string
     */
    public static function svg(string $name, string $class = 'll-ico'): string {
        [$w, $h, $inner] = self::PATHS[$name] ?? self::PATHS['layers'];
        // Square viewBox with 14%% padding around the glyph, centred.
        $size = (int)round(max($w, $h) * 1.28);
        $x = (int)round(($w - $size) / 2);
        $y = (int)round(($h - $size) / 2);
        return '<svg class="' . $class . ' ll-fa" xmlns="http://www.w3.org/2000/svg" viewBox="' . "$x $y $size $size" .
            '" fill="currentColor" aria-hidden="true" focusable="false">' . $inner . '</svg>';
    }
}
''' % '\n'.join(lines)
(THEME / 'classes/local/icons.php').write_text(php)
print('icons written:', len(MAP))
