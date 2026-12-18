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
 * Add or edit a country on a map.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\form\country_form;
use local_countrymap\maps;

$mapid = required_param('mapid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);

$map = $DB->get_record(maps::MAP, ['id' => $mapid], '*', MUST_EXIST);
$record = $id ? $DB->get_record(maps::COUNTRY, ['id' => $id, 'mapid' => $map->id], '*', MUST_EXIST) : null;
$heading = get_string($record ? 'editcountry' : 'addcountry', 'local_countrymap');

admin_ui::setup(new moodle_url('/local/countrymap/country.php', ['mapid' => $map->id, 'id' => $id]), $map, $heading);

$context = context_system::instance();
$returnurl = new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]);
$form = new country_form(new moodle_url('/local/countrymap/country.php'), ['mapid' => $map->id]);

if ($form->is_cancelled()) {
    redirect($returnurl);
}

if ($data = $form->get_data()) {
    $cats = maps::get_categories($map->id);
    $row = (object) [
        'mapid' => $map->id,
        'countrycode' => strtoupper(trim($data->countrycode)),
        'categoryid' => isset($cats[$data->categoryid]) ? (int) $data->categoryid : 0,
        'name' => trim($data->name),
        'url' => trim($data->url),
        'action' => in_array($data->action, maps::ACTIONS) ? $data->action : 'popup',
        'description' => $data->description['text'] ?? '',
        'descriptionformat' => $data->description['format'] ?? FORMAT_HTML,
        'timemodified' => time(),
    ];
    if ($record) {
        $row->id = $record->id;
        $DB->update_record(maps::COUNTRY, $row);
    } else {
        $row->id = $DB->insert_record(maps::COUNTRY, $row);
    }
    file_save_draft_area_files($data->logo, $context->id, 'local_countrymap', 'logo', $row->id,
        country_form::logo_options());
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$draftid = file_get_submitted_draft_itemid('logo');
file_prepare_draft_area($draftid, $context->id, 'local_countrymap', 'logo', $record->id ?? null,
    country_form::logo_options());

if ($record) {
    $form->set_data([
        'id' => $record->id,
        'mapid' => $map->id,
        'countrycode' => $record->countrycode,
        'categoryid' => $record->categoryid,
        'name' => $record->name,
        'url' => $record->url,
        'action' => $record->action,
        'description' => ['text' => $record->description, 'format' => $record->descriptionformat],
        'logo' => $draftid,
    ]);
} else {
    // Default to the map's first category.
    $cats = maps::get_categories($map->id);
    $form->set_data(['mapid' => $map->id, 'categoryid' => $cats ? reset($cats)->id : 0, 'logo' => $draftid]);
}

echo $OUTPUT->header();
echo admin_ui::tabs($map, 'countries');
echo $OUTPUT->heading($heading, 3);
$form->display();
echo $OUTPUT->footer();
