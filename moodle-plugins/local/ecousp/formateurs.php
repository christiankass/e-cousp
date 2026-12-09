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
 * Requests to become a trainer and the list of trainers, for the trainer managers.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\trainer;

$action = optional_param('action', '', PARAM_ALPHA);
$requestid = optional_param('request', 0, PARAM_INT);
$userid = optional_param('user', 0, PARAM_INT);

$url = new moodle_url('/local/ecousp/formateurs.php');
$syscontext = context_system::instance();
$PAGE->set_url($url);
$PAGE->set_context($syscontext);
require_login(null, false);
require_capability(trainer::CAPABILITY, $syscontext);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('ecousp-builder');
$PAGE->set_primary_active_tab('local_ecousp_myspace');
$title = get_string('trainers_title', 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading($title);

if ($action && confirm_sesskey()) {
    $comment = optional_param('comment', '', PARAM_TEXT);
    try {
        if ($action === 'approve') {
            trainer::approve($requestid, $comment);
            $message = get_string('trainers_approved', 'local_ecousp');
        } else if ($action === 'reject') {
            trainer::reject($requestid, $comment);
            $message = get_string('trainers_rejected', 'local_ecousp');
        } else if ($action === 'grant') {
            $email = trim(required_param('email', PARAM_RAW_TRIMMED));
            $users = $email === '' ? [] : $DB->get_records_select(
                'user',
                'deleted = 0 AND ' . $DB->sql_equal('email', ':email', false),
                ['email' => $email],
                'id ASC',
                'id',
                0,
                2
            );
            if (count($users) !== 1) {
                throw new moodle_exception('trainers_grant_notfound', 'local_ecousp', '', s($email));
            }
            trainer::grant((int) reset($users)->id, $comment);
            $message = get_string('trainers_granted', 'local_ecousp');
        } else if ($action === 'revoke') {
            trainer::revoke($userid, $comment);
            $message = get_string('trainers_revoked', 'local_ecousp');
        } else {
            throw new moodle_exception('invalidaction', 'error');
        }
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (moodle_exception $e) {
        redirect($url, $e->getMessage(), null, \core\output\notification::NOTIFY_ERROR);
    }
}

/**
 * Applicant's identity for the templates.
 *
 * @param stdClass $row Request with u_ fields.
 * @return array
 */
function local_ecousp_trainer_person(stdClass $row): array {
    $user = trainer::applicant($row);
    return [
        'name' => fullname($user),
        'email' => s($user->email ?? ''),
        'profileurl' => (new moodle_url('/user/profile.php', ['id' => $user->id]))->out(false),
    ];
}

$pending = [];
foreach (trainer::list_requests(trainer::STATUS_PENDING) as $row) {
    $pending[] = local_ecousp_trainer_person($row) + [
        'id' => (int) $row->id,
        'date' => userdate($row->timecreated, get_string('strftimedate', 'langconfig')),
        'organisation' => s($row->organisation),
        'position' => s($row->position),
        'courseidea' => s($row->courseidea),
        'expertise' => nl2br(s($row->expertise)),
        'motivation' => nl2br(s($row->motivation)),
    ];
}

$trainers = [];
$roleid = trainer::role_id();
if ($roleid) {
    $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
    $users = get_role_users($roleid, $syscontext, false, 'ra.id, u.id, u.email, ' . $namefields, 'u.lastname, u.firstname');
    foreach ($users as $user) {
        $courses = 0;
        foreach (enrol_get_all_users_courses($user->id, true, 'id') as $course) {
            $courses += has_capability('moodle/course:update', context_course::instance($course->id), $user->id) ? 1 : 0;
        }
        $trainers[] = [
            'id' => (int) $user->id,
            'name' => fullname($user),
            'email' => s($user->email),
            'profileurl' => (new moodle_url('/user/profile.php', ['id' => $user->id]))->out(false),
            'courses' => get_string('trainers_courses', 'local_ecousp', $courses),
        ];
    }
}

$decided = [];
foreach ([trainer::STATUS_REJECTED, trainer::STATUS_REVOKED] as $status) {
    foreach (trainer::list_requests($status, 20) as $row) {
        $decided[] = local_ecousp_trainer_person($row) + [
            'status' => get_string('trainers_status_' . $status, 'local_ecousp'),
            'date' => userdate($row->timereviewed, get_string('strftimedate', 'langconfig')),
            'comment' => s($row->reviewcomment),
        ];
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/trainers', [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'haspending' => !empty($pending),
    'pending' => $pending,
    'pendingcount' => count($pending),
    'hastrainers' => !empty($trainers),
    'trainers' => $trainers,
    'hasdecided' => !empty($decided),
    'decided' => $decided,
]);
echo $OUTPUT->footer();
