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

use local_ecousp\catalogue;

/**
 * Catalogue sheet of a course (cahier des charges, section 5).
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class meta_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        foreach (['languages', 'accesstype', 'modality', 'difficulty', 'confidentiality'] as $field) {
            $options = [];
            foreach (catalogue::OPTIONS[$field] as $value) {
                $options[$value] = get_string($field . '_' . str_replace(',', '', $value), 'local_ecousp');
            }
            $mform->addElement('select', $field, get_string($field, 'local_ecousp'), $options);
            $mform->setType($field, PARAM_TEXT);
        }
        $mform->addHelpButton('accesstype', 'accesstype', 'local_ecousp');
        $mform->addHelpButton('confidentiality', 'confidentiality', 'local_ecousp');

        $mform->addElement(
            'duration',
            'duration',
            get_string('duration', 'local_ecousp'),
            ['optional' => false, 'defaultunit' => HOURSECS, 'units' => [MINSECS, HOURSECS, DAYSECS]]
        );

        $mform->addElement('textarea', 'targetaudience', get_string('targetaudience', 'local_ecousp'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('targetaudience', PARAM_TEXT);

        $this->add_action_buttons();
    }

    /**
     * Reject values outside the allowed lists.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        foreach (['languages', 'accesstype', 'modality', 'difficulty', 'confidentiality'] as $field) {
            if (!in_array($data[$field] ?? '', catalogue::OPTIONS[$field], true)) {
                $errors[$field] = get_string('invaliddata', 'error');
            }
        }
        return $errors;
    }
}
