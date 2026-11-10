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
 * Upgrade steps for theme_ecousp.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the theme.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_theme_ecousp_upgrade($oldversion) {
    if ($oldversion < 2026110801) {
        // Visitors land on the e-COUSP home, not on the dashboard.
        set_config('defaulthomepage', HOMEPAGE_SITE);
        upgrade_plugin_savepoint(true, 2026110801, 'theme', 'ecousp');
    }

    if ($oldversion < 2026111000) {
        // The catalogue link now comes from local_ecousp, in the visitor's language:
        // drop the lines the first versions wrote to the custom menu.
        $lines = preg_split('/\R/', (string) get_config('core', 'custommenuitems'));
        $kept = array_filter($lines, fn($line) => strpos($line, '/local/ecousp/catalogue.php') === false);
        set_config('custommenuitems', implode("\n", $kept));
        upgrade_plugin_savepoint(true, 2026111000, 'theme', 'ecousp');
    }

    return true;
}
