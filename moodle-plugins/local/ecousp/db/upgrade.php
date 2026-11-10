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
 * Upgrade steps for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_ecousp.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_ecousp_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026111001) {
        // Visitors could only log in: open account creation with e-mail confirmation.
        \local_ecousp\signup::enable();
        upgrade_plugin_savepoint(true, 2026111001, 'local', 'ecousp');
    }

    if ($oldversion < 2026111100) {
        // Profile fields, provincial cohorts and their first fill. The province is optional:
        // the platform also serves learners outside the DRC (it was required in early test builds).
        \local_ecousp\profile::create_fields();
        \local_ecousp\profile::make_province_optional();
        \local_ecousp\cohorts::create_cohorts();
        \local_ecousp\cohorts::sync_all();

        // Provincial coordinators now work at system level, on the province of their profile.
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'ecousp_provcoordinator']);
        if ($roleid) {
            $levels = get_role_contextlevels($roleid);
            if (!in_array(CONTEXT_SYSTEM, $levels)) {
                set_role_contextlevels($roleid, array_merge($levels, [CONTEXT_SYSTEM]));
            }
        }

        upgrade_plugin_savepoint(true, 2026111100, 'local', 'ecousp');
    }

    if ($oldversion < 2026111101) {
        // The province menu selected Kinshasa by default: add a "none" choice at the top.
        \local_ecousp\profile::add_province_none_option();
        upgrade_plugin_savepoint(true, 2026111101, 'local', 'ecousp');
    }

    if ($oldversion < 2026111102) {
        // Shorter sign-up form: e-mail as sign-in name, organisation and service asked later.
        \local_ecousp\signup::enable();
        \local_ecousp\profile::shorten_signup();
        upgrade_plugin_savepoint(true, 2026111102, 'local', 'ecousp');
    }

    if ($oldversion < 2026111103) {
        // Sign-up asks only e-mail and password: names, country and province are asked at first login.
        \local_ecousp\profile::shorten_signup();
        upgrade_plugin_savepoint(true, 2026111103, 'local', 'ecousp');
    }

    return true;
}
