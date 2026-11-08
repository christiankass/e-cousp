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
 * Validation page of a course: state, available actions and history.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\review_manager;

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($course->id);

require_login($course);
if (!review_manager::can_view($course->id)) {
    throw new required_capability_exception($context, 'local/ecousp:submitforreview', 'nopermissions', '');
}

$url = new moodle_url('/local/ecousp/review.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('validation', 'local_ecousp') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));

$actions = review_manager::get_available_actions($course->id);
$form = null;
if ($actions) {
    $form = new \local_ecousp\form\action_form($url, ['actions' => $actions]);
    $form->set_data(['id' => $course->id]);
    if ($data = $form->get_data()) {
        $newstate = review_manager::apply($course->id, $data->action, $data->reviewcomment);
        redirect($url, get_string(
            'actionapplied',
            'local_ecousp',
            get_string('state_' . $newstate, 'local_ecousp')
        ), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('validation', 'local_ecousp'));

$state = review_manager::get_state($course->id);
echo html_writer::tag('p', get_string('currentstate', 'local_ecousp') . ' ' .
    html_writer::span(get_string('state_' . $state, 'local_ecousp'), 'badge bg-primary text-white'));
echo html_writer::tag('p', get_string('statehelp_' . $state, 'local_ecousp'), ['class' => 'text-muted']);

if ($form) {
    $form->display();
} else {
    echo $OUTPUT->notification(get_string('noactionavailable', 'local_ecousp'), 'info');
}

echo $OUTPUT->heading(get_string('history', 'local_ecousp'), 3);
$history = review_manager::get_history($course->id);
if (!$history) {
    echo html_writer::tag('p', get_string('nohistory', 'local_ecousp'));
} else {
    $table = new html_table();
    $table->head = [
        get_string('date'),
        get_string('user'),
        get_string('action', 'local_ecousp'),
        get_string('newstate', 'local_ecousp'),
        get_string('reviewcomment', 'local_ecousp'),
    ];
    $userids = array_unique(array_column($history, 'userid'));
    $users = $DB->get_records_list('user', 'id', $userids, '', 'id,' . implode(',', \core_user\fields::get_name_fields()));
    foreach (array_reverse($history) as $step) {
        $table->data[] = [
            userdate($step->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
            isset($users[$step->userid]) ? fullname($users[$step->userid]) : '-',
            get_string('action_' . $step->action, 'local_ecousp'),
            get_string('state_' . $step->tostate, 'local_ecousp'),
            format_text($step->reviewcomment, FORMAT_PLAIN, ['context' => $context]),
        ];
    }
    echo html_writer::table($table);
}

echo html_writer::link(new moodle_url('/local/ecousp/queue.php'), get_string('queue', 'local_ecousp'));
echo $OUTPUT->footer();
