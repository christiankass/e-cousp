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
 * Courses waiting for a validation step the current user can perform.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\review_manager;

require_login(null, false);
if (isguestuser()) {
    throw new require_login_exception('Guests are not allowed here.');
}

$url = new moodle_url('/local/ecousp/queue.php');
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_title(get_string('queue', 'local_ecousp'));
$PAGE->set_heading(get_string('queue', 'local_ecousp'));

echo $OUTPUT->header();

$queue = review_manager::get_queue();
if (!$queue) {
    echo $OUTPUT->notification(get_string('queueempty', 'local_ecousp'), 'info');
} else {
    $table = new html_table();
    $table->head = [
        get_string('course'),
        get_string('state', 'local_ecousp'),
        get_string('waitingsince', 'local_ecousp'),
        get_string('availableactions', 'local_ecousp'),
    ];
    foreach ($queue as $row) {
        $coursecontext = context_course::instance($row->courseid);
        $table->data[] = [
            html_writer::link(
                new moodle_url('/local/ecousp/review.php', ['id' => $row->courseid]),
                format_string($row->fullname, true, ['context' => $coursecontext])
            ),
            get_string('state_' . $row->state, 'local_ecousp'),
            userdate($row->timemodified, get_string('strftimedatetimeshort', 'langconfig')),
            implode(', ', array_map(fn($a) => get_string('action_' . $a, 'local_ecousp'), $row->actions)),
        ];
    }
    echo html_writer::table($table);
}

echo $OUTPUT->footer();
