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
}
