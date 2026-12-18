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

use html_writer;
use moodle_url;
use stdClass;
use tabobject;

/**
 * Shared bits of the admin pages.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class admin_ui {

    /**
     * Set up an admin page that belongs to one map.
     *
     * @param moodle_url $url
     * @param stdClass|null $map
     * @param string|null $extra Extra breadcrumb (e.g. "Edit category").
     */
    public static function setup(moodle_url $url, ?stdClass $map = null, ?string $extra = null): void {
        global $PAGE;
        admin_externalpage_setup('local_countrymap_manage', '', null, $url);
        if ($map) {
            $PAGE->navbar->add(format_string($map->name), new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]));
            $PAGE->set_heading(format_string($map->name));
        }
        if ($extra) {
            $PAGE->navbar->add($extra);
        }
    }

    /**
     * Tabs for a map: countries, categories, settings.
     *
     * @param stdClass $map
     * @param string $current countries|categories|settings
     * @return string
     */
    public static function tabs(stdClass $map, string $current): string {
        global $OUTPUT;
        $tabs = [
            new tabobject('countries', new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]),
                get_string('countries', 'local_countrymap')),
            new tabobject('categories', new moodle_url('/local/countrymap/categories.php', ['mapid' => $map->id]),
                get_string('categories', 'local_countrymap')),
            new tabobject('settings', new moodle_url('/local/countrymap/map.php', ['id' => $map->id]),
                get_string('mapsettings', 'local_countrymap')),
        ];
        return $OUTPUT->tabtree($tabs, $current);
    }

    /**
     * The shortcode for a map, ready to copy.
     *
     * @param stdClass $map
     * @return string
     */
    public static function shortcode(stdClass $map): string {
        return html_writer::tag('code', '[countrymap id="' . (int) $map->id . '"]', ['class' => 'user-select-all']);
    }

    /**
     * A colour swatch.
     *
     * @param string $colour
     * @return string
     */
    public static function swatch(string $colour): string {
        if (!maps::is_valid_colour($colour)) {
            return '';
        }
        return html_writer::span('', 'local-countrymap-swatch', ['style' => 'background:' . $colour]);
    }
}
