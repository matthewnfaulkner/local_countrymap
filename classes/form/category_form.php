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
 * Add or edit a map category.
 *
 * @package     local_countrymap
 * @copyright   2026 APOA
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_form extends \moodleform {

    /**
     * Form definition.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'mapid');
        $mform->setType('mapid', PARAM_INT);

        $mform->addElement('text', 'name', get_string('categoryname', 'local_countrymap'), ['size' => 40]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', null, 'maxlength', 255, 'client');
        $mform->addHelpButton('name', 'categoryname', 'local_countrymap');

        $mform->addElement('text', 'colour', get_string('colour', 'local_countrymap'), ['size' => 10]);
        $mform->setType('colour', PARAM_RAW_TRIMMED);
        $mform->addRule('colour', null, 'required', null, 'client');
        $mform->setDefault('colour', '#1f6fb2');
        $mform->addHelpButton('colour', 'colour', 'local_countrymap');

        $mform->addElement('text', 'sortorder', get_string('sortorder', 'local_countrymap'), ['size' => 4]);
        $mform->setType('sortorder', PARAM_INT);
        $mform->setDefault('sortorder', 0);
        $mform->addHelpButton('sortorder', 'sortorder', 'local_countrymap');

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
        if (!maps::is_valid_colour(trim($data['colour'] ?? ''))) {
            $errors['colour'] = get_string('invalidcolour', 'local_countrymap');
        }
        return $errors;
    }
}
