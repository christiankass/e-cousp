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
     * The sign-up form asks the e-mail address once and no username nor city.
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
        $this->assertFalse($mform->elementExists('city'));
        $this->assertTrue($mform->elementExists('email'));
    }
}
