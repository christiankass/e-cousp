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

namespace paygw_ecousp\provider;

use paygw_ecousp\transaction;

/**
 * Test mode: the payer confirms or refuses the payment on a simulated operator screen.
 *
 * No money moves. Used for demonstrations and training until the COUSP has signed a
 * contract with a provider.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class simulation extends base {
    /**
     * Short name stored with each transaction.
     *
     * @return string
     */
    public function get_name(): string {
        return 'simulation';
    }

    /**
     * Always a test.
     *
     * @return bool
     */
    public function is_test(): bool {
        return true;
    }

    /**
     * The payer goes to the simulated operator screen.
     *
     * @param transaction $tx
     * @return \moodle_url
     */
    public function start(transaction $tx): \moodle_url {
        return new \moodle_url('/payment/gateway/ecousp/simulate.php', ['ref' => $tx->get('reference')]);
    }

    /**
     * The simulation answers on its own screen, so the state is the stored one.
     *
     * @param transaction $tx
     * @return array
     */
    public function check(transaction $tx): array {
        return ['status' => $tx->get('status') === transaction::STATUS_SUCCESS ? self::SUCCESS
            : ($tx->is_final() ? self::FAILED : self::PENDING), 'providerref' => $tx->get('providerref'), 'message' => ''];
    }
}
