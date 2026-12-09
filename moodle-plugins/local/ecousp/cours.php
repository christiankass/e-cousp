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
 * Course sheet for trainers: create a course (no id) or change its title, presentation and certificate rules.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\course_builder;
use local_ecousp\trainer;

$courseid = optional_param('id', 0, PARAM_INT);

$url = new moodle_url('/local/ecousp/cours.php', $courseid ? ['id' => $courseid] : []);
$PAGE->set_url($url);
if ($courseid) {
    $course = get_course($courseid);
    require_login($course);
    $context = context_course::instance($course->id);
    require_capability('moodle/course:update', $context);
    $title = get_string('builder_course_edit', 'local_ecousp');
    $PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
    $cancelurl = course_builder::url($course->id);
} else {
    $PAGE->set_context(context_system::instance());
    require_login(null, false);
    if (!trainer::can_create((int) $USER->id)) {
        redirect(new moodle_url('/local/ecousp/formateur.php'));
    }
    $title = get_string('builder_course_new', 'local_ecousp');
    $PAGE->set_heading($title);
    $PAGE->set_primary_active_tab('local_ecousp_myspace');
    $cancelurl = new moodle_url('/local/ecousp/espace.php', ['view' => 'teach']);
}
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('ecousp-builder');
$PAGE->set_title($title);

$categories = trainer::creation_categories((int) $USER->id);
if ($courseid && !isset($categories[$course->category])) {
    // The course stays in its theme even when the trainer may not create courses there.
    $categories = [$course->category => core_course_category::get($course->category, MUST_EXIST, true)->get_formatted_name()]
        + $categories;
}
$form = new \local_ecousp\form\course_form($url, ['categories' => $categories, 'courseid' => $courseid]);

if ($courseid) {
    $meta = \local_ecousp\review_manager::get_meta($course->id);
    $draftid = file_get_submitted_draft_itemid('imageitemid');
    file_prepare_draft_area($draftid, $context->id, 'course', 'overviewfiles', 0, course_builder::image_options());
    $rules = \local_ecousp\certificate::course_rules($course->id);
    $form->set_data([
        'id' => $course->id,
        'fullname' => $course->fullname,
        'category' => $course->category,
        'summary_editor' => ['text' => $course->summary, 'format' => FORMAT_HTML],
        'imageitemid' => $draftid,
        'targetaudience' => $meta->targetaudience,
        'hours' => round($meta->durationminutes / 60, 1),
        'difficulty' => $meta->difficulty ?: 'beginner',
        'languages' => $meta->languages ?: 'fr',
        'certmode' => $rules->certmode,
        'doctype' => $rules->doctype,
    ]);
} else {
    $form->set_data(['certmode' => \local_ecousp\certificate::MODE_TRAINER]);
}

if ($form->is_cancelled()) {
    redirect($cancelurl);
} else if ($data = $form->get_data()) {
    $data->summary = $data->summary_editor['text'] ?? '';
    if ($courseid) {
        course_builder::update_course($course->id, $data);
        redirect(
            course_builder::url($course->id),
            get_string('changessaved'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    }
    $newid = course_builder::create_course($data);
    redirect(
        course_builder::url($newid),
        get_string('builder_course_created', 'local_ecousp'),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

echo $OUTPUT->header();
echo html_writer::start_div('ecousp-builder-page ecousp-narrow');
if (!$courseid) {
    echo html_writer::tag('p', get_string('builder_course_intro', 'local_ecousp'), ['class' => 'ecousp-lead']);
}
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
