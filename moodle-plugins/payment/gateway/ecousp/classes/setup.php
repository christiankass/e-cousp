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

namespace paygw_ecousp;

use core_payment\account;
use core_payment\account_gateway;

/**
 * Turns on what paid courses need: the gateway, the "Enrolment on payment" method and a
 * payment account in test mode.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string idnumber of the account created for the COUSP. */
    public const ACCOUNT_IDNUMBER = 'ecousp';

    /**
     * Enables the gateway and enrolment on payment, and creates the COUSP account if missing.
     *
     * Safe to run several times.
     *
     * @return account The COUSP payment account.
     */
    public static function configure(): account {
        global $CFG;
        $order = !empty($CFG->paygw_plugins_sortorder) ? explode(',', $CFG->paygw_plugins_sortorder) : [];
        if (!in_array('ecousp', $order, true)) {
            array_unshift($order, 'ecousp');
            set_config('paygw_plugins_sortorder', implode(',', $order));
        }
        \core\plugininfo\enrol::enable_plugin('fee', 1);
        return self::default_account();
    }

    /**
     * The COUSP payment account, created in test mode when it does not exist.
     *
     * @return account
     */
    public static function default_account(): account {
        $existing = account::get_records(['idnumber' => self::ACCOUNT_IDNUMBER, 'archived' => 0]);
        if ($existing) {
            return reset($existing);
        }
        $account = new account(0, (object) [
            'name' => get_string('defaultaccount', 'paygw_ecousp'),
            'idnumber' => self::ACCOUNT_IDNUMBER,
            'contextid' => \context_system::instance()->id,
            'enabled' => 1,
        ]);
        $account->create();
        $methods = array_fill_keys(gateway::METHODS, 1);
        (new account_gateway(0, (object) [
            'accountid' => $account->get('id'),
            'gateway' => 'ecousp',
            'enabled' => 1,
            'config' => json_encode(['provider' => 'simulation', 'methods' => $methods]),
        ]))->create();
        return $account;
    }
}
