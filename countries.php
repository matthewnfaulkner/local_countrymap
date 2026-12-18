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

/**
 * List and delete a map's countries, with a preview of the map.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\maps;
use local_countrymap\shortcodes;

$mapid = required_param('mapid', PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$map = $DB->get_record(maps::MAP, ['id' => $mapid], '*', MUST_EXIST);
$pageurl = new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]);
admin_ui::setup($pageurl, $map);

if ($delete) {
    $country = $DB->get_record(maps::COUNTRY, ['id' => $delete, 'mapid' => $map->id], '*', MUST_EXIST);
    if ($confirm && confirm_sesskey()) {
        maps::delete_country($country->id);
        redirect($pageurl, get_string('deleted'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeletecountry', 'local_countrymap', format_string(maps::country_name($country))),
        new moodle_url($pageurl, ['delete' => $country->id, 'confirm' => 1, 'sesskey' => sesskey()]), $pageurl);
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo admin_ui::tabs($map, 'countries');
echo html_writer::tag('p', get_string('shortcode', 'local_countrymap') . ': ' . admin_ui::shortcode($map));
echo $OUTPUT->single_button(new moodle_url('/local/countrymap/country.php', ['mapid' => $map->id]),
    get_string('addcountry', 'local_countrymap'), 'get', ['primary' => true]);

$records = maps::get_countries($map->id);
if (!$records) {
    echo $OUTPUT->notification(get_string('nocountries', 'local_countrymap'), 'info');
} else {
    $countrynames = get_string_manager()->get_list_of_countries(true);
    $cats = maps::get_categories($map->id);
    $actions = maps::action_options();

    $table = new html_table();
    $table->attributes['class'] = 'generaltable mt-3';
    $table->head = [
        get_string('logo', 'local_countrymap'),
        get_string('country', 'local_countrymap'),
        get_string('displayname', 'local_countrymap'),
        get_string('category', 'local_countrymap'),
        get_string('action', 'local_countrymap'),
        get_string('link', 'local_countrymap'),
        get_string('actions'),
    ];
    foreach ($records as $record) {
        $logo = maps::logo_url((int) $record->id);
        $url = maps::resolve_url($record->url);
        $cat = $cats[$record->categoryid] ?? null;
        $table->data[] = [
            $logo ? html_writer::img($logo, '', ['style' => 'max-height:32px;max-width:64px']) : '',
            s($record->countrycode) . ' ' . s($countrynames[$record->countrycode] ?? ''),
            trim($record->name) !== '' ? format_string($record->name) : html_writer::span('—', 'text-muted'),
            $cat ? admin_ui::swatch($cat->colour) . ' ' . format_string($cat->name)
                : html_writer::span(get_string('nocategory', 'local_countrymap'), 'text-muted'),
            s($actions[$record->action] ?? $record->action),
            $url ? html_writer::link($url, s(shorten_text($record->url, 50)), ['target' => '_blank']) : '',
            $OUTPUT->action_icon(new moodle_url('/local/countrymap/country.php', ['mapid' => $map->id, 'id' => $record->id]),
                new pix_icon('t/edit', get_string('edit'))) .
            $OUTPUT->action_icon(new moodle_url($pageurl, ['delete' => $record->id]),
                new pix_icon('t/delete', get_string('delete'))),
        ];
    }
    echo html_writer::table($table);

    echo $OUTPUT->heading(get_string('preview'), 3, 'mt-4');
    echo shortcodes::render_map($map);
}

echo $OUTPUT->footer();
