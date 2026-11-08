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
 * Form to apply a workflow action to a course.
 *
 * Custom data: 'actions' => string[] of the actions the user may apply.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class action_form extends \moodleform {
    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $options = [];
        foreach ($this->_customdata['actions'] as $action) {
            $options[$action] = get_string('action_' . $action, 'local_ecousp');
        }
        $mform->addElement('select', 'action', get_string('action', 'local_ecousp'), $options);
        $mform->setType('action', PARAM_ALPHA);

        $mform->addElement(
            'textarea',
            'reviewcomment',
            get_string('reviewcomment', 'local_ecousp'),
            ['rows' => 4, 'cols' => 60]
        );
        $mform->setType('reviewcomment', PARAM_TEXT);
        $mform->addHelpButton('reviewcomment', 'reviewcomment', 'local_ecousp');

        $this->add_action_buttons(false, get_string('applyaction', 'local_ecousp'));
    }

    /**
     * Reject actions that need a comment when none is given.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $state = \local_ecousp\review_manager::get_state((int) $data['id']);
        if (
            in_array($data['action'], \local_ecousp\workflow::get_actions($state), true)
                && \local_ecousp\workflow::requires_comment($state, $data['action'])
                && trim($data['reviewcomment']) === ''
        ) {
            $errors['reviewcomment'] = get_string('commentrequired', 'local_ecousp');
        }
        return $errors;
    }
}
