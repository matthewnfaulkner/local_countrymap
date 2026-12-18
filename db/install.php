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
 * Install: copy data from the earlier local_chaptermap plugin, if present.
 *
 * Maps, categories and countries keep their ids, so existing [chaptermap id="N"] / [countrymap id="N"]
 * shortcodes keep pointing at the same maps. local_chaptermap can be uninstalled afterwards.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Post-install.
 *
 * @return bool
 */
function xmldb_local_countrymap_install() {
    global $DB;
    $dbman = $DB->get_manager();

    if (!$dbman->table_exists('local_chaptermap_map')) {
        return true;
    }

    $tables = [
        'local_chaptermap_map' => 'local_countrymap_map',
        'local_chaptermap_cat' => 'local_countrymap_cat',
        'local_chaptermap_country' => 'local_countrymap_country',
    ];
    foreach ($tables as $from => $to) {
        if (!$dbman->table_exists($from)) {
            continue;
        }
        $rs = $DB->get_recordset($from, null, 'id ASC');
        foreach ($rs as $record) {
            $DB->import_record($to, $record);
        }
        $rs->close();
        $dbman->reset_sequence($to);
    }

    foreach (['colour_none', 'colour_sea', 'defaultaction'] as $name) {
        $value = get_config('local_chaptermap', $name);
        if ($value !== false) {
            set_config($name, $value, 'local_countrymap');
        }
    }

    // Logos: same item ids, new component.
    $fs = get_file_storage();
    $context = context_system::instance();
    foreach ($fs->get_area_files($context->id, 'local_chaptermap', 'logo', false, 'itemid, filepath, filename', false) as $file) {
        if (!$fs->file_exists($context->id, 'local_countrymap', 'logo', $file->get_itemid(), $file->get_filepath(),
                $file->get_filename())) {
            $fs->create_file_from_storedfile(['component' => 'local_countrymap'], $file);
        }
    }

    return true;
}
