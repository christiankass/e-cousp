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

namespace local_ecousp\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * "Become a trainer" form.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class trainer_request_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        foreach (['organisation', 'position', 'courseidea'] as $field) {
            $mform->addElement('text', $field, get_string('trainer_' . $field, 'local_ecousp'), ['size' => 60, 'maxlength' => 255]);
            $mform->setType($field, PARAM_TEXT);
            $mform->addRule($field, null, 'required', null, 'client');
        }
        $mform->addHelpButton('courseidea', 'trainer_courseidea', 'local_ecousp');
        foreach (['expertise', 'motivation'] as $field) {
            $mform->addElement('textarea', $field, get_string('trainer_' . $field, 'local_ecousp'), ['rows' => 4, 'cols' => 60]);
            $mform->setType($field, PARAM_TEXT);
            $mform->addRule($field, null, 'required', null, 'client');
        }
        $mform->addHelpButton('expertise', 'trainer_expertise', 'local_ecousp');
        $this->add_action_buttons(true, get_string('trainer_send', 'local_ecousp'));
    }

    /**
     * Fields made only of spaces are empty.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['organisation', 'position', 'courseidea', 'expertise', 'motivation'] as $field) {
            if (trim((string) ($data[$field] ?? '')) === '') {
                $errors[$field] = get_string('required');
            }
        }
        return $errors;
    }
}
