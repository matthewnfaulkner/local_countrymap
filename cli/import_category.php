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
 * Add countries to a map from the courses in a course category, matching course names to countries.
 *
 * php local/countrymap/cli/import_category.php --map=1 --coursecategory=205            (dry run)
 * php local/countrymap/cli/import_category.php --map=1 --coursecategory=205 --execute
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use local_countrymap\maps;

[$options, $unrecognised] = cli_get_params(
    ['map' => 0, 'coursecategory' => 0, 'category' => 0, 'action' => '', 'execute' => false, 'help' => false],
    ['m' => 'map', 'c' => 'coursecategory', 'e' => 'execute', 'h' => 'help']
);

if ($options['help'] || !$options['map'] || !$options['coursecategory']) {
    echo "Add countries to a chapter map from the courses in a course category.

Each course's full name is matched to a country (e.g. \"Japan\", \"Republic of Korea\", \"UAE\").
Countries already on the map are left alone. Nothing is written without --execute.

Options:
  -m, --map=ID             Chapter map id (required)
  -c, --coursecategory=ID  Course category id (required)
      --category=ID        Map category for the new countries (default: the map's first category)
      --action=ACTION      popup, navigate or none (default: plugin setting)
  -e, --execute            Write the entries (otherwise dry run)
  -h, --help               This help
";
    exit(0);
}

$map = maps::get_map((int) $options['map']);
if (!$map) {
    cli_error('Map not found');
}
$cats = maps::get_categories($map->id);
if ($options['category'] && !isset($cats[$options['category']])) {
    cli_error('That category does not belong to this map');
}
$categoryid = $options['category'] ? (int) $options['category'] : ($cats ? (int) reset($cats)->id : 0);
$action = $options['action'] ?: (get_config('local_countrymap', 'defaultaction') ?: 'popup');
if (!in_array($action, maps::ACTIONS)) {
    cli_error('Invalid --action');
}

// Common names that differ from Moodle's country list.
$aliases = [
    'korea' => 'KR', 'south korea' => 'KR', 'republic of korea' => 'KR',
    'uae' => 'AE', 'united arab emirates' => 'AE',
    'turkey' => 'TR', 'turkiye' => 'TR', 'türkiye' => 'TR',
    'vietnam' => 'VN', 'viet nam' => 'VN',
    'brunei' => 'BN', 'taiwan' => 'TW', 'hong kong' => 'HK', 'macau' => 'MO', 'macao' => 'MO',
    'laos' => 'LA', 'iran' => 'IR', 'russia' => 'RU', 'china' => 'CN',
];
$bycountryname = [];
foreach (get_string_manager()->get_list_of_countries(true, 'en') as $code => $name) {
    $bycountryname[core_text::strtolower($name)] = $code;
}

$coursecat = core_course_category::get($options['coursecategory'], MUST_EXIST, true);
$courses = $DB->get_records('course', ['category' => $coursecat->id], 'fullname', 'id, fullname');

$created = 0;
foreach ($courses as $course) {
    $name = trim($course->fullname);
    $key = core_text::strtolower($name);
    $code = $aliases[$key] ?? $bycountryname[$key] ?? null;
    if (!$code) {
        cli_writeln("  skip      {$name} (no country match)");
        continue;
    }
    if ($DB->record_exists(maps::COUNTRY, ['mapid' => $map->id, 'countrycode' => $code])) {
        cli_writeln("  exists    {$name} [{$code}]");
        continue;
    }
    cli_writeln('  ' . ($options['execute'] ? 'create' : 'would add') . "  {$name} [{$code}] -> /course/view.php?id={$course->id}");
    if ($options['execute']) {
        $DB->insert_record(maps::COUNTRY, (object) [
            'mapid' => $map->id,
            'categoryid' => $categoryid,
            'countrycode' => $code,
            'name' => $name,
            'url' => '/course/view.php?id=' . $course->id,
            'action' => $action,
            'description' => '',
            'descriptionformat' => FORMAT_HTML,
            'timemodified' => time(),
        ]);
        $created++;
    }
}

cli_writeln($options['execute'] ? "Created {$created} entries." : 'Dry run. Add --execute to write.');
