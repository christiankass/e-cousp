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

namespace local_ecousp\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for local_ecousp.
 *
 * Review history, orders and certificates live in the course context, the audit
 * log in the system context. On deletion, review and order records are anonymised
 * (userid set to 0, free text cleared) rather than removed, so that the validation
 * history and the financial records required by the institution stay complete.
 * Certificates carry the holder's name, so they are deleted: their number then
 * shows as unknown on the verification page.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\user_preference_provider {
    /**
     * Describe the personal data stored by this plugin.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_ecousp_review', [
            'courseid' => 'privacy:metadata:review:courseid',
            'reviewcomment' => 'privacy:metadata:review:reviewcomment',
            'userid' => 'privacy:metadata:review:userid',
            'timecreated' => 'privacy:metadata:review:timecreated',
        ], 'privacy:metadata:review');

        $collection->add_database_table('local_ecousp_order', [
            'userid' => 'privacy:metadata:order:userid',
            'courseid' => 'privacy:metadata:order:courseid',
            'amount' => 'privacy:metadata:order:amount',
            'currency' => 'privacy:metadata:order:currency',
            'status' => 'privacy:metadata:order:status',
            'gatewayref' => 'privacy:metadata:order:gatewayref',
            'timecreated' => 'privacy:metadata:order:timecreated',
        ], 'privacy:metadata:order');

        $collection->add_database_table('local_ecousp_certificate', [
            'userid' => 'privacy:metadata:certificate:userid',
            'courseid' => 'privacy:metadata:certificate:courseid',
            'code' => 'privacy:metadata:certificate:code',
            'fullname' => 'privacy:metadata:certificate:fullname',
            'timecompleted' => 'privacy:metadata:certificate:timecompleted',
        ], 'privacy:metadata:certificate');

        $collection->add_database_table('local_ecousp_trainer_req', [
            'userid' => 'privacy:metadata:trainerreq:userid',
            'organisation' => 'privacy:metadata:trainerreq:organisation',
            'position' => 'privacy:metadata:trainerreq:position',
            'expertise' => 'privacy:metadata:trainerreq:expertise',
            'courseidea' => 'privacy:metadata:trainerreq:courseidea',
            'motivation' => 'privacy:metadata:trainerreq:motivation',
            'status' => 'privacy:metadata:trainerreq:status',
            'reviewcomment' => 'privacy:metadata:trainerreq:reviewcomment',
            'timecreated' => 'privacy:metadata:trainerreq:timecreated',
        ], 'privacy:metadata:trainerreq');

        $collection->add_database_table('local_ecousp_audit', [
            'userid' => 'privacy:metadata:audit:userid',
            'action' => 'privacy:metadata:audit:action',
            'timecreated' => 'privacy:metadata:audit:timecreated',
        ], 'privacy:metadata:audit');

        $collection->add_user_preference(
            \local_ecousp\profile::PREF_COORDINATOR_PROVINCE,
            'privacy:metadata:preference:coordinatorprovince'
        );
        return $collection;
    }

    /**
     * Export the province assigned to a provincial coordinator.
     *
     * @param int $userid
     */
    public static function export_user_preferences(int $userid): void {
        $province = get_user_preferences(\local_ecousp\profile::PREF_COORDINATOR_PROVINCE, null, $userid);
        if ($province !== null) {
            writer::export_user_preference(
                'local_ecousp',
                \local_ecousp\profile::PREF_COORDINATOR_PROVINCE,
                $province,
                get_string('privacy:metadata:preference:coordinatorprovince', 'local_ecousp')
            );
        }
    }

    /**
     * Contexts holding data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        foreach (['local_ecousp_review', 'local_ecousp_order', 'local_ecousp_certificate'] as $table) {
            $sql = "SELECT ctx.id
                      FROM {context} ctx
                      JOIN {{$table}} t ON t.courseid = ctx.instanceid AND ctx.contextlevel = :contextlevel
                     WHERE t.userid = :userid";
            $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_COURSE, 'userid' => $userid]);
        }
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND (EXISTS (SELECT 1 FROM {local_ecousp_audit} a WHERE a.userid = :userid)
                        OR EXISTS (SELECT 1 FROM {local_ecousp_trainer_req} r WHERE r.userid = :userid2))";
        $contextlist->add_from_sql($sql, ['contextlevel' => CONTEXT_SYSTEM, 'userid' => $userid, 'userid2' => $userid]);
        return $contextlist;
    }

    /**
     * Users holding data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context->contextlevel == CONTEXT_COURSE) {
            $params = ['courseid' => $context->instanceid];
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_ecousp_review} WHERE courseid = :courseid AND userid > 0',
                $params
            );
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_ecousp_order} WHERE courseid = :courseid AND userid > 0',
                $params
            );
            $userlist->add_from_sql(
                'userid',
                'SELECT userid FROM {local_ecousp_certificate} WHERE courseid = :courseid',
                $params
            );
        } else if ($context->contextlevel == CONTEXT_SYSTEM) {
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ecousp_audit} WHERE userid > 0', []);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {local_ecousp_trainer_req}', []);
        }
    }

    /**
     * Export the data of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context->contextlevel == CONTEXT_COURSE) {
                $params = ['courseid' => $context->instanceid, 'userid' => $userid];
                $reviews = $DB->get_records('local_ecousp_review', $params, 'id');
                if ($reviews) {
                    writer::with_context($context)->export_data(
                        [get_string('privacy:metadata:review', 'local_ecousp')],
                        (object) ['steps' => array_values(array_map(fn($r) => (object) [
                            'action' => $r->action,
                            'fromstate' => $r->fromstate,
                            'tostate' => $r->tostate,
                            'comment' => $r->reviewcomment,
                            'time' => transform::datetime($r->timecreated),
                        ], $reviews))]
                    );
                }
                $orders = $DB->get_records('local_ecousp_order', $params, 'id');
                if ($orders) {
                    writer::with_context($context)->export_data(
                        [get_string('privacy:metadata:order', 'local_ecousp')],
                        (object) ['orders' => array_values(array_map(fn($o) => (object) [
                            'amount' => $o->amount,
                            'currency' => $o->currency,
                            'status' => $o->status,
                            'gatewayref' => $o->gatewayref,
                            'receiptnumber' => $o->receiptnumber,
                            'time' => transform::datetime($o->timecreated),
                        ], $orders))]
                    );
                }
                $certificates = $DB->get_records('local_ecousp_certificate', $params, 'id');
                if ($certificates) {
                    writer::with_context($context)->export_data(
                        [get_string('privacy:metadata:certificate', 'local_ecousp')],
                        (object) ['certificates' => array_values(array_map(fn($c) => (object) [
                            'code' => $c->code,
                            'fullname' => $c->fullname,
                            'course' => $c->coursename,
                            'timecompleted' => transform::datetime($c->timecompleted),
                            'revoked' => transform::yesno(!empty($c->timerevoked)),
                        ], $certificates))]
                    );
                }
            } else if ($context->contextlevel == CONTEXT_SYSTEM) {
                $requests = $DB->get_records('local_ecousp_trainer_req', ['userid' => $userid], 'id');
                if ($requests) {
                    writer::with_context($context)->export_data(
                        [get_string('privacy:metadata:trainerreq', 'local_ecousp')],
                        (object) ['requests' => array_values(array_map(fn($r) => (object) [
                            'organisation' => $r->organisation,
                            'position' => $r->position,
                            'expertise' => $r->expertise,
                            'courseidea' => $r->courseidea,
                            'motivation' => $r->motivation,
                            'status' => $r->status,
                            'reviewcomment' => $r->reviewcomment,
                            'time' => transform::datetime($r->timecreated),
                        ], $requests))]
                    );
                }
                $entries = $DB->get_records('local_ecousp_audit', ['userid' => $userid], 'id');
                if ($entries) {
                    writer::with_context($context)->export_data(
                        [get_string('privacy:metadata:audit', 'local_ecousp')],
                        (object) ['entries' => array_values(array_map(fn($a) => (object) [
                            'area' => $a->area,
                            'action' => $a->action,
                            'time' => transform::datetime($a->timecreated),
                        ], $entries))]
                    );
                }
            }
        }
    }

    /**
     * Anonymise the data of every user in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        self::anonymise($context, null);
    }

    /**
     * Anonymise the data of one user in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::anonymise($context, [$userid]);
        }
    }

    /**
     * Anonymise the data of several users in one context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::anonymise($userlist->get_context(), $userlist->get_userids());
    }

    /**
     * Replace user references by 0 and clear free text.
     *
     * @param \context $context
     * @param int[]|null $userids Null means every user.
     */
    private static function anonymise(\context $context, ?array $userids): void {
        global $DB;
        if ($userids === []) {
            return;
        }
        $usersql = '';
        $params = [];
        if ($userids !== null) {
            [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $usersql = " AND userid $insql";
        }
        if ($context->contextlevel == CONTEXT_COURSE) {
            $params['courseid'] = $context->instanceid;
            $DB->execute("UPDATE {local_ecousp_review} SET userid = 0, reviewcomment = ''
                           WHERE courseid = :courseid $usersql", $params);
            $DB->execute("UPDATE {local_ecousp_order} SET userid = 0
                           WHERE courseid = :courseid $usersql", $params);
            $DB->execute("DELETE FROM {local_ecousp_certificate}
                           WHERE courseid = :courseid $usersql", $params);
        } else if ($context->contextlevel == CONTEXT_SYSTEM) {
            $DB->execute("UPDATE {local_ecousp_audit} SET userid = 0, info = ''
                           WHERE 1 = 1 $usersql", $params);
            // Requests to become a trainer are personal statements: removed.
            $DB->execute("DELETE FROM {local_ecousp_trainer_req} WHERE 1 = 1 $usersql", $params);
        }
    }
}
