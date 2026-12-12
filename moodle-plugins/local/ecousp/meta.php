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
 * Edit the catalogue sheet of a course.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($course->id);

require_login($course);
require_capability('moodle/course:update', $context);

$url = new moodle_url('/local/ecousp/meta.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('cataloguesheet', 'local_ecousp') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname));

$meta = \local_ecousp\review_manager::get_meta($course->id);
// Access and price of a validated course only change with the approval right.
$lockaccess = !\local_ecousp\review_manager::can_change_access($course->id);
$form = new \local_ecousp\form\meta_form($url, ['lockaccess' => $lockaccess]);
$form->set_data([
    'id' => $course->id,
    'languages' => $meta->languages,
    'accesstype' => $meta->accesstype,
    'modality' => $meta->modality ?: 'online',
    'difficulty' => $meta->difficulty ?: 'beginner',
    'confidentiality' => $meta->confidentiality,
    'duration' => $meta->durationminutes * MINSECS,
    'targetaudience' => $meta->targetaudience,
]);
$fee = $DB->get_records('enrol', ['courseid' => $course->id, 'enrol' => 'fee'], 'sortorder, id', '*', 0, 1);
if ($fee = reset($fee)) {
    $form->set_data(['cost' => format_float((float) $fee->cost, 2), 'currency' => $fee->currency]);
}

if ($form->is_cancelled()) {
    redirect(new moodle_url('/course/view.php', ['id' => $course->id]));
} else if ($data = $form->get_data()) {
    if ($lockaccess) {
        $data->accesstype = $meta->accesstype;
        $data->confidentiality = $meta->confidentiality;
    }
    \local_ecousp\review_manager::update_meta($course->id, [
        'languages' => $data->languages,
        'accesstype' => $data->accesstype,
        'modality' => $data->modality,
        'difficulty' => $data->difficulty,
        'confidentiality' => $data->confidentiality,
        'durationminutes' => (int) round($data->duration / MINSECS),
        'targetaudience' => $data->targetaudience,
    ]);
    if (!$lockaccess) {
        \local_ecousp\pricing::apply(
            $course->id,
            $data->accesstype,
            (float) unformat_float($data->cost ?? '0', true),
            $data->currency ?? 'USD'
        );
    }
    redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('cataloguesheet', 'local_ecousp'));
echo html_writer::tag('p', get_string('cataloguesheet_help', 'local_ecousp'), ['class' => 'text-muted']);
$form->display();
echo $OUTPUT->footer();
