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

namespace local_countrymap\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_countrymap\maps;

/**
 * Add or edit a country on a map.
 *
 * Custom data: mapid.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class country_form extends \moodleform {

    /**
     * Logo file manager options.
     *
     * @return array
     */
    public static function logo_options(): array {
        return [
            'subdirs' => 0,
            'maxfiles' => 1,
            'maxbytes' => 2 * 1024 * 1024,
            'accepted_types' => ['web_image'],
        ];
    }

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;
        $mapid = (int) $this->_customdata['mapid'];

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'mapid', $mapid);
        $mform->setType('mapid', PARAM_INT);

        $countries = get_string_manager()->get_list_of_countries(true);
        $mform->addElement('autocomplete', 'countrycode', get_string('country', 'local_countrymap'),
            ['' => ''] + $countries);
        $mform->addRule('countrycode', null, 'required', null, 'client');

        $mform->addElement('select', 'categoryid', get_string('category', 'local_countrymap'),
            maps::category_options($mapid));

        $mform->addElement('text', 'name', get_string('displayname', 'local_countrymap'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'displayname', 'local_countrymap');

        $mform->addElement('select', 'action', get_string('action', 'local_countrymap'), maps::action_options());
        $mform->setDefault('action', get_config('local_countrymap', 'defaultaction') ?: 'popup');
        $mform->addHelpButton('action', 'action', 'local_countrymap');

        $mform->addElement('text', 'url', get_string('link', 'local_countrymap'), ['size' => 70]);
        $mform->setType('url', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('url', 'link', 'local_countrymap');

        $mform->addElement('header', 'popuphdr', get_string('popupcontent', 'local_countrymap'));
        $mform->setExpanded('popuphdr', false);

        $mform->addElement('editor', 'description', get_string('description', 'local_countrymap'), ['rows' => 6],
            ['maxfiles' => 0]);
        $mform->setType('description', PARAM_RAW);

        $mform->addElement('filemanager', 'logo', get_string('logo', 'local_countrymap'), null, self::logo_options());

        $this->add_action_buttons();
    }

    /**
     * Validation.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        global $DB;
        $errors = parent::validation($data, $files);

        $code = strtoupper(trim($data['countrycode'] ?? ''));
        if (!preg_match('/^[A-Z]{2}$/', $code)) {
            $errors['countrycode'] = get_string('required');
        } else if ($DB->record_exists_select(maps::COUNTRY, 'mapid = ? AND countrycode = ? AND id <> ?',
                [(int) $data['mapid'], $code, (int) $data['id']])) {
            $errors['countrycode'] = get_string('countryinuse', 'local_countrymap');
        }

        $url = trim($data['url'] ?? '');
        if (!maps::is_valid_url($url)) {
            $errors['url'] = get_string('invalidurl', 'local_countrymap');
        } else if (($data['action'] ?? '') === 'navigate' && $url === '') {
            $errors['url'] = get_string('linkrequired', 'local_countrymap');
        }
        return $errors;
    }
}
