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

namespace paygw_ecousp\task;

use paygw_ecousp\transaction;

/**
 * Asks the provider again about pending payments, in case a notification was lost, and
 * closes the ones abandoned for more than a day.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class check_pending extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_checkpending', 'paygw_ecousp');
    }

    /**
     * Runs the task.
     */
    public function execute() {
        // Leave the payer a few minutes to confirm on the phone before asking.
        $pending = transaction::get_records_select(
            'status = ? AND timecreated < ?',
            [transaction::STATUS_PENDING, time() - 5 * MINSECS],
            'timecreated',
            '*',
            0,
            200
        );
        foreach ($pending as $tx) {
            $tx = $tx->refresh();
            mtrace('  ' . $tx->get('reference') . ': ' . $tx->get('status'));
        }
    }
}
