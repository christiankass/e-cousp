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
 * Outcome of a payment, where the payer lands after the provider.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use core_payment\helper;
use paygw_ecousp\gateway;
use paygw_ecousp\transaction;

$reference = required_param('ref', PARAM_ALPHANUMEXT);
$url = new moodle_url('/payment/gateway/ecousp/return.php', ['ref' => $reference]);
$PAGE->set_url($url);
require_login(null, false);
gateway::setup_page($PAGE, get_string('checkout_title', 'paygw_ecousp'));

$tx = transaction::get_by_reference($reference);
if (!$tx || !$tx->can_view((int) $USER->id)) {
    throw new moodle_exception('errortransaction', 'paygw_ecousp');
}
$tx = $tx->refresh();

$data = $tx->export();
$status = $tx->get('status');
$PAGE->set_title(get_string('result_' . $status, 'paygw_ecousp'));

$data += [
    'heading' => get_string('result_' . $status, 'paygw_ecousp'),
    'lead' => get_string('result_' . $status . '_lead', 'paygw_ecousp', $data),
    'isfailed' => in_array($status, [transaction::STATUS_FAILED, transaction::STATUS_CANCELLED], true),
    'message' => $status === transaction::STATUS_FAILED ? s((string) $tx->get('message')) : false,
    'refreshurl' => $url->out(false),
    'successurl' => helper::get_success_url($tx->get('component'), $tx->get('paymentarea'), $tx->get('itemid'))->out(false),
    'retryurl' => gateway::checkout_url(
        $tx->get('component'),
        $tx->get('paymentarea'),
        $tx->get('itemid'),
        (string) $tx->get('description')
    )->out(false),
    'historyurl' => \core_component::get_component_directory('local_ecousp')
        ? (new moodle_url('/local/ecousp/espace.php', null, 'ecousp-payments'))->out(false) : false,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('paygw_ecousp/result', $data);
echo $OUTPUT->footer();
