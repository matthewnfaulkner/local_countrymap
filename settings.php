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
 * Admin settings and the chapter management page.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$ADMIN->add('localplugins', new admin_category('local_countrymap_category',
    new lang_string('pluginname', 'local_countrymap')));

$ADMIN->add('local_countrymap_category', new admin_externalpage('local_countrymap_manage',
    new lang_string('managemaps', 'local_countrymap'),
    new moodle_url('/local/countrymap/manage.php'),
    'local/countrymap:manage'));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_countrymap_settings', new lang_string('settings', 'local_countrymap'));

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configcolourpicker('local_countrymap/colour_none',
            new lang_string('colour_none', 'local_countrymap'), '', '#dde2e8'));
        $settings->add(new admin_setting_configcolourpicker('local_countrymap/colour_sea',
            new lang_string('colour_sea', 'local_countrymap'), '', '#f5f8fb'));

        $settings->add(new admin_setting_configselect('local_countrymap/defaultaction',
            new lang_string('defaultaction', 'local_countrymap'),
            new lang_string('defaultaction_desc', 'local_countrymap'), 'popup', [
                'popup' => new lang_string('action_popup', 'local_countrymap'),
                'navigate' => new lang_string('action_navigate', 'local_countrymap'),
                'none' => new lang_string('action_none', 'local_countrymap'),
            ]));
    }

    $ADMIN->add('local_countrymap_category', $settings);
}
