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

        // Price of paid courses, stored in the "Enrolment on payment" method.
        $price = [
            $mform->createElement('text', 'cost', get_string('price', 'local_ecousp'), ['size' => 8, 'inputmode' => 'decimal']),
            $mform->createElement('select', 'currency', get_string('currency'), \local_ecousp\pricing::get_currency_options()),
        ];
        $mform->addGroup($price, 'pricegroup', get_string('price', 'local_ecousp'), ' ', false);
        $mform->setType('cost', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('pricegroup', 'price', 'local_ecousp');
        $mform->hideIf('pricegroup', 'accesstype', 'in', ['free', 'private']);

        $mform->addElement(
            'duration',
            'duration',
            get_string('duration', 'local_ecousp'),
            ['optional' => false, 'defaultunit' => HOURSECS, 'units' => [MINSECS, HOURSECS, DAYSECS]]
        );

        $mform->addElement('textarea', 'targetaudience', get_string('targetaudience', 'local_ecousp'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('targetaudience', PARAM_TEXT);

        if (!empty($this->_customdata['lockaccess'])) {
            // Once the course left the draft, its access and price were part of the validation.
            $mform->hardFreeze(['accesstype', 'confidentiality', 'pricegroup']);
            $mform->insertElementBefore(
                $mform->createElement('static', 'accesslocked', '', get_string('cataloguesheet_accesslocked', 'local_ecousp')),
                'accesstype'
            );
        }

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
        if (!empty($this->_customdata['lockaccess'])) {
            // Frozen fields keep their stored values (see meta.php).
            unset($data['accesstype'], $data['confidentiality']);
            $data += ['accesstype' => 'free', 'confidentiality' => 'public'];
        }
        foreach (['languages', 'accesstype', 'modality', 'difficulty', 'confidentiality'] as $field) {
            if (!in_array($data[$field] ?? '', catalogue::OPTIONS[$field], true)) {
                $errors[$field] = get_string('invaliddata', 'error');
            }
        }
        if (in_array($data['accesstype'] ?? '', \local_ecousp\pricing::PAID_ACCESS, true)) {
            $cost = unformat_float($data['cost'] ?? '', true);
            if ($cost === false || $cost === null || $cost <= 0) {
                $errors['pricegroup'] = get_string('price_required', 'local_ecousp');
            } else if (
                !\local_ecousp\pricing::get_default_account_id()
                    && !\local_ecousp\pricing::get_fee((int) $data['id'])
            ) {
                $errors['pricegroup'] = get_string('price_noaccount', 'local_ecousp');
            }
        }
        return $errors;
    }
}
