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
 * Institutional validation workflow of a course (cahier des charges, section 7).
 *
 * Pure state machine: it knows the states, the allowed actions, the capability
 * each action needs and whether a comment is mandatory. Persistence lives in
 * {@see review_manager}.
 *
 * draft -> submitted (scientific review) -> reviewed (pedagogical validation)
 * -> validated (institutional approval) -> approved -> published -> archived.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class workflow {
    /** @var string Content being written by the trainer. */
    public const STATE_DRAFT = 'draft';
    /** @var string Waiting for the technical or scientific review. */
    public const STATE_SUBMITTED = 'submitted';
    /** @var string Reviewed, waiting for the pedagogical validation. */
    public const STATE_REVIEWED = 'reviewed';
    /** @var string Validated, waiting for the institutional approval. */
    public const STATE_VALIDATED = 'validated';
    /** @var string Approved, ready to be published. */
    public const STATE_APPROVED = 'approved';
    /** @var string Visible in the catalogue. */
    public const STATE_PUBLISHED = 'published';
    /** @var string Withdrawn from the catalogue, history kept. */
    public const STATE_ARCHIVED = 'archived';

    /** @var string[] States waiting for a reviewer, not for the trainer. */
    public const PENDING_STATES = [
        self::STATE_SUBMITTED,
        self::STATE_REVIEWED,
        self::STATE_VALIDATED,
        self::STATE_APPROVED,
    ];

    /** @var string[] Every capability used by the workflow. */
    public const CAPABILITIES = [
        'local/ecousp:submitforreview',
        'local/ecousp:review',
        'local/ecousp:validate',
        'local/ecousp:approve',
    ];

    /**
     * Allowed transitions: state => action => [target state, capability, comment required].
     */
    private const TRANSITIONS = [
        self::STATE_DRAFT => [
            'submit' => [self::STATE_SUBMITTED, 'local/ecousp:submitforreview', false],
        ],
        self::STATE_SUBMITTED => [
            'acceptreview' => [self::STATE_REVIEWED, 'local/ecousp:review', false],
            'rejectreview' => [self::STATE_DRAFT, 'local/ecousp:review', true],
        ],
        self::STATE_REVIEWED => [
            'validate' => [self::STATE_VALIDATED, 'local/ecousp:validate', false],
            'rejectvalidation' => [self::STATE_DRAFT, 'local/ecousp:validate', true],
        ],
        self::STATE_VALIDATED => [
            'approve' => [self::STATE_APPROVED, 'local/ecousp:approve', false],
            'rejectapproval' => [self::STATE_DRAFT, 'local/ecousp:approve', true],
        ],
        self::STATE_APPROVED => [
            'publish' => [self::STATE_PUBLISHED, 'local/ecousp:approve', false],
        ],
        self::STATE_PUBLISHED => [
            'revise' => [self::STATE_DRAFT, 'local/ecousp:submitforreview', true],
            'archive' => [self::STATE_ARCHIVED, 'local/ecousp:approve', true],
        ],
        self::STATE_ARCHIVED => [
            'restore' => [self::STATE_DRAFT, 'local/ecousp:approve', true],
        ],
    ];

    /**
     * All workflow states, in circuit order.
     *
     * @return string[]
     */
    public static function get_states(): array {
        return array_keys(self::TRANSITIONS);
    }

    /**
     * Actions available from a state.
     *
     * @param string $state
     * @return string[]
     */
    public static function get_actions(string $state): array {
        self::validate_state($state);
        return array_keys(self::TRANSITIONS[$state]);
    }

    /**
     * State reached by applying an action.
     *
     * @param string $state
     * @param string $action
     * @return string
     */
    public static function next_state(string $state, string $action): string {
        return self::get_transition($state, $action)[0];
    }

    /**
     * Capability required to apply an action from a state.
     *
     * @param string $state
     * @param string $action
     * @return string
     */
    public static function required_capability(string $state, string $action): string {
        return self::get_transition($state, $action)[1];
    }

    /**
     * Whether the action needs a justification (rejections, revisions, archiving).
     *
     * @param string $state
     * @param string $action
     * @return bool
     */
    public static function requires_comment(string $state, string $action): bool {
        return self::get_transition($state, $action)[2];
    }

    /**
     * Look up a transition or throw.
     *
     * @param string $state
     * @param string $action
     * @return array
     * @throws \moodle_exception
     */
    private static function get_transition(string $state, string $action): array {
        self::validate_state($state);
        if (!isset(self::TRANSITIONS[$state][$action])) {
            throw new \moodle_exception('invalidtransition', 'local_ecousp', '', (object) [
                'state' => $state,
                'action' => $action,
            ]);
        }
        return self::TRANSITIONS[$state][$action];
    }

    /**
     * Throw if the state is unknown.
     *
     * @param string $state
     * @throws \coding_exception
     */
    private static function validate_state(string $state): void {
        if (!isset(self::TRANSITIONS[$state])) {
            throw new \coding_exception('Unknown workflow state: ' . $state);
        }
    }
}
