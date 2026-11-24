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

namespace local_ecousp\task;

/**
 * Hourly catch-up of the completion certificates.
 *
 * Course completion is often computed by the cron (activities, dates, grades), and
 * completions can be imported: this task issues the certificates the event observer missed.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class issue_certificates extends \core\task\scheduled_task {
    /**
     * Task name shown to administrators.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_issuecertificates', 'local_ecousp');
    }

    /**
     * Issue the missing certificates.
     */
    public function execute() {
        $count = \local_ecousp\certificate::issue_missing();
        mtrace("Completion certificates: {$count} issued.");
    }
}
