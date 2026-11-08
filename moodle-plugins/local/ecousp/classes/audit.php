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

namespace local_ecousp;

/**
 * Append-only audit log for sensitive workflow and financial actions.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class audit {
    /**
     * Record an action performed by the current user.
     *
     * @param string $area workflow, payment, coupon...
     * @param string $action
     * @param int $objectid Course, order or coupon id.
     * @param string $info Short human-readable detail. Never put card data here.
     * @return int Audit record id.
     */
    public static function log(string $area, string $action, int $objectid, string $info = ''): int {
        global $DB, $USER;
        return $DB->insert_record('local_ecousp_audit', (object) [
            'area' => $area,
            'action' => $action,
            'objectid' => $objectid,
            'userid' => $USER->id ?? 0,
            'info' => $info,
            'timecreated' => time(),
        ]);
    }
}
