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
        $this->assertSame(26, $data['stats'][1]['value']);
        $this->assertSame('Surveillance', $data['themes'][0]['name']);
        $this->assertSame('SIMR', $data['featured'][0]['title']);
        $this->assertNotEmpty($data['loginurl']);

        $html = $output->render_from_template('theme_ecousp/home', $data);
        $this->assertStringContainsString('ecousp-hero', $html);
        $this->assertStringContainsString('SIMR', $html);
    }
}
