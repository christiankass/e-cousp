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
 * Certificate register: search, download, revoke and restore certificates.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use local_ecousp\certificate;

$search = optional_param('q', '', PARAM_TEXT);
$page = optional_param('page', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$perpage = 50;

admin_externalpage_setup('local_ecousp_certificates', '', ['q' => $search]);
$context = context_system::instance();
require_capability('local/ecousp:managecertificates', $context);
$baseurl = new moodle_url('/local/ecousp/certificates.php', ['q' => $search, 'page' => $page]);

if ($action !== '' && confirm_sesskey()) {
    $id = required_param('id', PARAM_INT);
    $DB->get_record(certificate::TABLE, ['id' => $id], 'id', MUST_EXIST);
    if ($action === 'revoke') {
        $reason = trim(optional_param('reason', '', PARAM_TEXT));
        if ($reason === '') {
            redirect(
                $baseurl,
                get_string('certificates_reasonrequired', 'local_ecousp'),
                null,
                \core\output\notification::NOTIFY_ERROR
            );
        }
        certificate::revoke($id, $reason);
        redirect($baseurl, get_string('certificates_revoked', 'local_ecousp'), null, \core\output\notification::NOTIFY_SUCCESS);
    } else if ($action === 'restore') {
        certificate::restore($id);
        redirect($baseurl, get_string('certificates_restored', 'local_ecousp'), null, \core\output\notification::NOTIFY_SUCCESS);
    }
}

$where = '1 = 1';
$params = [];
if ($search !== '') {
    $where = '(' . $DB->sql_like('fullname', ':q1', false, false) . ' OR ' . $DB->sql_like('coursename', ':q2', false, false)
        . ' OR ' . $DB->sql_like('code', ':q3', false, false) . ')';
    $like = '%' . $DB->sql_like_escape($search) . '%';
    $params = ['q1' => $like, 'q2' => $like, 'q3' => $like];
}
$total = $DB->count_records_select(certificate::TABLE, $where, $params);
$records = $DB->get_records_select(
    certificate::TABLE,
    $where,
    $params,
    'timecreated DESC, id DESC',
    '*',
    $page * $perpage,
    $perpage
);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('certificates_register', 'local_ecousp'));
echo html_writer::tag('p', get_string(
    'certificates_intro',
    'local_ecousp',
    html_writer::link(certificate::verify_url(), certificate::verify_url()->out(false))
), ['class' => 'ecousp-lead']);

echo html_writer::start_tag('form', ['method' => 'get', 'class' => 'form-inline mb-3', 'role' => 'search']);
echo html_writer::label(get_string('search'), 'ecousp-cert-search', false, ['class' => 'sr-only']);
echo html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'id' => 'ecousp-cert-search', 'value' => $search,
    'class' => 'form-control mr-2', 'placeholder' => get_string('certificates_search', 'local_ecousp')]);
echo html_writer::tag('button', get_string('search'), ['type' => 'submit', 'class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');

if (!$records) {
    echo $OUTPUT->notification(get_string('certificates_none', 'local_ecousp'), 'info', false);
} else {
    $table = new html_table();
    $table->head = [
        get_string('verify_number', 'local_ecousp'),
        get_string('verify_holder', 'local_ecousp'),
        get_string('verify_course', 'local_ecousp'),
        get_string('verify_date', 'local_ecousp'),
        get_string('status'),
        get_string('actions'),
    ];
    $table->attributes['class'] = 'generaltable ecousp-cert-table';
    foreach ($records as $cert) {
        $actions = [
            html_writer::link(certificate::download_url($cert->code), get_string('certificate_download', 'local_ecousp')),
            html_writer::link(certificate::verify_url($cert->code), get_string('myspace_certificate_verify', 'local_ecousp')),
        ];
        $actionurl = new moodle_url('/local/ecousp/certificates.php', ['q' => $search, 'page' => $page, 'id' => $cert->id,
            'sesskey' => sesskey()]);
        if ($cert->timerevoked) {
            $status = html_writer::tag(
                'span',
                get_string('certificates_status_revoked', 'local_ecousp'),
                ['class' => 'badge badge-danger', 'title' => s($cert->revokedreason)]
            );
            $actions[] = html_writer::link(
                new moodle_url($actionurl, ['action' => 'restore']),
                get_string('certificates_restore', 'local_ecousp')
            );
        } else {
            $status = html_writer::tag(
                'span',
                get_string('certificates_status_valid', 'local_ecousp'),
                ['class' => 'badge badge-success']
            );
            $pageurl = (new moodle_url('/local/ecousp/certificates.php'))->out(false);
            $form = html_writer::start_tag('form', ['method' => 'post', 'action' => $pageurl, 'class' => 'ecousp-cert-revoke']);
            $hidden = ['q' => $search, 'page' => $page, 'id' => $cert->id, 'sesskey' => sesskey(), 'action' => 'revoke'];
            foreach ($hidden as $n => $v) {
                $form .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => $n, 'value' => $v]);
            }
            $form .= html_writer::label(
                get_string('certificates_reason', 'local_ecousp'),
                'reason' . $cert->id,
                false,
                ['class' => 'sr-only']
            );
            $form .= html_writer::empty_tag('input', ['type' => 'text', 'name' => 'reason', 'id' => 'reason' . $cert->id,
                'class' => 'form-control form-control-sm', 'required' => 'required',
                'placeholder' => get_string('certificates_reason', 'local_ecousp')]);
            $form .= html_writer::tag(
                'button',
                get_string('certificates_revoke', 'local_ecousp'),
                ['type' => 'submit', 'class' => 'btn btn-sm btn-outline-danger']
            );
            $form .= html_writer::end_tag('form');
            $actions[] = $form;
        }
        $table->data[] = [
            html_writer::tag('code', $cert->code),
            s($cert->fullname),
            s($cert->coursename),
            userdate($cert->timecompleted, get_string('strftimedate', 'langconfig')),
            $status,
            implode(' ', $actions),
        ];
    }
    echo html_writer::tag('p', get_string('certificates_count', 'local_ecousp', $total));
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($total, $page, $perpage, new moodle_url('/local/ecousp/certificates.php', ['q' => $search]));
}

echo $OUTPUT->footer();
