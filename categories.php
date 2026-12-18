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
 * List and delete a map's categories.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_countrymap\admin_ui;
use local_countrymap\maps;

$mapid = required_param('mapid', PARAM_INT);
$delete = optional_param('delete', 0, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$map = $DB->get_record(maps::MAP, ['id' => $mapid], '*', MUST_EXIST);
$pageurl = new moodle_url('/local/countrymap/categories.php', ['mapid' => $map->id]);
admin_ui::setup($pageurl, $map);

if ($delete) {
    $cat = $DB->get_record(maps::CAT, ['id' => $delete, 'mapid' => $map->id], '*', MUST_EXIST);
    if ($confirm && confirm_sesskey()) {
        maps::delete_category($cat->id);
        redirect($pageurl, get_string('deleted'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $a = (object) [
        'name' => format_string($cat->name),
        'count' => $DB->count_records(maps::COUNTRY, ['categoryid' => $cat->id]),
    ];
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(get_string('confirmdeletecategory', 'local_countrymap', $a),
        new moodle_url($pageurl, ['delete' => $cat->id, 'confirm' => 1, 'sesskey' => sesskey()]), $pageurl);
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->header();
echo admin_ui::tabs($map, 'categories');
echo html_writer::tag('p', get_string('categories_intro', 'local_countrymap'));
echo $OUTPUT->single_button(new moodle_url('/local/countrymap/category.php', ['mapid' => $map->id]),
    get_string('addcategory', 'local_countrymap'), 'get', ['primary' => true]);

$cats = maps::get_categories($map->id);
if (!$cats) {
    echo $OUTPUT->notification(get_string('nocategories', 'local_countrymap'), 'info');
} else {
    $counts = $DB->get_records_sql_menu('SELECT categoryid, COUNT(1) FROM {' . maps::COUNTRY . '}
        WHERE mapid = ? GROUP BY categoryid', [$map->id]);
    $table = new html_table();
    $table->attributes['class'] = 'generaltable mt-3';
    $table->head = [
        get_string('categoryname', 'local_countrymap'),
        get_string('colour', 'local_countrymap'),
        get_string('sortorder', 'local_countrymap'),
        get_string('countries', 'local_countrymap'),
        get_string('actions'),
    ];
    foreach ($cats as $cat) {
        $table->data[] = [
            format_string($cat->name),
            admin_ui::swatch($cat->colour) . ' ' . s($cat->colour),
            (int) $cat->sortorder,
            (int) ($counts[$cat->id] ?? 0),
            $OUTPUT->action_icon(new moodle_url('/local/countrymap/category.php', ['mapid' => $map->id, 'id' => $cat->id]),
                new pix_icon('t/edit', get_string('edit'))) .
            $OUTPUT->action_icon(new moodle_url($pageurl, ['delete' => $cat->id]),
                new pix_icon('t/delete', get_string('delete'))),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
