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
 * Trainer workshop of a course: modules, activities, submission for validation.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\course_builder;
use local_ecousp\review_manager;
use local_ecousp\workflow;

$courseid = required_param('id', PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$cmid = optional_param('cmid', 0, PARAM_INT);
$sectionnum = optional_param('section', -1, PARAM_INT);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/course:update', $context);

$url = course_builder::url($course->id);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->add_body_class('ecousp-builder');
$PAGE->set_title(get_string('builder_title', 'local_ecousp') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

if ($action === 'submit' && confirm_sesskey()) {
    if (!course_builder::count_activities($course->id)) {
        redirect($url, get_string('builder_submit_empty', 'local_ecousp'), null, \core\output\notification::NOTIFY_ERROR);
    }
    review_manager::apply($course->id, 'submit', optional_param('comment', '', PARAM_TEXT));
    redirect($url, get_string('builder_submitted', 'local_ecousp'), null, \core\output\notification::NOTIFY_SUCCESS);
}

if (in_array($action, ['deleteactivity', 'deletesection'], true)) {
    course_builder::require_editable($course->id);
    if ($action === 'deleteactivity') {
        [, $cm] = get_course_and_cm_from_cmid($cmid, '', $course);
        $name = format_string($cm->name);
        $params = ['action' => $action, 'cmid' => $cmid];
    } else {
        $section = get_fast_modinfo($course)->get_section_info($sectionnum, MUST_EXIST);
        $name = get_section_name($course, $section);
        $params = ['action' => $action, 'section' => $sectionnum];
    }
    if ($confirm && confirm_sesskey()) {
        if ($action === 'deleteactivity') {
            course_builder::delete_activity($cmid);
        } else {
            course_builder::delete_section($course->id, $sectionnum);
        }
        redirect($url, get_string('builder_deleted', 'local_ecousp', $name), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    echo $OUTPUT->header();
    echo $OUTPUT->confirm(
        get_string($action === 'deleteactivity' ? 'builder_confirm_activity' : 'builder_confirm_section', 'local_ecousp', $name),
        new moodle_url($url, $params + ['confirm' => 1, 'sesskey' => sesskey()]),
        $url
    );
    echo $OUTPUT->footer();
    die();
}

$state = review_manager::get_state($course->id);
$editable = course_builder::is_editable($course->id);
$kinds = ['lesson', 'video', 'file', 'quiz', 'assign', 'link'];

$sections = [];
$total = 0;
foreach (course_builder::sections($course->id) as $section) {
    $activities = [];
    foreach ($section->activities as $cm) {
        $kind = course_builder::kind($cm);
        $total++;
        $simple = in_array($kind, ['lesson', 'video', 'link'], true);
        $links = [];
        if ($cm->modname === 'quiz' && has_capability('mod/quiz:manage', $cm->context)) {
            $links[] = ['label' => get_string('builder_questions', 'local_ecousp'),
                'url' => (new moodle_url('/mod/quiz/edit.php', ['cmid' => $cm->id]))->out(false)];
        }
        if ($cm->modname === 'assign' && has_capability('mod/assign:grade', $cm->context)) {
            $links[] = ['label' => get_string('builder_grade_assign', 'local_ecousp'),
                'url' => (new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']))->out(false)];
        }
        $activities[] = [
            'name' => format_string($cm->name, true, ['context' => $cm->context]),
            'kind' => $kind ? get_string('builder_kind_' . $kind, 'local_ecousp') : $cm->get_module_type_name(),
            'icon' => html_writer::img($cm->get_icon_url()->out(false), '', ['class' => 'ecousp-kind-icon',
                'width' => 20, 'height' => 20]),
            'required' => $cm->completion != COMPLETION_TRACKING_NONE,
            'viewurl' => $cm->url ? $cm->url->out(false) : false,
            'editurl' => !$editable ? false : ($simple
                ? (new moodle_url('/local/ecousp/activite.php', ['cmid' => $cm->id]))->out(false)
                : (new moodle_url('/course/modedit.php', ['update' => $cm->id, 'return' => 0]))->out(false)),
            'deleteurl' => $editable
                ? (new moodle_url($url, ['action' => 'deleteactivity', 'cmid' => $cm->id]))->out(false) : false,
            'links' => $links,
            'haslinks' => !empty($links),
        ];
    }
    $add = [];
    if ($editable) {
        foreach ($kinds as $kind) {
            $add[] = [
                'label' => get_string('builder_kind_' . $kind, 'local_ecousp'),
                'url' => (new moodle_url('/local/ecousp/activite.php', ['id' => $course->id, 'section' => $section->section,
                    'kind' => $kind]))->out(false),
            ];
        }
    }
    $sections[] = [
        'number' => $section->section,
        'isgeneral' => $section->section == 0,
        'name' => $section->section == 0 && trim((string) $section->name) === ''
            ? get_string('builder_section_general', 'local_ecousp')
            : get_section_name($course, $section->record),
        'summary' => format_text($section->summary, FORMAT_HTML, ['context' => $context]),
        'activities' => $activities,
        'hasactivities' => !empty($activities),
        'add' => $add,
        'editurl' => $editable ? (new moodle_url('/local/ecousp/section.php', ['id' => $course->id,
            'section' => $section->section]))->out(false) : false,
        'deleteurl' => $editable && $section->section > 0
            ? (new moodle_url($url, ['action' => 'deletesection', 'section' => $section->section]))->out(false) : false,
    ];
}
// The general section is only shown when it holds something.
$sections = array_values(array_filter($sections, fn($s) => !$s['isgeneral'] || $s['hasactivities']));

$history = review_manager::get_history($course->id);
$lastreject = null;
foreach (array_reverse($history) as $step) {
    if ($step->tostate === workflow::STATE_DRAFT && trim((string) $step->reviewcomment) !== '') {
        $lastreject = $step;
        break;
    }
}
$cansubmit = in_array('submit', review_manager::get_available_actions($course->id), true);
$rules = \local_ecousp\certificate::course_rules($course->id);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/workshop', [
    'title' => format_string($course->fullname, true, ['context' => $context]),
    'shortname' => s($course->shortname),
    'image' => \local_ecousp\catalogue::course_image_url($context) ?: false,
    'cover' => \local_ecousp\catalogue::cover_style((int) $course->category),
    'state' => get_string('state_' . $state, 'local_ecousp'),
    'statekind' => $state,
    'statehelp' => get_string('builder_statehelp_' . $state, 'local_ecousp'),
    'isdraft' => $state === workflow::STATE_DRAFT,
    'editable' => $editable,
    'lastreject' => $lastreject ? s($lastreject->reviewcomment) : false,
    'cansubmit' => $cansubmit && $total > 0,
    'submitempty' => $cansubmit && $total === 0,
    'submiturl' => $url->out(false),
    'sesskey' => sesskey(),
    'sheeturl' => (new moodle_url('/local/ecousp/cours.php', ['id' => $course->id]))->out(false),
    'previewurl' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
    'learnersurl' => \local_ecousp\learners::url($course->id)->out(false),
    'validationurl' => (new moodle_url('/local/ecousp/review.php', ['id' => $course->id]))->out(false),
    'addsectionurl' => $editable ? (new moodle_url('/local/ecousp/section.php', ['id' => $course->id]))->out(false) : false,
    'sections' => $sections,
    'hassections' => !empty($sections),
    'activitycount' => get_string('builder_activitycount', 'local_ecousp', $total),
    'certrule' => get_string(
        'builder_certrule_' . $rules->certmode,
        'local_ecousp',
        get_string($rules->doctype === 'diploma' ? 'diploma_title' : 'certificate_title', 'local_ecousp')
    ),
]);
echo $OUTPUT->footer();
