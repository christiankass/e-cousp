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
use local_ecousp\certificate;

/**
 * Course sheet filled in by a trainer: title, theme, presentation, photo, certificate rules.
 *
 * Custom data: categories (id => name), course id (0 when creating).
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $categories = $this->_customdata['categories'];

        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('header', 'general', get_string('builder_course_general', 'local_ecousp'));
        $mform->addElement(
            'text',
            'fullname',
            get_string('builder_course_fullname', 'local_ecousp'),
            ['size' => 60, 'maxlength' => 254]
        );
        $mform->setType('fullname', PARAM_TEXT);
        $mform->addRule('fullname', null, 'required', null, 'client');

        $mform->addElement('select', 'category', get_string('builder_course_category', 'local_ecousp'), $categories);
        $mform->setType('category', PARAM_INT);

        $mform->addElement(
            'editor',
            'summary_editor',
            get_string('builder_course_summary', 'local_ecousp'),
            ['rows' => 6],
            ['maxfiles' => 0, 'noclean' => false, 'autosave' => false]
        );
        $mform->setType('summary_editor', PARAM_RAW);
        $mform->addHelpButton('summary_editor', 'builder_course_summary', 'local_ecousp');

        $mform->addElement(
            'filemanager',
            'imageitemid',
            get_string('builder_course_image', 'local_ecousp'),
            null,
            \local_ecousp\course_builder::image_options()
        );
        $mform->addHelpButton('imageitemid', 'builder_course_image', 'local_ecousp');

        $mform->addElement('header', 'cataloguehdr', get_string('builder_course_catalogue', 'local_ecousp'));
        $mform->setExpanded('cataloguehdr');
        $mform->addElement('textarea', 'targetaudience', get_string('targetaudience', 'local_ecousp'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('targetaudience', PARAM_TEXT);

        $mform->addElement(
            'text',
            'hours',
            get_string('builder_course_hours', 'local_ecousp'),
            ['size' => 4, 'inputmode' => 'decimal']
        );
        $mform->setType('hours', PARAM_FLOAT);
        $mform->setDefault('hours', 2);

        foreach (['difficulty', 'languages'] as $field) {
            $options = [];
            foreach (catalogue::OPTIONS[$field] as $value) {
                $options[$value] = get_string($field . '_' . str_replace(',', '', $value), 'local_ecousp');
            }
            $mform->addElement('select', $field, get_string($field, 'local_ecousp'), $options);
            $mform->setType($field, PARAM_TEXT);
        }

        $mform->addElement('header', 'certhdr', get_string('builder_course_certificate', 'local_ecousp'));
        $mform->setExpanded('certhdr');
        $mform->addElement('select', 'doctype', get_string('builder_doctype', 'local_ecousp'), [
            certificate::DOCTYPE_CERTIFICATE => get_string('certificate_title', 'local_ecousp'),
            certificate::DOCTYPE_DIPLOMA => get_string('diploma_title', 'local_ecousp'),
        ]);
        $mform->setType('doctype', PARAM_ALPHA);
        $mform->addElement('select', 'certmode', get_string('builder_certmode', 'local_ecousp'), [
            certificate::MODE_TRAINER => get_string('builder_certmode_trainer', 'local_ecousp'),
            certificate::MODE_AUTO => get_string('builder_certmode_auto', 'local_ecousp'),
        ]);
        $mform->setType('certmode', PARAM_ALPHA);
        $mform->addHelpButton('certmode', 'builder_certmode', 'local_ecousp');

        $this->add_action_buttons(true, get_string(
            empty($this->_customdata['courseid']) ? 'builder_course_create' : 'savechanges',
            empty($this->_customdata['courseid']) ? 'local_ecousp' : 'moodle'
        ));
    }

    /**
     * Check the values.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        if (trim((string) ($data['fullname'] ?? '')) === '') {
            $errors['fullname'] = get_string('required');
        }
        if (!array_key_exists((int) ($data['category'] ?? 0), $this->_customdata['categories'])) {
            $errors['category'] = get_string('invaliddata', 'error');
        }
        $hours = (float) ($data['hours'] ?? 0);
        if ($hours < 0 || $hours > 1000) {
            $errors['hours'] = get_string('invaliddata', 'error');
        }
        return $errors;
    }
}
