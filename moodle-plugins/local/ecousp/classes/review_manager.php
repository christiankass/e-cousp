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
        $meta = self::get_or_create_meta($courseid);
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
     * Fetch the metadata row of a course, creating it in draft state if missing.
     *
     * @param int $courseid
     * @return \stdClass
     */
    private static function get_or_create_meta(int $courseid): \stdClass {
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
