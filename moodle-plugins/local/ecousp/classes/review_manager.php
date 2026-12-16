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
 * Applies workflow actions to courses and keeps their full history.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class review_manager {
    /**
     * Current workflow state of a course (draft when never submitted).
     *
     * @param int $courseid
     * @return string
     */
    public static function get_state(int $courseid): string {
        global $DB;
        $state = $DB->get_field('local_ecousp_course_meta', 'state', ['courseid' => $courseid]);
        return $state === false ? workflow::STATE_DRAFT : $state;
    }

    /**
     * Apply a workflow action as the current user.
     *
     * Checks the capability in the course context, records the step in the
     * review history and the audit log, and shows or hides the course when it
     * is published or archived.
     *
     * @param int $courseid
     * @param string $action
     * @param string $comment Mandatory for rejections, revisions and archiving.
     * @return string The new state.
     */
    public static function apply(int $courseid, string $action, string $comment = ''): string {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');

        $context = \context_course::instance($courseid);
        $meta = self::get_meta($courseid);
        $from = $meta->state;
        $to = workflow::next_state($from, $action);

        require_capability(workflow::required_capability($from, $action), $context);
        if (workflow::requires_comment($from, $action) && trim($comment) === '') {
            throw new \moodle_exception('commentrequired', 'local_ecousp');
        }

        $now = time();
        $transaction = $DB->start_delegated_transaction();

        $meta->state = $to;
        $meta->usermodified = $USER->id;
        $meta->timemodified = $now;
        $DB->update_record('local_ecousp_course_meta', $meta);

        $DB->insert_record('local_ecousp_review', (object) [
            'courseid' => $courseid,
            'action' => $action,
            'fromstate' => $from,
            'tostate' => $to,
            'reviewcomment' => $comment,
            'userid' => $USER->id,
            'timecreated' => $now,
        ]);

        audit::log('workflow', $action, $courseid, $from . ' -> ' . $to);

        if ($to === workflow::STATE_PUBLISHED) {
            course_change_visibility($courseid, true);
        } else if ($to === workflow::STATE_ARCHIVED) {
            course_change_visibility($courseid, false);
        }

        $transaction->allow_commit();
        return $to;
    }

    /**
     * Workflow actions the user may apply to a course right now.
     *
     * @param int $courseid
     * @param int|null $userid Defaults to the current user.
     * @return string[]
     */
    public static function get_available_actions(int $courseid, ?int $userid = null): array {
        $context = \context_course::instance($courseid);
        $state = self::get_state($courseid);
        $actions = [];
        foreach (workflow::get_actions($state) as $action) {
            if (has_capability(workflow::required_capability($state, $action), $context, $userid)) {
                $actions[] = $action;
            }
        }
        return $actions;
    }

    /**
     * Whether the user takes part in the workflow of a course (may see its validation page).
     *
     * @param int $courseid
     * @param int|null $userid Defaults to the current user.
     * @return bool
     */
    public static function can_view(int $courseid, ?int $userid = null): bool {
        return has_any_capability(workflow::CAPABILITIES, \context_course::instance($courseid), $userid);
    }

    /**
     * Whether the current user may change the access type and the price of a course.
     *
     * Trainers set them while the course is a draft; once submitted, they are part of what
     * the reviewers validated, so only users with the approval right change them.
     *
     * @param int $courseid
     * @return bool
     */
    public static function can_change_access(int $courseid): bool {
        return self::get_state($courseid) === workflow::STATE_DRAFT
            || has_capability('local/ecousp:approve', \context_course::instance($courseid));
    }

    /**
     * Courses waiting for a review step the user is allowed to perform, oldest first.
     *
     * Drafts are left out: they wait for their trainer, not for a reviewer.
     *
     * @param int|null $userid Defaults to the current user.
     * @return \stdClass[] Records with courseid, fullname, state, timemodified and actions.
     */
    public static function get_queue(?int $userid = null): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(workflow::PENDING_STATES, SQL_PARAMS_NAMED);
        $sql = "SELECT m.courseid, c.fullname, m.state, m.timemodified
                  FROM {local_ecousp_course_meta} m
                  JOIN {course} c ON c.id = m.courseid
                 WHERE m.state $insql
              ORDER BY m.timemodified ASC, m.id ASC";
        $queue = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $row->actions = self::get_available_actions($row->courseid, $userid);
            if ($row->actions) {
                $queue[] = $row;
            }
        }
        return $queue;
    }

    /**
     * Review history of a course, oldest first.
     *
     * @param int $courseid
     * @return \stdClass[]
     */
    public static function get_history(int $courseid): array {
        global $DB;
        return array_values($DB->get_records('local_ecousp_review', ['courseid' => $courseid], 'timecreated ASC, id ASC'));
    }

    /**
     * Update the catalogue fields of a course (never its workflow state).
     *
     * @param int $courseid
     * @param array $fields Catalogue fields only: languages, accesstype, modality, difficulty,
     *     confidentiality, durationminutes, targetaudience.
     */
    public static function update_meta(int $courseid, array $fields): void {
        global $DB, $USER;
        $allowed = ['languages', 'accesstype', 'modality', 'difficulty', 'confidentiality', 'durationminutes',
            'targetaudience'];
        $meta = self::get_meta($courseid);
        foreach (array_intersect_key($fields, array_flip($allowed)) as $field => $value) {
            $meta->$field = $value;
        }
        $meta->usermodified = $USER->id;
        $DB->update_record('local_ecousp_course_meta', $meta);
    }

    /**
     * Fetch the metadata row of a course, creating it in draft state if missing.
     *
     * @param int $courseid
     * @return \stdClass
     */
    public static function get_meta(int $courseid): \stdClass {
        global $DB, $USER;
        $meta = $DB->get_record('local_ecousp_course_meta', ['courseid' => $courseid]);
        if ($meta) {
            return $meta;
        }
        $now = time();
        $meta = (object) [
            'courseid' => $courseid,
            'state' => workflow::STATE_DRAFT,
            'usermodified' => $USER->id,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $meta->id = $DB->insert_record('local_ecousp_course_meta', $meta);
        return $DB->get_record('local_ecousp_course_meta', ['id' => $meta->id], '*', MUST_EXIST);
    }
}
