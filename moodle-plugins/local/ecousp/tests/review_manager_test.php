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
 * Tests for applying workflow actions to real courses.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\review_manager
 */
final class review_manager_test extends \advanced_testcase {
    /**
     * Publishing shows the course, archiving hides it, and every step is kept.
     */
    public function test_publish_and_archive(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(['visible' => 0]);

        $this->assertSame(workflow::STATE_DRAFT, review_manager::get_state($course->id));
        foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
            review_manager::apply($course->id, $action);
        }
        $this->assertSame(workflow::STATE_PUBLISHED, review_manager::get_state($course->id));
        $this->assertEquals(1, $DB->get_field('course', 'visible', ['id' => $course->id]));

        review_manager::apply($course->id, 'archive', 'Procédure remplacée');
        $this->assertEquals(0, $DB->get_field('course', 'visible', ['id' => $course->id]));

        $history = review_manager::get_history($course->id);
        $this->assertCount(6, $history);
        $this->assertSame('archive', end($history)->action);
        $this->assertSame(6, $DB->count_records('local_ecousp_audit', ['area' => 'workflow', 'objectid' => $course->id]));
    }

    /**
     * A rejection without a justification is refused.
     */
    public function test_rejection_needs_comment(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        review_manager::apply($course->id, 'submit');

        $this->expectException(\moodle_exception::class);
        review_manager::apply($course->id, 'rejectreview', '  ');
    }

    /**
     * A trainer can submit but cannot approve their own course.
     */
    public function test_trainer_cannot_approve(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $trainer = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($trainer);

        review_manager::apply($course->id, 'submit');
        $this->assertSame(workflow::STATE_SUBMITTED, review_manager::get_state($course->id));

        $this->expectException(\required_capability_exception::class);
        review_manager::apply($course->id, 'acceptreview');
    }

    /**
     * Access type and price are the trainer's while the course is a draft, then the approvers'.
     */
    public function test_access_locked_after_submission(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $trainer = $generator->create_and_enrol($course, 'editingteacher');
        $this->setUser($trainer);
        $this->assertTrue(review_manager::can_change_access($course->id));
        review_manager::apply($course->id, 'submit');
        $this->assertFalse(review_manager::can_change_access($course->id));
        $this->setAdminUser();
        $this->assertTrue(review_manager::can_change_access($course->id));
    }

    /**
     * The queue shows each reviewer only the courses waiting for their step.
     */
    public function test_queue_and_available_actions(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $draft = $generator->create_course();
        $trainer = $generator->create_and_enrol($course, 'editingteacher');
        $reviewer = $generator->create_user();
        $roleid = $this->get_role_id('ecousp_reviewer');
        $generator->role_assign($roleid, $reviewer->id, \context_course::instance($course->id)->id);
        $generator->role_assign($roleid, $reviewer->id, \context_course::instance($draft->id)->id);

        $this->assertSame(['submit'], review_manager::get_available_actions($course->id, $trainer->id));
        $this->assertSame([], review_manager::get_available_actions($course->id, $reviewer->id));
        $this->assertTrue(review_manager::can_view($course->id, $reviewer->id));

        $this->setUser($trainer);
        review_manager::apply($course->id, 'submit');

        $queue = review_manager::get_queue($reviewer->id);
        $this->assertCount(1, $queue);
        $this->assertEquals($course->id, $queue[0]->courseid);
        $this->assertSame(['acceptreview', 'rejectreview'], $queue[0]->actions);

        // The trainer cannot review, so nothing waits for them.
        $this->assertSame([], review_manager::get_queue($trainer->id));
    }

    /**
     * A learner takes no part in the workflow.
     */
    public function test_learner_cannot_view(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $learner = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->assertFalse(review_manager::can_view($course->id, $learner->id));
        $this->assertSame([], review_manager::get_available_actions($course->id, $learner->id));
    }

    /**
     * Id of a role by short name.
     *
     * @param string $shortname
     * @return int
     */
    private function get_role_id(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }
}
