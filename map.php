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
 * Add a map or edit its settings.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\form\map_form;
use local_countrymap\maps;

$id = optional_param('id', 0, PARAM_INT);
$map = $id ? $DB->get_record(maps::MAP, ['id' => $id], '*', MUST_EXIST) : null;

admin_ui::setup(new moodle_url('/local/countrymap/map.php', ['id' => $id]), $map,
    $map ? null : get_string('addmap', 'local_countrymap'));

$returnurl = new moodle_url('/local/countrymap/manage.php');
$form = new map_form(new moodle_url('/local/countrymap/map.php'));

if ($form->is_cancelled()) {
    redirect($map ? new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]) : $returnurl);
}

if ($data = $form->get_data()) {
    $row = (object) [
        'name' => trim($data->name),
        'height' => (int) $data->height,
        'center' => trim($data->center),
        'zoom' => (int) !empty($data->zoom),
        'showlist' => (int) !empty($data->showlist),
        'showlegend' => (int) !empty($data->showlegend),
        'timemodified' => time(),
    ];
    if ($map) {
        $row->id = $map->id;
        $DB->update_record(maps::MAP, $row);
        redirect(new moodle_url('/local/countrymap/map.php', ['id' => $map->id]), get_string('changessaved'),
            null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $row->timecreated = $row->timemodified;
    $newid = $DB->insert_record(maps::MAP, $row);
    // New maps start with one category so countries can be coloured straight away.
    $DB->insert_record(maps::CAT, (object) [
        'mapid' => $newid, 'name' => get_string('defaultcategory', 'local_countrymap'),
        'colour' => '#1f6fb2', 'sortorder' => 0, 'timemodified' => time(),
    ]);
    redirect(new moodle_url('/local/countrymap/categories.php', ['mapid' => $newid]), get_string('mapcreated', 'local_countrymap'),
        null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($map) {
    $form->set_data($map);
}

echo $OUTPUT->header();
if ($map) {
    echo admin_ui::tabs($map, 'settings');
    echo html_writer::tag('p', get_string('shortcode', 'local_countrymap') . ': ' . admin_ui::shortcode($map));
} else {
    echo $OUTPUT->heading(get_string('addmap', 'local_countrymap'));
}
$form->display();
echo $OUTPUT->footer();
