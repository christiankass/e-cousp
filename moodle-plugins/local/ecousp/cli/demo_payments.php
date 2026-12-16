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
 * Demonstration prices and test payments, to try the payment screens.
 *
 * Sets a price on the paid and mixed demonstration courses and, unless --prices-only is
 * given, records a few test-mode payments of demonstration learners (some paid, one
 * refused, one pending). Never run on production. Run cli/demo.php and
 * cli/demo_learners.php first; paygw_ecousp must be installed.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'allow-public-site' => false, 'prices-only' => false],
    ['h' => 'help']
);
if ($options['help'] || $unrecognised) {
    echo "Sets demonstration prices and records test payments.\n"
        . "Usage: php local/ecousp/cli/demo_payments.php [--prices-only]\n";
    exit($options['help'] ? 0 : 1);
}
if (!class_exists('\paygw_ecousp\setup')) {
    cli_error('The payment gateway paygw_ecousp is not installed.');
}

// Demonstration data (fictitious people, known passwords) never goes on a public site.
\local_ecousp\setup::require_local_site(!empty($options['allow-public-site']));
\core\session\manager::set_user(get_admin());
\paygw_ecousp\setup::configure();

// Shortname => [price, currency]. Paid courses in dollars and in Congolese francs.
$prices = [
    'DEMO-LOG' => [25, 'USD'],
    'DEMO-CREC' => [50000, 'CDF'],
    'DEMO-DHIS2' => [15, 'USD'],
];
$fees = [];
foreach ($prices as $shortname => [$cost, $currency]) {
    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if (!$course) {
        mtrace("- $shortname not found, run cli/demo.php first");
        continue;
    }
    $meta = \local_ecousp\review_manager::get_meta($course->id);
    \local_ecousp\pricing::apply($course->id, $meta->accesstype, $cost, $currency);
    $fees[$shortname] = \local_ecousp\pricing::get_fee($course->id);
    mtrace("+ $shortname: " . \local_ecousp\pricing::get_price_label($course->id));
}

if ($options['prices-only'] || !$fees) {
    exit(0);
}

// Learner number => [course, method, outcome].
$payments = [
    5 => ['DEMO-LOG', 'mpesa', 'success'],
    6 => ['DEMO-LOG', 'orange', 'success'],
    7 => ['DEMO-LOG', 'card', 'success'],
    8 => ['DEMO-CREC', 'airtel', 'success'],
    9 => ['DEMO-CREC', 'mpesa', 'failed'],
    10 => ['DEMO-DHIS2', 'orange', 'success'],
    11 => ['DEMO-DHIS2', 'airtel', 'pending'],
    12 => ['DEMO-LOG', 'card', 'cancelled'],
];
$count = 0;
foreach ($payments as $number => [$shortname, $method, $outcome]) {
    $user = $DB->get_record('user', ['username' => sprintf('apprenant.demo%03d', $number), 'deleted' => 0]);
    if (!$user || empty($fees[$shortname])) {
        continue;
    }
    $fee = $fees[$shortname];
    $already = $DB->record_exists('paygw_ecousp_tx', ['userid' => $user->id, 'itemid' => $fee->id]);
    if ($already) {
        continue;
    }
    $phone = $method === 'card' ? null : '2438' . str_pad((string) (11000000 + $number * 7919), 8, '0', STR_PAD_LEFT);
    $course = get_course($fee->courseid);
    $tx = \paygw_ecousp\transaction::create_for(
        'enrol_fee',
        'fee',
        (int) $fee->id,
        (int) $user->id,
        $method,
        $phone,
        format_string($course->fullname)
    );
    if ($outcome !== 'pending') {
        $tx->apply_result([
            'status' => $outcome,
            'providerref' => $outcome === 'success' ? 'SIM-' . strtoupper(random_string(8)) : null,
            'message' => $outcome === 'failed' ? get_string('simulate_declined', 'paygw_ecousp') : '',
        ]);
    }
    $count++;
}
mtrace("$count test payment(s) recorded.");
