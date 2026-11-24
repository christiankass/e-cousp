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
 * Printable receipt of a payment.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use paygw_ecousp\gateway;
use paygw_ecousp\transaction;

$reference = required_param('ref', PARAM_ALPHANUMEXT);
$url = new moodle_url('/payment/gateway/ecousp/receipt.php', ['ref' => $reference]);
$PAGE->set_url($url);
require_login(null, false);
gateway::setup_page($PAGE, get_string('checkout_title', 'paygw_ecousp'));

$tx = transaction::get_by_reference($reference);
if (!$tx || !$tx->can_view((int) $USER->id)) {
    throw new moodle_exception('errortransaction', 'paygw_ecousp');
}
$payer = core_user::get_user($tx->get('userid'), '*', MUST_EXIST);
$PAGE->set_title(get_string('receipt_title', 'paygw_ecousp', $tx->get('reference')));

$data = $tx->export() + [
    'payer' => fullname($payer),
    'payeremail' => $payer->email,
    'issuer' => get_config('local_ecousp', 'certissuer') ?: format_string($SITE->fullname),
    'site' => format_string($SITE->fullname),
    'printed' => userdate(time(), get_string('strftimedatetimeshort', 'langconfig')),
    'logo' => $OUTPUT->get_logo_url(null, 120) ? $OUTPUT->get_logo_url(null, 120)->out(false) : false,
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('paygw_ecousp/receipt', $data);
echo $OUTPUT->footer();
