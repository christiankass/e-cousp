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
 * Hook callbacks of local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {
    /**
     * Main menu: "Catalogue" for everyone, "My space" for logged-in users and "Dashboards"
     * for the people allowed to see them.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        if (during_initial_install()) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('catalogue_menu', 'local_ecousp'),
            new \moodle_url('/local/ecousp/catalogue.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_ecousp_catalogue',
            new \pix_icon('i/course', '')
        );
        if (!isloggedin() || isguestuser()) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('myspace', 'local_ecousp'),
            new \moodle_url('/local/ecousp/espace.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_ecousp_myspace',
            new \pix_icon('i/dashboard', '')
        );
        if (!dashboard::can_view_any()) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('dashboards_menu', 'local_ecousp'),
            new \moodle_url('/local/ecousp/dashboard.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_ecousp_dashboards',
            new \pix_icon('i/report', '')
        );
    }

    /**
     * Every page: notice when a new account opens the profile form for the first time, and
     * add the link preview tags (WhatsApp, Facebook, LinkedIn...).
     *
     * @param \core\hook\output\before_standard_head_html_generation $hook
     */
    public static function before_standard_head_html(\core\hook\output\before_standard_head_html_generation $hook): void {
        global $PAGE;
        if (during_initial_install()) {
            return;
        }
        signup::mark_profile_setup();
        $hook->add_html(share_preview::html($PAGE));
    }
}
