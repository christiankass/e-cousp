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
 * Post-install steps for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Create the reference provinces, the COUSP roles, profile fields and provincial cohorts,
 * and open self-registration.
 *
 * @return bool
 */
function xmldb_local_ecousp_install() {
    // Capabilities of this plugin must exist before roles can receive them.
    update_capabilities('local_ecousp');

    \local_ecousp\setup::create_provinces();
    \local_ecousp\setup::create_roles();
    \local_ecousp\profile::create_fields();
    \local_ecousp\cohorts::create_cohorts();
    \local_ecousp\signup::enable();
    return true;
}
