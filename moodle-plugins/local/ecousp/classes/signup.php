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
 * Self-registration of learners: account creation with e-mail confirmation.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class signup {
    /**
     * Turn on account creation by e-mail (Moodle "auth_email"), unless an administrator
     * already chose another self-registration method.
     */
    public static function enable(): void {
        global $CFG;
        $enabled = array_filter(explode(',', (string) ($CFG->auth ?? '')));
        if (!in_array('email', $enabled)) {
            $enabled[] = 'email';
            set_config('auth', implode(',', $enabled));
            \core_plugin_manager::reset_caches();
        }
        if (empty($CFG->registerauth)) {
            set_config('registerauth', 'email');
        }
        // A new address must be confirmed before it replaces the old one.
        set_config('emailchangeconfirmation', 1);
    }
}
