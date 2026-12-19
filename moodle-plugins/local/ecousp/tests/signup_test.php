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
 * Tests for self-registration.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\signup
 */
final class signup_test extends \advanced_testcase {
    /**
     * Enabling turns e-mail sign-up back on, and keeps another method chosen by an administrator.
     */
    public function test_enable(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('auth', 'manual');
        set_config('registerauth', '');
        signup::enable();
        $this->assertContains('email', explode(',', $CFG->auth));
        $this->assertSame('email', $CFG->registerauth);
        require_once($CFG->libdir . '/authlib.php');
        $this->assertInstanceOf(\auth_plugin_base::class, signup_is_enabled());

        set_config('registerauth', 'manual');
        signup::enable();
        $this->assertSame('manual', $CFG->registerauth);
    }

    /**
     * An address with characters dropped from the username (+, ') still logs in, by e-mail.
     */
    public function test_login_with_email_not_username(): void {
        global $CFG;
        $this->resetAfterTest();
        set_config('authloginviaemail', 0);
        signup::enable();
        $this->assertSame('1', (string) $CFG->authloginviaemail);

        $email = 'Marie.Ilunga+cousp@Example.org';
        $user = $this->getDataGenerator()->create_user([
            'auth' => 'email',
            'email' => $email,
            'username' => signup::username_from_email($email),
            'password' => 'Motdepasse-123!',
        ]);
        $reason = null;
        $loggedin = authenticate_user_login(\core_text::strtolower($email), 'Motdepasse-123!', false, $reason, false);
        $this->assertNotFalse($loggedin);
        $this->assertEquals($user->id, $loggedin->id);
    }

    /**
     * Saving the profile for the first time leads to "My space", once.
     */
    public function test_after_profile_setup(): void {
        global $PAGE, $SCRIPT, $SESSION;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => '', 'lastname' => '']);
        $this->setUser($user);
        $PAGE->set_url('/user/edit.php', ['id' => $user->id]);
        signup::mark_profile_setup();
        $this->assertNotEmpty($SESSION->local_ecousp_profilesetup);

        // Profile still incomplete: nothing happens.
        signup::after_profile_setup();
        $this->assertNotEmpty($SESSION->local_ecousp_profilesetup);

        // Names saved, Moodle shows "Preferences": go to "My space" instead.
        global $USER;
        $USER->firstname = 'Marie';
        $USER->lastname = 'Ilunga';
        $SCRIPT = '/user/preferences.php';
        try {
            signup::after_profile_setup();
            $this->fail('No redirect');
        } catch (\moodle_exception $e) {
            $this->assertSame('redirecterrordetected', $e->errorcode);
        }
        $this->assertEmpty($SESSION->local_ecousp_profilesetup ?? null);

        // Later visits to "Preferences" are left alone.
        signup::after_profile_setup();
        $this->assertDebuggingNotCalled();
    }

    /**
     * The username made from the e-mail address is valid and free.
     */
    public function test_username_from_email(): void {
        $this->resetAfterTest();
        $this->assertSame('marie.ilungacousp@example.org', signup::username_from_email(' Marie.Ilunga+cousp@Example.org '));
        $this->assertSame('', signup::username_from_email(''));

        $this->getDataGenerator()->create_user(['username' => 'amani@example.org']);
        $this->assertSame('amani@example.org-2', signup::username_from_email('amani@example.org'));
    }

    /**
     * The sign-up form asks only the e-mail address and the password.
     */
    public function test_short_form(): void {
        global $CFG;
        require_once($CFG->dirroot . '/login/signup_form.php');
        $this->resetAfterTest();
        signup::enable();
        $form = new \login_signup_form(null, null, 'post', '', ['autocomplete' => 'on']);
        $mform = (new \ReflectionProperty($form, '_form'))->getValue($form);
        $this->assertSame('hidden', $mform->getElement('username')->getType());
        $this->assertSame('hidden', $mform->getElement('email2')->getType());
        $this->assertSame('hidden', $mform->getElement('firstname')->getType());
        foreach (['city', 'country', 'profile_field_ecouspprovince'] as $name) {
            $this->assertFalse($mform->elementExists($name), $name);
        }
        $this->assertTrue($mform->elementExists('email'));
    }

    /**
     * The password rules are summed up in one short sentence.
     */
    public function test_password_hint(): void {
        $this->resetAfterTest();
        set_config('minpasswordlength', 10);
        set_config('minpasswordupper', 1);
        set_config('minpasswordlower', 1);
        set_config('minpassworddigits', 1);
        set_config('minpasswordnonalphanum', 1);
        $this->assertSame(
            '10 characters minimum, with a capital letter, a lowercase letter, a digit and a symbol (* - #).',
            signup::password_hint()
        );
        set_config('minpasswordupper', 0);
        set_config('minpasswordlower', 0);
        set_config('minpasswordnonalphanum', 0);
        $this->assertSame('10 characters minimum, with a digit.', signup::password_hint());
        set_config('minpassworddigits', 0);
        $this->assertSame('10 characters minimum.', signup::password_hint());
        set_config('minpassworddigits', 2);
        $this->assertSame(print_password_policy(), signup::password_hint());
    }

    /**
     * Confirmation is required by default, and can be turned off.
     */
    public function test_confirmation_required(): void {
        $this->resetAfterTest();
        unset_config('signupconfirmemail', 'local_ecousp');
        $this->assertTrue(signup::confirmation_required());
        set_config('signupconfirmemail', 0, 'local_ecousp');
        $this->assertFalse(signup::confirmation_required());
        set_config('signupconfirmemail', 1, 'local_ecousp');
        $this->assertTrue(signup::confirmation_required());
    }

    /**
     * Without confirmation, the account is created confirmed, with a working password and no e-mail.
     */
    public function test_create_confirmed_user(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/authlib.php');
        require_once($CFG->dirroot . '/user/editlib.php');
        $this->resetAfterTest();
        signup::enable();
        $sink = $this->redirectEmails();
        $data = (object) [
            'username' => signup::username_from_email('nouvel.apprenant@example.org'),
            'email' => 'nouvel.apprenant@example.org',
            'password' => 'Ecousp-2026x',
            'firstname' => '',
            'lastname' => '',
        ];
        $user = signup::create_confirmed_user(signup_setup_new_user($data));
        $record = $DB->get_record('user', ['id' => $user->id], '*', MUST_EXIST);
        $this->assertSame(1, (int) $record->confirmed);
        $this->assertSame('email', $record->auth);
        $this->assertTrue(validate_internal_user_password($record, 'Ecousp-2026x'));
        $this->assertSame(0, $sink->count());
        $this->assertTrue(user_not_fully_set_up($record, true));
    }
}
