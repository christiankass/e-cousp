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
 * Add a module to a trainer course, or rename one.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\course_builder;

$courseid = required_param('id', PARAM_INT);
$sectionnum = optional_param('section', -1, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
course_builder::require_editable($course->id);

$url = new moodle_url('/local/ecousp/section.php', ['id' => $course->id, 'section' => $sectionnum]);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->add_body_class('ecousp-builder');
$title = get_string($sectionnum >= 0 ? 'builder_section_edit' : 'builder_addsection', 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$form = new \local_ecousp\form\section_form($url);
if ($sectionnum >= 0) {
    $section = get_fast_modinfo($course)->get_section_info($sectionnum, MUST_EXIST);
    $form->set_data(['id' => $course->id, 'section' => $sectionnum, 'name' => $section->name,
        'summary_editor' => ['text' => $section->summary, 'format' => FORMAT_HTML]]);
} else {
    $count = count(array_filter(course_builder::sections($course->id), fn($s) => $s->section > 0
        && trim((string) $s->name) !== ''));
    $form->set_data(['id' => $course->id, 'section' => -1,
        'name' => get_string('builder_section_default', 'local_ecousp', $count + 1)]);
}

$back = course_builder::url($course->id);
if ($form->is_cancelled()) {
    redirect($back);
} else if ($data = $form->get_data()) {
    $summary = $data->summary_editor['text'] ?? '';
    if ($sectionnum >= 0) {
        course_builder::update_section($course->id, $sectionnum, $data->name, $summary);
    } else {
        course_builder::add_section($course->id, $data->name, $summary);
    }
    redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('ecousp-builder-page ecousp-narrow');
echo $OUTPUT->heading($title, 2);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
