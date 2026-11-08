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
 * Unit tests for the validation state machine.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\workflow
 */
final class workflow_test extends \basic_testcase {
    /**
     * The happy path goes through the six steps of the circuit.
     */
    public function test_full_circuit(): void {
        $state = workflow::STATE_DRAFT;
        foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish', 'archive'] as $action) {
            $state = workflow::next_state($state, $action);
        }
        $this->assertSame(workflow::STATE_ARCHIVED, $state);
    }

    /**
     * Every rejection sends the course back to draft and needs a comment.
     */
    public function test_rejections_return_to_draft(): void {
        $cases = [
            workflow::STATE_SUBMITTED => 'rejectreview',
            workflow::STATE_REVIEWED => 'rejectvalidation',
            workflow::STATE_VALIDATED => 'rejectapproval',
        ];
        foreach ($cases as $state => $action) {
            $this->assertSame(workflow::STATE_DRAFT, workflow::next_state($state, $action));
            $this->assertTrue(workflow::requires_comment($state, $action));
        }
    }

    /**
     * Each step is guarded by the capability of the matching profile.
     */
    public function test_capabilities(): void {
        $this->assertSame(
            'local/ecousp:submitforreview',
            workflow::required_capability(workflow::STATE_DRAFT, 'submit')
        );
        $this->assertSame(
            'local/ecousp:review',
            workflow::required_capability(workflow::STATE_SUBMITTED, 'acceptreview')
        );
        $this->assertSame(
            'local/ecousp:validate',
            workflow::required_capability(workflow::STATE_REVIEWED, 'validate')
        );
        $this->assertSame(
            'local/ecousp:approve',
            workflow::required_capability(workflow::STATE_APPROVED, 'publish')
        );
    }

    /**
     * A draft cannot skip the review and be published directly.
     */
    public function test_cannot_skip_steps(): void {
        $this->expectException(\moodle_exception::class);
        workflow::next_state(workflow::STATE_DRAFT, 'publish');
    }

    /**
     * Unknown states are programming errors.
     */
    public function test_unknown_state(): void {
        $this->expectException(\coding_exception::class);
        workflow::get_actions('nonexistent');
    }

    /**
     * Every state has at least one way out.
     */
    public function test_no_dead_end(): void {
        foreach (workflow::get_states() as $state) {
            $this->assertNotEmpty(workflow::get_actions($state), $state);
        }
    }
}
