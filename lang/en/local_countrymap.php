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
 * English strings.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Country map';
$string['action'] = 'When clicked';
$string['action_help'] = 'Show popup opens a card with the name, popup text, logo and a "Visit" button. Go to link navigates straight to the link. Nothing colours the country but it can\'t be clicked.';
$string['action_navigate'] = 'Go to link';
$string['action_none'] = 'Nothing';
$string['action_popup'] = 'Show popup';
$string['addcategory'] = 'Add category';
$string['addcountry'] = 'Add country';
$string['addmap'] = 'Add map';
$string['allowzoom'] = 'Allow zooming and panning';
$string['categories'] = 'Categories';
$string['categories_intro'] = 'Categories set the colour of each country and make up the legend. Only categories used by at least one country appear in the legend.';
$string['category'] = 'Category';
$string['categoryname'] = 'Category name';
$string['categoryname_help'] = 'Shown in the map legend, e.g. "Active chapter".';
$string['center'] = 'Map centre';
$string['center_help'] = 'Latitude,longitude to centre the map on, e.g. 5,105 for Southeast Asia. The map zooms out just enough to keep every country visible. Leave empty to simply fit the countries.';
$string['countrymap:manage'] = 'Manage country maps';
$string['colour'] = 'Colour';
$string['colour_help'] = 'Hex colour such as #1f6fb2.';
$string['colour_none'] = 'Colour of countries not on the map';
$string['colour_sea'] = 'Background (sea) colour';
$string['confirmdeletecategory'] = 'Delete the category "{$a->name}"? {$a->count} countries use it and will become uncategorised (grey).';
$string['confirmdeletecountry'] = 'Remove {$a} from this map?';
$string['confirmdeletemap'] = 'Delete the map "{$a}" with all its countries and categories? Pages using its shortcode will show nothing.';
$string['countries'] = 'Countries';
$string['country'] = 'Country';
$string['countryinuse'] = 'This country is already on this map.';
$string['defaultaction'] = 'Default click behaviour';
$string['defaultaction_desc'] = 'Preselected when adding a country, and used by the command line import.';
$string['defaultcategory'] = 'Member';
$string['description'] = 'Popup text';
$string['displayname'] = 'Display name';
$string['displayname_help'] = 'Leave empty to use the standard country name.';
$string['editcategory'] = 'Edit category';
$string['editcountry'] = 'Edit country';
$string['height'] = 'Height (px)';
$string['invalidcenter'] = 'Enter latitude,longitude, e.g. 5,105, or leave empty.';
$string['invalidcolour'] = 'Enter a hex colour such as #1f6fb2.';
$string['invalidheight'] = 'Enter a height between 200 and 1200.';
$string['invalidurl'] = 'Enter a full URL (https://…) or a site path starting with /';
$string['link'] = 'Link';
$string['link_help'] = 'A full URL such as https://apoa.org.nz, or a path on this site such as /course/view.php?id=42.';
$string['linkrequired'] = 'A link is needed when the click action is Go to link.';
$string['logo'] = 'Logo';
$string['managemaps'] = 'Manage maps';
$string['mapcreated'] = 'Map created. Set up its categories, then add countries.';
$string['mapname'] = 'Map name';
$string['mapname_help'] = 'For your reference, and read out by screen readers as the map\'s label.';
$string['mapnotfound'] = 'Country map {$a} not found.';
$string['mapsettings'] = 'Map settings';
$string['nocategories'] = 'No categories yet. Countries without a category are shown grey.';
$string['nocategory'] = 'No category (grey)';
$string['nocountries'] = 'No countries on this map yet.';
$string['nomaps'] = 'No maps yet.';
$string['popupcontent'] = 'Popup content';
$string['privacy:metadata'] = 'The Country map plugin does not store any personal data.';
$string['settings'] = 'Global settings';
$string['shortcode'] = 'Shortcode';
$string['shortcode:chaptermap'] = 'Old name for [countrymap]; still works.';
$string['shortcode:countrymap'] = 'Interactive country map. [countrymap id="N"]; optional overrides: height, zoom="0|1", center="lat,lng", list="0|1", legend="0|1", highlight="JP", click="popup|navigate|none".';
$string['showlegend'] = 'Show legend';
$string['showlist'] = 'Show country list under the map';
$string['showlist_help'] = 'A plain list of links under the map. Recommended for accessibility and for anyone who finds the map hard to use.';
$string['sortorder'] = 'Legend order';
$string['sortorder_help'] = 'Lower numbers come first in the legend.';
$string['usage'] = 'Place a map with its shortcode, e.g. <code>[countrymap id="1"]</code> (the older <code>[chaptermap]</code> still works). Each map\'s settings can be overridden in the shortcode: <code>height="500"</code>, <code>zoom="0"</code>, <code>center="5,105"</code>, <code>list="0"</code>, <code>legend="0"</code>, <code>highlight="JP"</code>, <code>click="navigate"</code>.';
$string['visitchapter'] = 'Visit';
