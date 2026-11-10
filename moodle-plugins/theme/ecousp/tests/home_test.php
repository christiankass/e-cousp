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

namespace theme_ecousp;

use local_ecousp\review_manager;
use theme_ecousp\output\home;

/**
 * Tests for the e-COUSP site home.
 *
 * @package    theme_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \theme_ecousp\output\home
 */
final class home_test extends \advanced_testcase {
    /**
     * The home lists published public courses, their themes and renders.
     */
    public function test_export_and_render(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category(['name' => 'Surveillance']);
        $course = $this->getDataGenerator()->create_course(['category' => $category->id, 'fullname' => 'SIMR']);
        review_manager::update_meta($course->id, ['accesstype' => 'free']);
        foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
            review_manager::apply($course->id, $action);
        }
        $this->setUser(null);

        $output = $PAGE->get_renderer('core');
        $data = (new home())->export_for_template($output);
        $this->assertSame(1, $data['stats'][0]['value']);
        $this->assertSame(1, $data['stats'][1]['value']);
        $this->assertSame('Surveillance', $data['themes'][0]['name']);
        $this->assertSame('SIMR', $data['courses'][0]['title']);
        $this->assertFalse($data['courses'][0]['hidden']);
        $this->assertFalse($data['hasmine']);
        $this->assertNotEmpty($data['loginurl']);
        // Self-registration is off by default: no sign-up button, no partners band, the bundled photo.
        $this->assertFalse($data['signupurl']);
        $this->assertFalse($data['haspartners']);
        $this->assertStringContainsString('hero', $data['heroimage']);
        $this->assertNotEmpty($data['heroalt']);

        set_config('registerauth', 'email');
        set_config('partners', "INSP\n\nCOUSP", 'theme_ecousp');
        $data = (new home())->export_for_template($output);
        $this->assertStringContainsString('/login/signup.php', $data['signupurl']);
        $this->assertSame(['INSP', 'COUSP'], array_column($data['partners'], 'name'));

        $html = $output->render_from_template('theme_ecousp/home', $data);
        $this->assertStringContainsString('ecousp-hero', $html);
        $this->assertStringContainsString('SIMR', $html);
    }

    /**
     * A signed-in learner gets a first row with the courses they follow and their progress.
     */
    public function test_continue_learning(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['fullname' => 'PCI', 'enablecompletion' => 1]);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($user);

        $data = (new home())->export_for_template($PAGE->get_renderer('core'));
        $this->assertTrue($data['hasmine']);
        $this->assertSame('PCI', $data['mine'][0]['title']);
        $this->assertSame(0, $data['mine'][0]['progress']);
        $this->assertFalse($data['loginurl']);
        $this->assertFalse($data['signupurl']);
        $this->assertNotEmpty($data['mycoursesurl']);
    }
}
