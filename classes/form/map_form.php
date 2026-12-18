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
 * Map settings.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class map_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('mapname', 'local_countrymap'), ['size' => 50]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'mapname', 'local_countrymap');

        $mform->addElement('text', 'height', get_string('height', 'local_countrymap'), ['size' => 6]);
        $mform->setType('height', PARAM_INT);
        $mform->setDefault('height', 480);

        $mform->addElement('text', 'center', get_string('center', 'local_countrymap'), ['size' => 20]);
        $mform->setType('center', PARAM_RAW_TRIMMED);
        $mform->setDefault('center', '5,105');
        $mform->addHelpButton('center', 'center', 'local_countrymap');

        $mform->addElement('advcheckbox', 'zoom', get_string('allowzoom', 'local_countrymap'));
        $mform->setDefault('zoom', 1);

        $mform->addElement('advcheckbox', 'showlegend', get_string('showlegend', 'local_countrymap'));
        $mform->setDefault('showlegend', 1);

        $mform->addElement('advcheckbox', 'showlist', get_string('showlist', 'local_countrymap'));
        $mform->setDefault('showlist', 1);
        $mform->addHelpButton('showlist', 'showlist', 'local_countrymap');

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
        $errors = parent::validation($data, $files);
        $height = (int) ($data['height'] ?? 0);
        if ($height < 200 || $height > 1200) {
            $errors['height'] = get_string('invalidheight', 'local_countrymap');
        }
        $center = trim($data['center'] ?? '');
        if ($center !== '' && maps::parse_center($center) === null) {
            $errors['center'] = get_string('invalidcenter', 'local_countrymap');
        }
        return $errors;
    }
}
