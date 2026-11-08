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
 * Make e-COUSP the site theme and link the catalogue from the main menu.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Runs once when the theme is installed.
 *
 * @return bool
 */
function xmldb_theme_ecousp_install() {
    $menu = trim((string) get_config('core', 'custommenuitems'));
    if (strpos($menu, '/local/ecousp/catalogue.php') === false) {
        $items = "Catalogue|/local/ecousp/catalogue.php||fr\nCourse catalogue|/local/ecousp/catalogue.php||en";
        set_config('custommenuitems', $menu === '' ? $items : $menu . "\n" . $items);
    }
    // The home page template shows its own sections; keep Moodle's lists off the site home.
    set_config('frontpage', '');
    set_config('frontpageloggedin', '');
    // Visitors land on the e-COUSP home, not on the dashboard.
    set_config('defaulthomepage', HOMEPAGE_SITE);
    set_config('theme', 'ecousp');
    theme_reset_all_caches();
    return true;
}
