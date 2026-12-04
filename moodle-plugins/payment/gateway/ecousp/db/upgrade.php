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
 * Upgrade of paygw_ecousp.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade paygw_ecousp.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_paygw_ecousp_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026120400) {
        // CinetPay is replaced by PawaPay: accounts set to CinetPay go back to the test mode
        // and lose the CinetPay keys. Real payments were never enabled with it.
        foreach ($DB->get_records('payment_gateways', ['gateway' => 'ecousp']) as $record) {
            $config = json_decode((string) $record->config, true) ?: [];
            $keys = array_intersect_key($config, array_flip(['cinetpayapikey', 'cinetpaysiteid', 'cinetpaysecret']));
            if (!$keys && ($config['provider'] ?? '') !== 'cinetpay') {
                continue;
            }
            if (($config['provider'] ?? '') === 'cinetpay') {
                $config['provider'] = 'simulation';
            }
            unset($config['cinetpayapikey'], $config['cinetpaysiteid'], $config['cinetpaysecret']);
            $DB->set_field('payment_gateways', 'config', json_encode($config), ['id' => $record->id]);
        }
        upgrade_plugin_savepoint(true, 2026120400, 'paygw', 'ecousp');
    }

    return true;
}
