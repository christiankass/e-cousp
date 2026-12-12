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
 * Learners of a course for the trainer: results, trainer grade, certificate or diploma.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\certificate;
use local_ecousp\learners;

$courseid = required_param('id', PARAM_INT);
$revokeid = optional_param('revoke', 0, PARAM_INT);

$course = get_course($courseid);
require_login($course);
$context = context_course::instance($course->id);
require_capability('moodle/grade:viewall', $context);

$url = learners::url($course->id);
$PAGE->set_url($url);
$PAGE->set_pagelayout('incourse');
$PAGE->add_body_class('ecousp-builder');
$PAGE->add_body_class('ecousp-wide');
$PAGE->set_title(get_string('learners_menu', 'local_ecousp') . ': ' . format_string($course->shortname));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));

$learners = new learners($course->id);
$canissue = has_capability('local/ecousp:issuecertificates', $context);
$cangrade = has_capability('moodle/grade:edit', $context);

if (data_submitted() && confirm_sesskey()) {
    if ($revokeid) {
        $learners->revoke($revokeid, required_param('reason', PARAM_TEXT));
        redirect($url, get_string('certificates_revoked', 'local_ecousp'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
    $message = get_string('changessaved');
    if ($cangrade) {
        $grades = optional_param_array('grade', [], PARAM_RAW_TRIMMED);
        // Only the learners listed on this page can be graded.
        $grades = array_intersect_key($grades, array_flip(array_column($learners->rows(), 'id')));
        $errors = [];
        foreach ($grades as $userid => $value) {
            $value = trim((string) $value);
            $grade = $value === '' ? null : unformat_float($value, true);
            if ($grade === false || ($grade !== null && ($grade < 0 || $grade > learners::GRADE_MAX))) {
                $errors[] = (int) $userid;
                continue;
            }
            $learners->set_grade((int) $userid, $grade === null ? null : (float) $grade);
        }
        if ($errors) {
            redirect(
                $url,
                get_string('learners_gradeerror', 'local_ecousp', learners::GRADE_MAX),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
    }
    $award = optional_param_array('award', [], PARAM_INT);
    if ($award && $canissue) {
        $userid = (int) array_key_first($award);
        foreach ($learners->rows() as $row) {
            if ($row['id'] === $userid) {
                $cert = certificate::award($userid, $course->id, learners::printed_grade($row));
                $message = get_string('learners_awarded', 'local_ecousp', (object) [
                    'name' => $row['fullname'],
                    'title' => certificate::title($cert),
                    'code' => $cert->code,
                ]);
                break;
            }
        }
    }
    redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
}

if ($revokeid) {
    $cert = $DB->get_record(certificate::TABLE, ['id' => $revokeid, 'courseid' => $course->id], '*', MUST_EXIST);
    require_capability('local/ecousp:issuecertificates', $context);
    echo $OUTPUT->header();
    echo html_writer::start_div('ecousp-builder-page ecousp-narrow');
    echo $OUTPUT->heading(get_string('learners_revoke_title', 'local_ecousp', s($cert->fullname)), 2);
    echo html_writer::tag('p', get_string('learners_revoke_help', 'local_ecousp', $cert->code));
    $action = (new moodle_url($url, ['revoke' => $cert->id]))->out(false);
    echo html_writer::start_tag('form', ['method' => 'post', 'action' => $action]);
    echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
    echo html_writer::label(get_string('certificates_reason', 'local_ecousp'), 'ecousp-reason');
    echo html_writer::tag('textarea', '', ['name' => 'reason', 'id' => 'ecousp-reason', 'class' => 'form-control mb-3',
        'rows' => 3, 'required' => 'required']);
    echo html_writer::tag('button', get_string('certificates_revoke', 'local_ecousp'), ['type' => 'submit',
        'class' => 'btn btn-danger me-2']);
    echo html_writer::link($url, get_string('cancel'), ['class' => 'btn btn-outline-secondary']);
    echo html_writer::end_tag('form');
    echo html_writer::end_div();
    echo $OUTPUT->footer();
    die();
}

$rows = $learners->rows();
foreach ($rows as &$row) {
    $row['printed'] = learners::printed_grade($row);
    $row['canaward'] = $canissue && (!$row['certificate'] || $row['certificate']['revoked']);
    $row['revokeurl'] = $canissue && $row['certificate'] && !$row['certificate']['revoked']
        ? (new moodle_url($url, ['revoke' => $row['certificate']['id']]))->out(false) : false;
    $row['hasresults'] = !empty($row['results']);
}
unset($row);

$tests = [];
foreach ($learners->activity_items() as $item) {
    $cm = $item->cm;
    $link = $cm->modname === 'assign'
        ? new moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading'])
        : new moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'overview']);
    $tests[] = ['name' => format_string($cm->name), 'url' => $link->out(false),
        'kind' => get_string($cm->modname === 'assign' ? 'builder_kind_assign' : 'builder_kind_quiz', 'local_ecousp'),
        'action' => get_string($cm->modname === 'assign' ? 'learners_correct' : 'learners_results', 'local_ecousp')];
}
$rules = certificate::course_rules($course->id);
$doctitle = get_string($rules->doctype === certificate::DOCTYPE_DIPLOMA ? 'diploma_title' : 'certificate_title', 'local_ecousp');
$complete = count(array_filter($rows, fn($r) => $r['complete']));
$issued = count(array_filter($rows, fn($r) => $r['certificate'] && !$r['certificate']['revoked']));

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/learners', [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'backurl' => \local_ecousp\course_builder::url($course->id)->out(false),
    'enrolurl' => (new moodle_url('/user/index.php', ['id' => $course->id]))->out(false),
    'stats' => [
        ['value' => count($rows), 'label' => get_string('myspace_stat_learners', 'local_ecousp')],
        ['value' => $complete, 'label' => get_string('learners_stat_complete', 'local_ecousp')],
        ['value' => $issued, 'label' => get_string('learners_stat_issued', 'local_ecousp', $doctitle)],
    ],
    'hastests' => !empty($tests),
    'tests' => $tests,
    'hasrows' => !empty($rows),
    'rows' => $rows,
    'cangrade' => $cangrade,
    'canissue' => $canissue,
    'grademax' => learners::GRADE_MAX,
    'doctitle' => $doctitle,
    'rule' => get_string('learners_rule_' . $rules->certmode, 'local_ecousp', $doctitle),
]);
echo $OUTPUT->footer();
