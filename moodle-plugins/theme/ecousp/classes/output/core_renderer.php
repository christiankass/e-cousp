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

namespace theme_ecousp\output;

/**
 * Core renderer: the logo shipped with the theme until an administrator uploads one,
 * and the sign-up link of the top bar.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {
    /**
     * Logo shown on the login page and in other large places.
     *
     * @param int|null $maxwidth
     * @param int $maxheight
     * @return \moodle_url|false
     */
    public function get_logo_url($maxwidth = null, $maxheight = 200) {
        return parent::get_logo_url($maxwidth, $maxheight) ?: $this->image_url('logo', 'theme_ecousp');
    }

    /**
     * Logo shown in the navigation bar.
     *
     * @param int $maxwidth
     * @param int $maxheight
     * @return \moodle_url|false
     */
    public function get_compact_logo_url($maxwidth = 300, $maxheight = 300) {
        return parent::get_compact_logo_url($maxwidth, $maxheight) ?: $this->image_url('logo', 'theme_ecousp');
    }

    /**
     * Whether a real user (not a guest) is logged in, for the templates.
     *
     * @return bool
     */
    public function ecousp_is_loggedin(): bool {
        return isloggedin() && !isguestuser();
    }

    /**
     * Sign-up page for visitors, when self-registration is enabled.
     *
     * @return string|false
     */
    public function ecousp_signup_url() {
        global $CFG;
        require_once($CFG->libdir . '/authlib.php');
        if ((isloggedin() && !isguestuser()) || !signup_is_enabled()) {
            return false;
        }
        return (new \moodle_url('/login/signup.php'))->out(false);
    }
}
