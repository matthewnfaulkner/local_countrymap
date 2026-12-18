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
use moodle_url;
use stdClass;

/**
 * Data access for maps, categories and countries.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class maps {

    /** @var string Maps table. */
    const MAP = 'local_countrymap_map';

    /** @var string Categories table. */
    const CAT = 'local_countrymap_cat';

    /** @var string Countries table. */
    const COUNTRY = 'local_countrymap_country';

    /** @var string[] Allowed click actions. */
    const ACTIONS = ['popup', 'navigate', 'none'];

    /** @var string Fill colour for countries without a category, when the setting is unusable. */
    const DEFAULT_NONE = '#dde2e8';

    /** @var string Sea colour when the setting is unusable. */
    const DEFAULT_SEA = '#f5f8fb';

    /**
     * Action options for a select element.
     *
     * @return array
     */
    public static function action_options(): array {
        $options = [];
        foreach (self::ACTIONS as $action) {
            $options[$action] = get_string('action_' . $action, 'local_countrymap');
        }
        return $options;
    }

    /**
     * A map by id.
     *
     * @param int $id
     * @return stdClass|null
     */
    public static function get_map(int $id): ?stdClass {
        global $DB;
        return $DB->get_record(self::MAP, ['id' => $id]) ?: null;
    }

    /**
     * The first map (used by [countrymap] without an id).
     *
     * @return stdClass|null
     */
    public static function get_default_map(): ?stdClass {
        global $DB;
        $maps = $DB->get_records(self::MAP, null, 'id ASC', '*', 0, 1);
        return $maps ? reset($maps) : null;
    }

    /**
     * Categories of a map, in legend order.
     *
     * @param int $mapid
     * @return stdClass[]
     */
    public static function get_categories(int $mapid): array {
        global $DB;
        return $DB->get_records(self::CAT, ['mapid' => $mapid], 'sortorder ASC, name ASC');
    }

    /**
     * Category options for a select element.
     *
     * @param int $mapid
     * @return array
     */
    public static function category_options(int $mapid): array {
        $options = [0 => get_string('nocategory', 'local_countrymap')];
        foreach (self::get_categories($mapid) as $cat) {
            $options[$cat->id] = format_string($cat->name);
        }
        return $options;
    }

    /**
     * Countries of a map.
     *
     * @param int $mapid
     * @return stdClass[]
     */
    public static function get_countries(int $mapid): array {
        global $DB;
        $records = $DB->get_records(self::COUNTRY, ['mapid' => $mapid]);
        uasort($records, function($a, $b) {
            return strcasecmp(self::country_name($a), self::country_name($b));
        });
        return $records;
    }

    /**
     * Display name of a country entry: its own name, or the standard country name.
     *
     * @param stdClass $record
     * @return string Raw (unformatted) name.
     */
    public static function country_name(stdClass $record): string {
        static $countries = null;
        if (trim((string) $record->name) !== '') {
            return $record->name;
        }
        if ($countries === null) {
            $countries = get_string_manager()->get_list_of_countries(true);
        }
        return $countries[$record->countrycode] ?? $record->countrycode;
    }

    /**
     * Whether a hex colour is usable.
     *
     * @param string $colour
     * @return bool
     */
    public static function is_valid_colour(string $colour): bool {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $colour);
    }

    /**
     * Whether a stored link is acceptable: https/http URL or a site path starting with a single slash.
     *
     * @param string $url
     * @return bool
     */
    public static function is_valid_url(string $url): bool {
        if ($url === '') {
            return true;
        }
        if (preg_match('~^/(?!/)~', $url)) {
            return true;
        }
        return (bool) preg_match('~^https?://[^\s]+$~i', $url) && clean_param($url, PARAM_URL) === $url;
    }

    /**
     * Turn a stored link into an absolute URL.
     *
     * @param string|null $url
     * @return string Empty string when there is no link.
     */
    public static function resolve_url(?string $url): string {
        $url = trim((string) $url);
        if ($url === '' || !self::is_valid_url($url)) {
            return '';
        }
        return (new moodle_url($url))->out(false);
    }

    /**
     * Parse "lat,lng" into [lat, lng]. Longitudes west of 0 are shifted by 360 to match the map data.
     *
     * @param string|null $value
     * @return float[]|null Null when empty or invalid.
     */
    public static function parse_center(?string $value): ?array {
        if (!preg_match('/^\s*(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)\s*$/', (string) $value, $m)) {
            return null;
        }
        $lat = (float) $m[1];
        $lng = (float) $m[2];
        if ($lat < -85 || $lat > 85 || $lng < -180 || $lng > 360) {
            return null;
        }
        return [$lat, $lng < 0 ? $lng + 360 : $lng];
    }

    /**
     * URL of a country entry's logo, if one was uploaded.
     *
     * @param int $countryid
     * @return string Empty string when there is no logo.
     */
    public static function logo_url(int $countryid): string {
        $fs = get_file_storage();
        $files = $fs->get_area_files(context_system::instance()->id, 'local_countrymap', 'logo',
            $countryid, 'filename', false);
        if (!$files) {
            return '';
        }
        $file = reset($files);
        return moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(), $file->get_filearea(),
            $file->get_itemid(), $file->get_filepath(), $file->get_filename())->out(false);
    }

    /**
     * Countries and legend of a map, prepared for the page.
     *
     * @param stdClass $map
     * @param string|null $action Override every country's click action.
     * @return array ['chapters' => array[], 'legend' => array[]]
     */
    public static function export(stdClass $map, ?string $action = null): array {
        $context = context_system::instance();
        $none = get_config('local_countrymap', 'colour_none');
        $none = self::is_valid_colour((string) $none) ? $none : self::DEFAULT_NONE;

        $categories = self::get_categories((int) $map->id);
        $chapters = [];
        $used = [];
        foreach (self::get_countries((int) $map->id) as $record) {
            $cat = $categories[$record->categoryid] ?? null;
            $url = self::resolve_url($record->url);
            $chapteraction = $action ?? $record->action;
            if ($chapteraction === 'navigate' && $url === '') {
                $chapteraction = 'popup';
            }
            $description = '';
            if (trim(strip_tags((string) $record->description)) !== '') {
                $description = format_text($record->description, $record->descriptionformat, ['context' => $context]);
            }
            if ($cat) {
                $used[$cat->id] = true;
            }
            $chapters[] = [
                'code' => strtoupper($record->countrycode),
                'name' => format_string(self::country_name($record), true, ['context' => $context]),
                'colour' => $cat && self::is_valid_colour($cat->colour) ? $cat->colour : $none,
                'action' => in_array($chapteraction, self::ACTIONS) ? $chapteraction : 'popup',
                'url' => $url,
                'description' => $description,
                'logo' => self::logo_url((int) $record->id),
            ];
        }

        $legend = [];
        foreach ($categories as $cat) {
            if (!empty($used[$cat->id])) {
                $legend[] = [
                    'label' => format_string($cat->name, true, ['context' => $context]),
                    'colour' => self::is_valid_colour($cat->colour) ? $cat->colour : $none,
                ];
            }
        }
        return ['chapters' => $chapters, 'legend' => $legend];
    }

    /**
     * Delete a country entry and its logo.
     *
     * @param int $id
     */
    public static function delete_country(int $id): void {
        global $DB;
        get_file_storage()->delete_area_files(context_system::instance()->id, 'local_countrymap', 'logo', $id);
        $DB->delete_records(self::COUNTRY, ['id' => $id]);
    }

    /**
     * Delete a category; its countries become uncategorised.
     *
     * @param int $id
     */
    public static function delete_category(int $id): void {
        global $DB;
        $DB->set_field(self::COUNTRY, 'categoryid', 0, ['categoryid' => $id]);
        $DB->delete_records(self::CAT, ['id' => $id]);
    }

    /**
     * Delete a map with its categories and countries.
     *
     * @param int $id
     */
    public static function delete_map(int $id): void {
        global $DB;
        foreach ($DB->get_fieldset_select(self::COUNTRY, 'id', 'mapid = ?', [$id]) as $countryid) {
            self::delete_country((int) $countryid);
        }
        $DB->delete_records(self::CAT, ['mapid' => $id]);
        $DB->delete_records(self::MAP, ['id' => $id]);
    }
}
