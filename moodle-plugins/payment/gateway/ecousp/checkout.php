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
 * Checkout: the learner chooses mobile money or a card and confirms the payment.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../config.php');

use paygw_ecousp\gateway;
use paygw_ecousp\output\checkout_page;
use paygw_ecousp\transaction;

$component = required_param('component', PARAM_COMPONENT);
$paymentarea = required_param('paymentarea', PARAM_AREA);
$itemid = required_param('itemid', PARAM_INT);
$description = optional_param('description', '', PARAM_TEXT);

$params = ['component' => $component, 'paymentarea' => $paymentarea, 'itemid' => $itemid, 'description' => $description];
$url = new moodle_url('/payment/gateway/ecousp/checkout.php', $params);
$PAGE->set_url($url);
require_login(null, false);
gateway::setup_page($PAGE, get_string('checkout_title', 'paygw_ecousp'));

if (isguestuser()) {
    redirect(get_login_url());
}
if (!gateway::is_available_for($component, $paymentarea, $itemid)) {
    throw new moodle_exception('errorunavailable', 'paygw_ecousp');
}

$page = new checkout_page($component, $paymentarea, $itemid, $description);
$errors = [];
$method = optional_param('method', '', PARAM_ALPHA);
$phone = optional_param('phone', '', PARAM_RAW_TRIMMED);

if (data_submitted() && confirm_sesskey()) {
    if (!in_array($method, $page->get_methods(), true)) {
        $errors['method'] = get_string('errormethod', 'paygw_ecousp');
    }
    $normalised = null;
    if (in_array($method, gateway::MOBILE_METHODS, true)) {
        $normalised = transaction::normalise_phone($phone);
        if ($normalised === null) {
            $errors['phone'] = get_string('errorphone', 'paygw_ecousp');
        }
    }
    if (!$errors) {
        $tx = null;
        try {
            $tx = transaction::create_for(
                $component,
                $paymentarea,
                $itemid,
                (int) $USER->id,
                $method,
                $normalised,
                $page->get_title()
            );
            $next = $tx->get_provider_instance()->start($tx);
        } catch (moodle_exception $e) {
            if ($tx) {
                $tx->apply_result(['status' => 'failed', 'message' => $e->getMessage()]);
            }
            $errors['form'] = $e->getMessage();
        }
        if (!$errors) {
            redirect($next);
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('paygw_ecousp/checkout', $page->export($method, $phone, $errors));
echo $OUTPUT->footer();
