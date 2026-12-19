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
 * Navigation hooks for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Add the catalogue sheet and the validation page to the course "More" menu.
 *
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_ecousp_extend_navigation_course(navigation_node $navigation, stdClass $course, context_course $context): void {
    if ($course->id == SITEID) {
        return;
    }
    if (has_capability('moodle/course:update', $context)) {
        $navigation->add(
            get_string('cataloguesheet', 'local_ecousp'),
            new moodle_url('/local/ecousp/meta.php', ['id' => $course->id]),
            navigation_node::TYPE_SETTING,
            null,
            'local_ecousp_meta',
            new pix_icon('i/settings', '')
        );
    }
    if (!has_any_capability(\local_ecousp\workflow::CAPABILITIES, $context)) {
        return;
    }
    $navigation->add(
        get_string('validation', 'local_ecousp'),
        new moodle_url('/local/ecousp/review.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_ecousp_validation',
        new pix_icon('i/checked', '')
    );
}

/**
 * Short sign-up form, see {@see \local_ecousp\signup::extend_form()}.
 *
 * @param MoodleQuickForm $mform
 */
function local_ecousp_extend_signup_form($mform): void {
    \local_ecousp\signup::extend_form($mform);
}

/**
 * Account creation without e-mail confirmation, when turned on, see
 * {@see \local_ecousp\signup::post_signup_requests()}.
 *
 * @param stdClass $user The new account, from signup_setup_new_user().
 */
function local_ecousp_post_signup_requests($user): void {
    \local_ecousp\signup::post_signup_requests($user);
}

/**
 * After the first profile is saved, go to "My space", see {@see \local_ecousp\signup::after_profile_setup()}.
 *
 * @param stdClass|int|null $courseorid
 * @param bool $autologinguest
 * @param cm_info|stdClass|null $cm
 * @param bool $setwantsurltome
 * @param bool $preventredirect
 */
function local_ecousp_after_require_login($courseorid, $autologinguest, $cm, $setwantsurltome, $preventredirect): void {
    if (!$preventredirect && !during_initial_install()) {
        \local_ecousp\signup::after_profile_setup();
    }
}
