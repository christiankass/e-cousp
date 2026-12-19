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
 * Self-registration of learners: account creation, with or without e-mail confirmation.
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
        // The e-mail address is the sign-in name of self-registered accounts.
        set_config('authloginviaemail', 1);
    }

    /**
     * Whether new accounts must confirm their e-mail address (local_ecousp/signupconfirmemail).
     *
     * @return bool True unless an administrator turned confirmation off.
     */
    public static function confirmation_required(): bool {
        $value = get_config('local_ecousp', 'signupconfirmemail');
        return $value === false || (bool) $value;
    }

    /**
     * Called by Moodle on the sign-up page, just before the account is created.
     *
     * When confirmation is off, the account is created here, already confirmed, the
     * learner is logged in and sent on (to the profile form, since the names are empty).
     * Moodle then never tries to send the confirmation e-mail.
     *
     * @param \stdClass $user The new account, from signup_setup_new_user().
     */
    public static function post_signup_requests(\stdClass $user): void {
        global $CFG;
        if (self::confirmation_required() || ($user->auth ?? '') !== 'email' || ($CFG->registerauth ?? '') !== 'email') {
            return;
        }
        $user = self::create_confirmed_user($user);
        complete_user_login(get_complete_user_data('id', $user->id));
        redirect(new \moodle_url('/local/ecousp/espace.php'));
    }

    /**
     * Create a self-registered account that is already confirmed.
     *
     * Same steps as auth_email's sign-up, without the confirmation e-mail.
     *
     * @param \stdClass $user The new account, with its password in clear.
     * @return \stdClass The account, with its id.
     */
    public static function create_confirmed_user(\stdClass $user): \stdClass {
        global $CFG;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/lib.php');
        $plainpassword = $user->password;
        $user->password = hash_internal_user_password($plainpassword);
        if (empty($user->calendartype)) {
            $user->calendartype = $CFG->calendartype;
        }
        $user->confirmed = 1;
        $user->id = user_create_user($user, false, false);
        user_add_password_history($user->id, $plainpassword);
        profile_save_data($user);
        \core\event\user_created::create_from_userid($user->id)->trigger();
        return $user;
    }

    /**
     * Remember that the user is filling in their profile for the first time.
     *
     * New accounts have no name: Moodle sends them to the profile form at first login,
     * then to the "Preferences" page once it is saved. The flag set here lets
     * {@see self::after_profile_setup()} send them on to their learning space instead.
     */
    public static function mark_profile_setup(): void {
        global $PAGE, $SESSION, $USER;
        if (!isloggedin() || isguestuser() || !$PAGE->has_set_url()) {
            return;
        }
        $editurl = new \moodle_url('/user/edit.php');
        if ($PAGE->url->compare($editurl, URL_MATCH_BASE) && user_not_fully_set_up($USER, true)) {
            $SESSION->local_ecousp_profilesetup = 1;
        }
    }

    /**
     * After the first profile is saved, go to "My space" rather than to "Preferences".
     *
     * Called on every page that requires login; only acts once, right after the save.
     * (Moodle has already replaced the page asked before login by the profile form.)
     */
    public static function after_profile_setup(): void {
        global $SCRIPT, $SESSION, $USER;
        if (empty($SESSION->local_ecousp_profilesetup) || user_not_fully_set_up($USER, true)) {
            return;
        }
        unset($SESSION->local_ecousp_profilesetup);
        if ($SCRIPT !== '/user/preferences.php') {
            return;
        }
        redirect(new \moodle_url('/local/ecousp/espace.php'));
    }

    /**
     * Short sign-up form: the e-mail address is typed once and becomes the username,
     * the city is not asked.
     *
     * Moodle's own validation still needs "username" and "email2": they become hidden
     * fields, filled from the e-mail address before the form reads the submission.
     *
     * @param \MoodleQuickForm $mform
     */
    public static function extend_form(\MoodleQuickForm $mform): void {
        // phpcs:disable moodle.Files.LineLength
        if (isset($_POST['email'])) { // phpcs:ignore
            $email = clean_param($_POST['email'], PARAM_RAW_TRIMMED); // phpcs:ignore
            $_POST['email2'] = $email; // phpcs:ignore
            $_POST['username'] = self::username_from_email($email); // phpcs:ignore
        }
        // phpcs:enable
        foreach (['username', 'email2', 'city', 'firstname', 'lastname', 'country'] as $name) {
            if ($mform->elementExists($name)) {
                $mform->removeElement($name);
            }
        }
        $mform->addElement('hidden', 'username');
        $mform->setType('username', PARAM_RAW);
        $mform->addElement('hidden', 'email2');
        $mform->setType('email2', PARAM_RAW);
        // Names stay empty: Moodle asks them at first login, before anything else.
        foreach (['firstname', 'lastname'] as $name) {
            $mform->addElement('hidden', $name, '');
            $mform->setType($name, PARAM_NOTAGS);
        }
        if ($mform->elementExists('passwordpolicyinfo')) {
            $mform->getElement('passwordpolicyinfo')->setText(self::password_hint());
        }
    }

    /**
     * The password rules in one short sentence, e.g. "10 characters minimum, with a capital letter and a digit."
     *
     * Falls back to Moodle's own text when a rule asks for more than one character of a kind.
     *
     * @return string
     */
    public static function password_hint(): string {
        global $CFG;
        $rules = [
            'upper' => (int) ($CFG->minpasswordupper ?? 0),
            'lower' => (int) ($CFG->minpasswordlower ?? 0),
            'digit' => (int) ($CFG->minpassworddigits ?? 0),
            'symbol' => (int) ($CFG->minpasswordnonalphanum ?? 0),
        ];
        if (max($rules) > 1) {
            return print_password_policy();
        }
        $parts = [];
        foreach ($rules as $name => $count) {
            if ($count === 1) {
                $parts[] = get_string('passwordhint_' . $name, 'local_ecousp');
            }
        }
        $length = (int) ($CFG->minpasswordlength ?? 0);
        if (!$parts) {
            return get_string('passwordhint_length', 'local_ecousp', $length);
        }
        $last = array_pop($parts);
        $list = $parts ? implode(', ', $parts) . ' ' . get_string('passwordhint_and', 'local_ecousp') . ' ' . $last : $last;
        return get_string('passwordhint', 'local_ecousp', (object) ['length' => $length, 'rules' => $list]);
    }

    /**
     * A free username made from an e-mail address.
     *
     * Characters not allowed in usernames are dropped; when the result is taken,
     * a number is added after it.
     *
     * @param string $email
     * @return string Empty when the address is empty.
     */
    public static function username_from_email(string $email): string {
        global $CFG, $DB;
        $base = clean_param(\core_text::strtolower(trim($email)), PARAM_USERNAME);
        if ($base === '') {
            return '';
        }
        $base = \core_text::substr($base, 0, 90);
        $username = $base;
        $suffix = 1;
        while ($DB->record_exists('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id])) {
            $suffix++;
            $username = $base . '-' . $suffix;
        }
        return $username;
    }
}
