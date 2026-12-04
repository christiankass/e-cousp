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
 * Payment register: every attempt, its state and the totals collected.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/adminlib.php');

use core_payment\helper;
use paygw_ecousp\transaction;

$filters = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'status' => optional_param('status', '', PARAM_ALPHA),
    'mode' => optional_param('mode', '', PARAM_ALPHA),
];
$page = optional_param('page', 0, PARAM_INT);
$download = optional_param('download', '', PARAM_ALPHA);
$perpage = 50;

$baseurl = new moodle_url('/payment/gateway/ecousp/transactions.php', $filters);
$context = context_system::instance();
require_login(null, false);
require_capability('paygw/ecousp:viewtransactions', $context);
// Payment managers may not be site administrators, so the page works outside the admin tree too.
if (has_capability('moodle/site:config', $context)) {
    admin_externalpage_setup('paygw_ecousp_transactions', '', $filters);
} else {
    $PAGE->set_context($context);
    $PAGE->set_url($baseurl);
    $PAGE->set_pagelayout('admin');
    $PAGE->set_title(get_string('transactions', 'paygw_ecousp'));
    $PAGE->set_heading(get_string('transactions', 'paygw_ecousp'));
}
$PAGE->add_body_class('paygw-ecousp-page');

$where = ['1 = 1'];
$params = [];
if ($filters['q'] !== '') {
    $like = '%' . $DB->sql_like_escape($filters['q']) . '%';
    $where[] = '(' . $DB->sql_like('t.reference', ':q1', false, false) . ' OR '
        . $DB->sql_like('t.description', ':q2', false, false) . ' OR '
        . $DB->sql_like('u.email', ':q3', false, false) . ' OR '
        . $DB->sql_like($DB->sql_concat('u.firstname', "' '", 'u.lastname'), ':q4', false, false) . ')';
    $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
}
if (in_array($filters['status'], ['pending', 'success', 'failed', 'cancelled'], true)) {
    $where[] = 't.status = :status';
    $params['status'] = $filters['status'];
}
[$testsql, $testparams] = $DB->get_in_or_equal(transaction::TEST_PROVIDERS, SQL_PARAMS_NAMED, 'testprov');
if ($filters['mode'] === 'test') {
    $where[] = "t.provider $testsql";
    $params += $testparams;
} else if ($filters['mode'] === 'live') {
    [$livesql, $liveparams] = $DB->get_in_or_equal(transaction::TEST_PROVIDERS, SQL_PARAMS_NAMED, 'liveprov', false);
    $where[] = "t.provider $livesql";
    $params += $liveparams;
}
$where = implode(' AND ', $where);
$userfields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
$from = '{' . transaction::TABLE . '} t JOIN {user} u ON u.id = t.userid';
$sql = "SELECT t.*, u.email, $userfields FROM $from WHERE $where ORDER BY t.timecreated DESC, t.id DESC";

$row = function (stdClass $record): array {
    return [
        'date' => userdate($record->timecreated, get_string('strftimedatetimeshort', 'langconfig')),
        'reference' => $record->reference,
        'payer' => fullname($record),
        'email' => $record->email,
        'description' => format_string((string) $record->description),
        'method' => get_string('method_' . $record->method, 'paygw_ecousp'),
        'amount' => helper::get_cost_as_string((float) $record->amount, $record->currency),
        'status' => get_string('status_' . $record->status, 'paygw_ecousp'),
        'mode' => get_string(
            in_array($record->provider, transaction::TEST_PROVIDERS, true) ? 'mode_test' : 'mode_live',
            'paygw_ecousp'
        ),
        'providerref' => (string) $record->providerref,
    ];
};

if ($download !== '') {
    $columns = [];
    foreach (['date', 'reference', 'payer', 'email', 'description', 'method', 'amount', 'status', 'mode', 'providerref'] as $key) {
        $columns[$key] = get_string('col_' . $key, 'paygw_ecousp');
    }
    $records = $DB->get_recordset_sql($sql, $params);
    \core\dataformat::download_data('paiements-ecousp-' . date('Ymd'), $download, $columns, $records, $row);
    $records->close();
    die();
}

$total = $DB->count_records_sql("SELECT COUNT(1) FROM $from WHERE $where", $params);
$rows = [];
foreach ($DB->get_records_sql($sql, $params, $page * $perpage, $perpage) as $record) {
    $rows[] = $row($record) + ['statuskey' => $record->status,
        'istest' => in_array($record->provider, transaction::TEST_PROVIDERS, true),
        'receipturl' => (new moodle_url('/payment/gateway/ecousp/receipt.php', ['ref' => $record->reference]))->out(false)];
}

// Totals of successful payments, by currency and mode.
$totals = [];
$sums = [];
$records = $DB->get_recordset_sql("SELECT t.currency, t.provider, COUNT(1) AS payments, SUM(t.amount) AS amount
                                     FROM {" . transaction::TABLE . "} t
                                    WHERE t.status = 'success'
                                 GROUP BY t.currency, t.provider");
foreach ($records as $record) {
    $istest = in_array($record->provider, transaction::TEST_PROVIDERS, true) ? 1 : 0;
    $key = $istest . $record->currency;
    $sums[$key] = $sums[$key] ?? (object) ['currency' => $record->currency, 'istest' => $istest, 'payments' => 0, 'amount' => 0];
    $sums[$key]->payments += (int) $record->payments;
    $sums[$key]->amount += (float) $record->amount;
}
$records->close();
ksort($sums);
foreach ($sums as $sum) {
    $totals[] = [
        'amount' => helper::get_cost_as_string((float) $sum->amount, $sum->currency),
        'label' => get_string($sum->istest ? 'totals_test' : 'totals_live', 'paygw_ecousp', $sum->payments),
        'istest' => (bool) $sum->istest,
    ];
}
$counts = $DB->get_records_sql_menu("SELECT status, COUNT(1) FROM {" . transaction::TABLE . "} GROUP BY status");

$statuses = [['value' => '', 'label' => get_string('filter_allstatuses', 'paygw_ecousp'), 'selected' => $filters['status'] === '']];
foreach (['success', 'pending', 'failed', 'cancelled'] as $status) {
    $statuses[] = ['value' => $status, 'selected' => $filters['status'] === $status,
        'label' => get_string('status_' . $status, 'paygw_ecousp') . ' (' . ($counts[$status] ?? 0) . ')'];
}
$modes = [];
foreach (['' => 'filter_allmodes', 'live' => 'mode_live', 'test' => 'mode_test'] as $value => $label) {
    $modes[] = ['value' => $value, 'label' => get_string($label, 'paygw_ecousp'), 'selected' => $filters['mode'] === $value];
}

$data = [
    'actionurl' => (new moodle_url('/payment/gateway/ecousp/transactions.php'))->out(false),
    'q' => $filters['q'],
    'statuses' => $statuses,
    'modes' => $modes,
    'hastotals' => !empty($totals),
    'totals' => $totals,
    'hasrows' => !empty($rows),
    'rows' => $rows,
    'count' => get_string('transactions_count', 'paygw_ecousp', $total),
    'csvurl' => (new moodle_url($baseurl, ['download' => 'csv']))->out(false),
    'xlsxurl' => (new moodle_url($baseurl, ['download' => 'excel']))->out(false),
    'accountsurl' => (new moodle_url('/payment/accounts.php'))->out(false),
    'paging' => $OUTPUT->paging_bar($total, $page, $perpage, $baseurl),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('paygw_ecousp/transactions', $data);
echo $OUTPUT->footer();
