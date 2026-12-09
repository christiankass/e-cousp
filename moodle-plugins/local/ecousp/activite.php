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
 * Add an activity to a trainer course (lesson, video, document, link, quiz, assignment) or change a simple one.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/page/locallib.php');

use local_ecousp\course_builder;
use local_ecousp\form\activity_form;

$cmid = optional_param('cmid', 0, PARAM_INT);
if ($cmid) {
    [$course, $cm] = get_course_and_cm_from_cmid($cmid);
    $kind = course_builder::kind($cm);
    $sectionnum = (int) $cm->sectionnum;
    if (!in_array($kind, ['lesson', 'video', 'link'], true)) {
        redirect(new moodle_url('/course/modedit.php', ['update' => $cmid, 'return' => 0]));
    }
    $url = new moodle_url('/local/ecousp/activite.php', ['cmid' => $cmid]);
} else {
    $course = get_course(required_param('id', PARAM_INT));
    $kind = required_param('kind', PARAM_ALPHA);
    $sectionnum = required_param('section', PARAM_INT);
    if (!isset(course_builder::KINDS[$kind])) {
        throw new moodle_exception('invalidparameter', 'debug');
    }
    $url = new moodle_url('/local/ecousp/activite.php', ['id' => $course->id, 'kind' => $kind, 'section' => $sectionnum]);
}
require_login($course);
$context = context_course::instance($course->id);
course_builder::require_editable($course->id);

$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->add_body_class('ecousp-builder');
$title = get_string(($cmid ? 'builder_edit_' : 'builder_add_') . $kind, 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$editorcontext = $cmid ? $cm->context : $context;
$editoroptions = page_get_editor_options($editorcontext);
$editoroptions['autosave'] = false;
$form = new activity_form($url, ['kind' => $kind, 'editing' => (bool) $cmid, 'editoroptions' => $editoroptions]);

$defaults = ['id' => $course->id, 'section' => $sectionnum, 'cmid' => $cmid, 'kind' => $kind];
if ($cmid) {
    $instance = $DB->get_record($cm->modname, ['id' => $cm->instance], '*', MUST_EXIST);
    $defaults += [
        'name' => $instance->name,
        'intro' => trim(html_to_text($instance->intro, 0, false)),
        'required' => $cm->completion != COMPLETION_TRACKING_NONE ? 1 : 0,
    ];
    if ($kind === 'lesson') {
        $instance->contentformat = FORMAT_HTML;
        $prepared = file_prepare_standard_editor($instance, 'content', $editoroptions, $cm->context, 'mod_page', 'content', 0);
        $defaults['content_editor'] = $prepared->content_editor;
    } else if ($kind === 'video') {
        $defaults['url'] = course_builder::video_url($instance->content);
        $defaults['content_editor'] = ['text' => course_builder::video_notes($instance->content), 'format' => FORMAT_HTML];
    } else {
        $defaults['url'] = $instance->externalurl;
    }
} else if ($kind === 'lesson') {
    $draftid = file_get_submitted_draft_itemid('content_editor');
    file_prepare_draft_area($draftid, $context->id, 'mod_page', 'content', null, $editoroptions);
    $defaults['content_editor'] = ['text' => '', 'format' => FORMAT_HTML, 'itemid' => $draftid];
}
$form->set_data($defaults);

$back = course_builder::url($course->id);
if ($form->is_cancelled()) {
    redirect($back);
} else if ($data = $form->get_data()) {
    $data->content = $data->content_editor['text'] ?? '';
    $data->contentitemid = $kind === 'lesson' ? (int) ($data->content_editor['itemid'] ?? 0) : 0;
    $data->intro = isset($data->intro) ? text_to_html($data->intro, false, false, true) : '';
    if (trim(strip_tags($data->intro)) === '') {
        $data->intro = '';
    }
    if ($kind === 'quiz') {
        $data->questions = activity_form::questions($data);
    }
    if ($kind === 'assign' && empty($data->duedate)) {
        $data->duedate = 0;
    }
    if ($cmid) {
        course_builder::update_activity($cmid, $data);
    } else {
        course_builder::add_activity($course->id, $sectionnum, $kind, $data);
    }
    redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo html_writer::start_div('ecousp-builder-page ecousp-narrow');
echo $OUTPUT->heading($title, 2);
echo html_writer::tag('p', get_string('builder_help_' . $kind, 'local_ecousp'), ['class' => 'ecousp-lead']);
$form->display();
echo html_writer::end_div();
echo $OUTPUT->footer();
