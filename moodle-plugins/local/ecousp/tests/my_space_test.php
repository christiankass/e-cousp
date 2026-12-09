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

use local_ecousp\output\my_space;

/**
 * Tests for "My space".
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\output\my_space
 */
final class my_space_test extends \advanced_testcase {
    /**
     * Data of the page for a user.
     *
     * @param int $userid
     * @param string|null $view
     * @return array
     */
    private function export(int $userid, ?string $view = null): array {
        global $PAGE;
        return (new my_space($userid, $view))->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * A learner with no course sees an empty state, catalogue suggestions and no trainer tab.
     */
    public function test_new_learner(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $data = $this->export($user->id, my_space::VIEW_TEACH);
        $this->assertTrue($data['islearnview']);
        $this->assertFalse($data['istrainer']);
        $this->assertFalse($data['hasinprogress']);
        $this->assertSame([], $data['tabs']);
    }

    /**
     * Courses followed as a student are split between in progress and completed.
     */
    public function test_learner_courses(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $this->resetAfterTest();
        $CFG->enablecompletion = 1;
        $generator = $this->getDataGenerator();
        $user = $generator->create_user();
        $started = $generator->create_course(['enablecompletion' => 1, 'fullname' => 'Started']);
        $done = $generator->create_course(['enablecompletion' => 1, 'fullname' => 'Done']);
        $generator->enrol_user($user->id, $started->id, 'student');
        $generator->enrol_user($user->id, $done->id, 'student');
        (new \completion_completion(['userid' => $user->id, 'course' => $done->id]))->mark_complete();

        $this->setUser($user);
        $data = $this->export($user->id);
        $this->assertSame(['Started'], array_column($data['inprogress'], 'title'));
        $this->assertSame(['Done'], array_column($data['completed'], 'title'));
        $this->assertSame('completed', $data['completed'][0]['badges'][0]['kind']);
        $this->assertFalse($data['hassuggestions'] && $data['hasinprogress']);
    }

    /**
     * A trainer lands on the trainer tab, with their courses, learner counts and shortcuts.
     */
    public function test_trainer(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $trainer = $generator->create_user();
        $learner = $generator->create_user();
        $course = $generator->create_course(['fullname' => 'Taught']);
        $generator->enrol_user($trainer->id, $course->id, 'editingteacher');
        $generator->enrol_user($learner->id, $course->id, 'student');

        $this->setUser($trainer);
        $data = $this->export($trainer->id);
        $this->assertTrue($data['isteachview']);
        $this->assertTrue($data['istrainer']);
        $this->assertCount(2, $data['tabs']);
        $this->assertSame('Taught', $data['teaching'][0]['title']);
        $this->assertSame(1, $data['teaching'][0]['learners']);
        $this->assertSame('draft', $data['teaching'][0]['statekind']);
        $this->assertTrue($data['teaching'][0]['canedit']);
        $this->assertFalse($data['createurl']);

        // The learner tab stays reachable, and the course is not listed as followed there.
        $data = $this->export($trainer->id, my_space::VIEW_LEARN);
        $this->assertTrue($data['islearnview']);
        $this->assertFalse($data['hasinprogress']);
    }

    /**
     * People allowed to create courses get the trainer tab and the create button, even with no course yet.
     */
    public function test_course_creator(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $category = $this->getDataGenerator()->create_category();
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'coursecreator']);
        role_assign($roleid, $user->id, \context_coursecat::instance($category->id)->id);

        $this->setUser($user);
        $data = $this->export($user->id);
        $this->assertTrue($data['isteachview']);
        $this->assertFalse($data['hasteaching']);
        $this->assertStringContainsString('/local/ecousp/cours.php', $data['createurl']);
    }
}
