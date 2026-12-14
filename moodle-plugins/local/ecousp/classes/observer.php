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
 * Event observers of local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * Keep the provincial cohort in line with the profile after sign-up, creation or profile edit.
     *
     * @param \core\event\base $event user_created or user_updated
     */
    public static function user_changed(\core\event\base $event): void {
        $userid = (int) $event->relateduserid;
        cohorts::sync_user($userid);
        // The coordinator's province follows the profile only when an administrator
        // creates or edits the account, never when people edit their own profile.
        $actorid = (int) $event->userid;
        if ($actorid && $actorid !== $userid && has_capability('moodle/user:update', \context_system::instance(), $actorid)) {
            profile::assign_coordinator_province($userid);
        }
    }

    /**
     * A role given for the whole site (provincial coordinator): take the province of the profile.
     *
     * @param \core\event\role_assigned $event
     */
    public static function role_assigned(\core\event\role_assigned $event): void {
        if ((int) $event->contextlevel === CONTEXT_SYSTEM) {
            profile::assign_coordinator_province((int) $event->relateduserid);
        }
    }

    /**
     * Issue the completion certificate as soon as Moodle marks the course completed.
     *
     * @param \core\event\course_completed $event
     */
    public static function course_completed(\core\event\course_completed $event): void {
        certificate::issue((int) $event->relateduserid, (int) $event->courseid);
    }
}
