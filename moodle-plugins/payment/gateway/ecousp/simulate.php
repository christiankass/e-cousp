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
 * Test mode: simulated operator screen where the payer accepts or refuses the payment.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use paygw_ecousp\gateway;
use paygw_ecousp\provider\base as provider;
use paygw_ecousp\transaction;

$reference = required_param('ref', PARAM_ALPHANUMEXT);
$url = new moodle_url('/payment/gateway/ecousp/simulate.php', ['ref' => $reference]);
$PAGE->set_url($url);
require_login(null, false);
gateway::setup_page($PAGE, get_string('simulate_title', 'paygw_ecousp'));

$tx = transaction::get_by_reference($reference);
if (!$tx || (int) $tx->get('userid') !== (int) $USER->id || !$tx->is_simulation()) {
    throw new moodle_exception('errortransaction', 'paygw_ecousp');
}
$returnurl = new moodle_url('/payment/gateway/ecousp/return.php', ['ref' => $reference]);
if ($tx->is_final()) {
    redirect($returnurl);
}

$action = optional_param('action', '', PARAM_ALPHA);
if ($action !== '' && confirm_sesskey()) {
    $results = [
        'approve' => ['status' => provider::SUCCESS, 'providerref' => 'SIM-' . strtoupper(random_string(8))],
        'decline' => ['status' => provider::FAILED, 'message' => get_string('simulate_declined', 'paygw_ecousp')],
        'cancel' => ['status' => transaction::STATUS_CANCELLED, 'message' => get_string('status_cancelled', 'paygw_ecousp')],
    ];
    if (isset($results[$action])) {
        $tx->apply_result($results[$action]);
    }
    redirect($returnurl);
}

$data = $tx->export() + [
    'actionurl' => $url->out(false),
    'sesskey' => sesskey(),
    'ismobile' => in_array($tx->get('method'), gateway::MOBILE_METHODS, true),
    'email' => $USER->email,
];
echo $OUTPUT->header();
echo $OUTPUT->render_from_template('paygw_ecousp/simulate', $data);
echo $OUTPUT->footer();
