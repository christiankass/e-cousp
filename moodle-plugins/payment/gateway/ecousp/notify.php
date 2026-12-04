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
 * Callback URL called by PawaPay when a payment reaches its final state.
 *
 * The callback only tells which payment changed: its state is always read again from
 * the PawaPay API before anything is delivered, so a forged callback validates nothing.
 * Set this URL in the PawaPay dashboard (deposits callback URL).
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- Called by PawaPay, not by a user.
define('NO_MOODLE_COOKIES', true);
require_once(__DIR__ . '/../../../config.php');

use paygw_ecousp\transaction;

$body = json_decode((string) file_get_contents('php://input'), true);
$depositid = is_array($body) ? clean_param((string) ($body['depositId'] ?? ''), PARAM_ALPHANUMEXT) : '';
if ($depositid !== '') {
    // While a payment is pending, its provider reference is the PawaPay deposit id.
    $tx = transaction::get_record(['providerref' => $depositid, 'status' => transaction::STATUS_PENDING]);
    if ($tx && in_array($tx->get('provider'), ['pawapay', 'pawapaysandbox'], true)) {
        $tx->refresh();
    }
}
// PawaPay counts the callback as delivered on HTTP 200, and retries otherwise.
echo 'OK';
