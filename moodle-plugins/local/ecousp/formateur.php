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
 * "Become a trainer": request form, then the state of the request.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\trainer;

$url = new moodle_url('/local/ecousp/formateur.php');
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    redirect(get_login_url());
}
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('ecousp-builder');
$PAGE->set_primary_active_tab('local_ecousp_myspace');
$title = get_string('trainer_become', 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$userid = (int) $USER->id;
$teachurl = new moodle_url('/local/ecousp/espace.php', ['view' => 'teach']);
if (trainer::can_create($userid)) {
    redirect($teachurl);
}

$form = null;
if (trainer::can_request($userid)) {
    $form = new \local_ecousp\form\trainer_request_form($url);
    $previous = trainer::get_request($userid);
    if ($previous) {
        $form->set_data(array_intersect_key(
            (array) $previous,
            array_flip(['organisation', 'position', 'expertise', 'courseidea'])
        ));
    } else {
        $form->set_data(['organisation' => $USER->institution ?? '']);
    }
    if ($form->is_cancelled()) {
        redirect(new moodle_url('/local/ecousp/espace.php'));
    } else if ($data = $form->get_data()) {
        trainer::submit($data);
        redirect($url, get_string('trainer_sent', 'local_ecousp'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$request = trainer::get_request($userid);
echo $OUTPUT->header();
echo html_writer::start_div('ecousp-builder-page ecousp-narrow');
if ($request && $request->status === trainer::STATUS_PENDING) {
    echo html_writer::start_div('ecousp-panel');
    echo html_writer::tag('h2', get_string('trainer_pending_title', 'local_ecousp'));
    echo html_writer::tag('p', get_string(
        'trainer_pending_text',
        'local_ecousp',
        userdate($request->timecreated, get_string('strftimedate', 'langconfig'))
    ));
    echo html_writer::start_tag('dl', ['class' => 'ecousp-facts']);
    foreach (['organisation', 'position', 'courseidea'] as $field) {
        echo html_writer::tag('dt', get_string('trainer_' . $field, 'local_ecousp'));
        echo html_writer::tag('dd', s($request->$field));
    }
    echo html_writer::end_tag('dl');
    echo html_writer::end_div();
} else {
    if ($request && in_array($request->status, [trainer::STATUS_REJECTED, trainer::STATUS_REVOKED], true)) {
        $key = $request->status === trainer::STATUS_REJECTED ? 'trainer_rejected_notice' : 'trainer_revoked_notice';
        echo $OUTPUT->notification(
            get_string($key, 'local_ecousp', s($request->reviewcomment)),
            \core\output\notification::NOTIFY_WARNING,
            false
        );
    }
    echo html_writer::start_div('ecousp-intro');
    echo html_writer::tag('p', get_string('trainer_intro', 'local_ecousp'), ['class' => 'ecousp-lead']);
    echo html_writer::alist([
        get_string('trainer_step1', 'local_ecousp'),
        get_string('trainer_step2', 'local_ecousp'),
        get_string('trainer_step3', 'local_ecousp'),
    ], ['class' => 'ecousp-steps'], 'ol');
    echo html_writer::end_div();
    if ($form) {
        $form->display();
    }
}
echo html_writer::end_div();
echo $OUTPUT->footer();
