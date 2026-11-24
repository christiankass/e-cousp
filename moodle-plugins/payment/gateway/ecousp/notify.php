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
 * Notification URL called by CinetPay when the state of a payment changes.
 *
 * The notification only tells which payment changed: its state is always read again
 * from the CinetPay API before anything is delivered.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Called by CinetPay, not by a user.
define('NO_MOODLE_COOKIES', true);
require_once(__DIR__ . '/../../../config.php');

use paygw_ecousp\transaction;

$reference = optional_param('cpm_trans_id', '', PARAM_ALPHANUMEXT);
$tx = $reference !== '' ? transaction::get_by_reference($reference) : null;
if ($tx && $tx->get('provider') === 'cinetpay') {
    $provider = $tx->get_provider_instance();
    $token = (string) ($_SERVER['HTTP_X_TOKEN'] ?? '');
    if (!$provider->verify_token($_POST, $token)) {
        debugging('paygw_ecousp: notification without a valid x-token for ' . $reference, DEBUG_DEVELOPER);
    }
    $tx->refresh();
}
// CinetPay checks this URL with a GET request when the site is configured.
echo 'OK';
