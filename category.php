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
 * Add or edit a map category.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\form\category_form;
use local_countrymap\maps;

$mapid = required_param('mapid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);

$map = $DB->get_record(maps::MAP, ['id' => $mapid], '*', MUST_EXIST);
$cat = $id ? $DB->get_record(maps::CAT, ['id' => $id, 'mapid' => $map->id], '*', MUST_EXIST) : null;
$heading = get_string($cat ? 'editcategory' : 'addcategory', 'local_countrymap');

admin_ui::setup(new moodle_url('/local/countrymap/category.php', ['mapid' => $map->id, 'id' => $id]), $map, $heading);

$returnurl = new moodle_url('/local/countrymap/categories.php', ['mapid' => $map->id]);
$form = new category_form(new moodle_url('/local/countrymap/category.php'));

if ($form->is_cancelled()) {
    redirect($returnurl);
}

if ($data = $form->get_data()) {
    $row = (object) [
        'mapid' => $map->id,
        'name' => trim($data->name),
        'colour' => strtolower(trim($data->colour)),
        'sortorder' => (int) $data->sortorder,
        'timemodified' => time(),
    ];
    if ($cat) {
        $row->id = $cat->id;
        $DB->update_record(maps::CAT, $row);
    } else {
        $DB->insert_record(maps::CAT, $row);
    }
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($cat) {
    $form->set_data($cat);
} else {
    $next = (int) $DB->get_field_sql('SELECT COALESCE(MAX(sortorder), -1) + 1 FROM {' . maps::CAT . '} WHERE mapid = ?',
        [$map->id]);
    $form->set_data(['mapid' => $map->id, 'sortorder' => $next]);
}

echo $OUTPUT->header();
echo admin_ui::tabs($map, 'categories');
echo $OUTPUT->heading($heading, 3);
$form->display();
echo $OUTPUT->footer();
