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
 * Tests for the data created at install time.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\setup
 */
final class setup_test extends \advanced_testcase {
    /**
     * The 26 provinces and the three COUSP roles exist after install.
     */
    public function test_install_data(): void {
        global $DB;
        $this->assertSame(26, $DB->count_records('local_ecousp_province'));
        foreach (['ecousp_reviewer', 'ecousp_provcoordinator', 'ecousp_pedagogicallead'] as $shortname) {
            $this->assertTrue($DB->record_exists('role', ['shortname' => $shortname]), $shortname);
        }
    }

    /**
     * Running the setup again creates no duplicates.
     */
    public function test_idempotent(): void {
        global $DB;
        $this->resetAfterTest();
        setup::create_provinces();
        setup::create_roles();
        $this->assertSame(26, $DB->count_records('local_ecousp_province'));
        $this->assertSame(1, $DB->count_records('role', ['shortname' => 'ecousp_pedagogicallead']));
    }

    /**
     * Demonstration scripts only run on local test sites.
     */
    public function test_is_local_site(): void {
        $this->assertTrue(setup::is_local_site('http://localhost:8085'));
        $this->assertTrue(setup::is_local_site('http://127.0.0.1'));
        $this->assertTrue(setup::is_local_site('https://ecousp.test'));
        $this->assertFalse(setup::is_local_site('https://formation.cousp.cd'));
        $this->assertFalse(setup::is_local_site('http://203.0.113.10:8085'));
        $this->assertFalse(setup::is_local_site('https://localhost.evil.example'));
    }
}
