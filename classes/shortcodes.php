<?php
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

namespace local_countrymap;

use context_system;
use html_writer;
use moodle_url;
use stdClass;

/**
 * Shortcode callbacks and map rendering.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class shortcodes {

    /** @var bool Guards against a popup text that itself contains a map shortcode. */
    protected static $rendering = false;

    /**
     * Render [countrymap id="N"] (also registered as [chaptermap]).
     *
     * Optional overrides: height, zoom, center, list, legend, highlight, click.
     * Without an id the first map is shown.
     *
     * @param string $shortcode
     * @param array $args
     * @param string|null $content
     * @param object $env
     * @param \Closure $next
     * @return string
     */
    public static function countrymap($shortcode, $args, $content, $env, $next) {
        if (self::$rendering) {
            return '';
        }
        $args = array_change_key_case((array) $args, CASE_LOWER);
        $id = (int) ($args['id'] ?? 0);
        $map = $id ? maps::get_map($id) : maps::get_default_map();
        if (!$map) {
            // Tell editors why nothing shows; everyone else sees nothing.
            if (has_capability('local/countrymap:manage', context_system::instance())) {
                return html_writer::div(get_string('mapnotfound', 'local_countrymap', $id ?: '-'), 'alert alert-warning');
            }
            return '';
        }
        self::$rendering = true;
        try {
            return self::render_map($map, $args);
        } finally {
            self::$rendering = false;
        }
    }

    /**
     * Build the map markup and queue its JavaScript.
     *
     * @param stdClass $map
     * @param array $args Shortcode overrides.
     * @return string
     */
    public static function render_map(stdClass $map, array $args = []): string {
        global $PAGE, $OUTPUT;

        $height = isset($args['height']) ? (int) $args['height'] : (int) $map->height;
        $height = max(200, min(1200, $height ?: 480));
        $zoom = isset($args['zoom']) ? self::parse_bool($args['zoom']) : (bool) $map->zoom;
        $showlist = isset($args['list']) ? self::parse_bool($args['list']) : (bool) $map->showlist;
        $showlegend = isset($args['legend']) ? self::parse_bool($args['legend']) : (bool) $map->showlegend;
        $center = maps::parse_center(isset($args['center']) ? (string) $args['center'] : $map->center);
        $highlight = self::parse_codes($args['highlight'] ?? '');
        $click = isset($args['click']) && in_array($args['click'], maps::ACTIONS) ? $args['click'] : null;

        $data = maps::export($map, $click);

        $sea = (string) get_config('local_countrymap', 'colour_sea');
        $none = (string) get_config('local_countrymap', 'colour_none');
        $geofile = __DIR__ . '/../data/asiapac.json';
        // Cache-bust with the file's modification time, so edited map data is never served stale.
        $geourl = new moodle_url('/local/countrymap/data/asiapac.json', ['v' => (int) @filemtime($geofile)]);

        $mapconfig = [
            'geojson' => $geourl->out(false),
            'sea' => maps::is_valid_colour($sea) ? $sea : maps::DEFAULT_SEA,
            'none' => maps::is_valid_colour($none) ? $none : maps::DEFAULT_NONE,
            'chapters' => $data['chapters'],
            'legend' => $showlegend ? $data['legend'] : [],
            'highlight' => $highlight,
            'zoom' => $zoom,
            'center' => $center,
            'strings' => [
                'visit' => get_string('visitchapter', 'local_countrymap'),
            ],
        ];

        $id = html_writer::random_id('local-countrymap-');
        $PAGE->requires->js_call_amd('local_countrymap/map', 'init', [$id]);

        return $OUTPUT->render_from_template('local_countrymap/map', [
            'id' => $id,
            'height' => $height,
            'label' => format_string($map->name, true, ['context' => context_system::instance()]),
            'configjson' => json_encode($mapconfig,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES),
            'showlist' => $showlist && !empty($data['chapters']),
            'chapters' => array_map(function($c) {
                return ['name' => $c['name'], 'url' => $c['url']];
            }, $data['chapters']),
        ]);
    }

    /**
     * Read a yes/no attribute.
     *
     * @param mixed $value
     * @return bool
     */
    protected static function parse_bool($value): bool {
        return !in_array(strtolower(trim((string) $value)), ['0', 'no', 'false', 'off']);
    }

    /**
     * Parse "AU, nz ,FJ" into ['AU', 'NZ', 'FJ'].
     *
     * @param string $value
     * @return string[]
     */
    protected static function parse_codes($value): array {
        $codes = [];
        foreach (explode(',', (string) $value) as $code) {
            $code = strtoupper(trim($code));
            if (preg_match('/^[A-Z]{2}$/', $code)) {
                $codes[] = $code;
            }
        }
        return array_values(array_unique($codes));
    }
}
