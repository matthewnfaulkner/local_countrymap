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
 * List, add and delete maps.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\maps;

$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$pageurl = new moodle_url('/local/countrymap/manage.php');
admin_ui::setup($pageurl);

if ($delete) {
    $map = $DB->get_record(maps::MAP, ['id' => $delete], '*', MUST_EXIST);
    if ($confirm && confirm_sesskey()) {
        maps::delete_map($map->id);
        redirect($pageurl, get_string('deleted'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string('confirmdeletemap', 'local_countrymap', format_string($map->name)),
        new moodle_url($pageurl, ['delete' => $map->id, 'confirm' => 1, 'sesskey' => sesskey()]),
        $pageurl
    );
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('managemaps', 'local_countrymap'));
echo html_writer::div(get_string('usage', 'local_countrymap'), 'alert alert-info');
echo $OUTPUT->single_button(new moodle_url('/local/countrymap/map.php'), get_string('addmap', 'local_countrymap'),
    'get', ['primary' => true]);

$maps = $DB->get_records(maps::MAP, null, 'name ASC');
if (!$maps) {
    echo $OUTPUT->notification(get_string('nomaps', 'local_countrymap'), 'info');
} else {
    $countries = $DB->get_records_sql_menu('SELECT mapid, COUNT(1) FROM {' . maps::COUNTRY . '} GROUP BY mapid');
    $cats = $DB->get_records_sql_menu('SELECT mapid, COUNT(1) FROM {' . maps::CAT . '} GROUP BY mapid');

    $table = new html_table();
    $table->attributes['class'] = 'generaltable mt-3';
    $table->head = [
        get_string('mapname', 'local_countrymap'),
        get_string('shortcode', 'local_countrymap'),
        get_string('countries', 'local_countrymap'),
        get_string('categories', 'local_countrymap'),
        get_string('actions'),
    ];
    foreach ($maps as $map) {
        $countriesurl = new moodle_url('/local/countrymap/countries.php', ['mapid' => $map->id]);
        $catsurl = new moodle_url('/local/countrymap/categories.php', ['mapid' => $map->id]);
        $table->data[] = [
            html_writer::link($countriesurl, format_string($map->name)),
            admin_ui::shortcode($map),
            html_writer::link($countriesurl, (int) ($countries[$map->id] ?? 0)),
            html_writer::link($catsurl, (int) ($cats[$map->id] ?? 0)),
            $OUTPUT->action_icon(new moodle_url('/local/countrymap/map.php', ['id' => $map->id]),
                new pix_icon('t/edit', get_string('mapsettings', 'local_countrymap'))) .
            $OUTPUT->action_icon(new moodle_url($pageurl, ['delete' => $map->id]),
                new pix_icon('t/delete', get_string('delete'))),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
