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

use local_ecousp\output\course_page;

/**
 * Tests for the course presentation page.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\output\course_page
 */
final class course_page_test extends \advanced_testcase {
    /**
     * Publish a course with the given access type.
     *
     * @param string $access
     * @return \stdClass
     */
    private function publish(string $access): \stdClass {
        $course = $this->getDataGenerator()->create_course(['numsections' => 2, 'fullname' => 'SIMR']);
        $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 1]);
        review_manager::update_meta($course->id, ['accesstype' => $access, 'targetaudience' => 'Agents de surveillance']);
        foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
            review_manager::apply($course->id, $action);
        }
        return $course;
    }

    /**
     * Visitors see the programme and an enrol button; enrolled learners get a link into the course.
     */
    public function test_free_course(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->publish('free');
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);

        $output = $PAGE->get_renderer('core');
        $data = (new course_page(catalogue::get_listed($course->id), $user->id))->export_for_template($output);
        $this->assertSame('SIMR', $data['title']);
        $this->assertSame(get_string('enrolfree', 'local_ecousp'), $data['action']['label']);
        $this->assertStringContainsString('enrol/index.php', $data['action']['url']);
        $this->assertCount(2, $data['programme']);
        $this->assertSame(get_string('activitycount', 'local_ecousp', 1), $data['programme'][0]['activities']);
        $this->assertStringContainsString('Agents de surveillance', $data['targetaudience']);
        $this->assertFalse($data['learners']);

        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $data = (new course_page(catalogue::get_listed($course->id), $user->id))->export_for_template($output);
        $this->assertStringContainsString('course/view.php', $data['action']['url']);
        $this->assertSame(get_string('learnercount_one', 'local_ecousp', 1), $data['learners']);

        $html = $output->render_from_template('local_ecousp/course_page', $data);
        $this->assertStringContainsString('ecousp-course-hero', $html);
    }

    /**
     * Reserved courses are not listed for outsiders; members see the page without an enrol button.
     */
    public function test_private_course(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->publish('private');
        $user = $this->getDataGenerator()->create_user();
        $this->assertNull(catalogue::get_listed($course->id, $user->id));

        $this->getDataGenerator()->enrol_user($user->id, $course->id, 'student');
        $this->setUser($user);
        $data = (new course_page(catalogue::get_listed($course->id, $user->id), $user->id))
            ->export_for_template($PAGE->get_renderer('core'));
        $this->assertSame(get_string('continuecourse', 'local_ecousp'), $data['action']['label']);
    }
}
