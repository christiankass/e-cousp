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

namespace paygw_ecousp\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API: payment attempts are personal data of the payer, kept in the user context.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_payment\privacy\paygw_provider,
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Table of the transactions. */
    const TABLE = 'paygw_ecousp_tx';

    /**
     * Data stored and sent to the provider.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table(self::TABLE, [
            'reference' => 'privacy:metadata:tx:reference',
            'userid' => 'privacy:metadata:tx:userid',
            'description' => 'privacy:metadata:tx:description',
            'amount' => 'privacy:metadata:tx:amount',
            'currency' => 'privacy:metadata:tx:currency',
            'method' => 'privacy:metadata:tx:method',
            'phone' => 'privacy:metadata:tx:phone',
            'status' => 'privacy:metadata:tx:status',
            'timecreated' => 'privacy:metadata:tx:timecreated',
        ], 'privacy:metadata:tx');
        $collection->add_external_location_link('cinetpay', [
            'firstname' => 'privacy:metadata:cinetpay:firstname',
            'lastname' => 'privacy:metadata:cinetpay:lastname',
            'email' => 'privacy:metadata:cinetpay:email',
            'phone' => 'privacy:metadata:cinetpay:phone',
            'amount' => 'privacy:metadata:cinetpay:amount',
        ], 'privacy:metadata:cinetpay');
        return $collection;
    }

    /**
     * Contexts holding data of a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql("SELECT ctx.id FROM {context} ctx
                                      JOIN {" . self::TABLE . "} t ON t.userid = ctx.instanceid AND ctx.contextlevel = :level
                                     WHERE t.userid = :userid", ['level' => CONTEXT_USER, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            $userlist->add_from_sql(
                'userid',
                "SELECT userid FROM {" . self::TABLE . "} WHERE userid = :userid",
                ['userid' => $context->instanceid]
            );
        }
    }

    /**
     * Exports the payment attempts of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_user || $context->instanceid != $contextlist->get_user()->id) {
                continue;
            }
            $rows = [];
            foreach ($DB->get_records(self::TABLE, ['userid' => $context->instanceid], 'timecreated') as $tx) {
                $rows[] = self::export_row($tx);
            }
            if ($rows) {
                writer::with_context($context)->export_data(
                    [get_string('pluginname', 'paygw_ecousp')],
                    (object) ['transactions' => $rows]
                );
            }
        }
    }

    /**
     * Deletes all the data in a context.
     *
     * @param \context $context
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        if ($context instanceof \context_user) {
            $DB->delete_records(self::TABLE, ['userid' => $context->instanceid]);
        }
    }

    /**
     * Deletes the data of a user.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && $context->instanceid == $contextlist->get_user()->id) {
                $DB->delete_records(self::TABLE, ['userid' => $context->instanceid]);
            }
        }
    }

    /**
     * Deletes the data of several users in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;
        $context = $userlist->get_context();
        if ($context instanceof \context_user && in_array($context->instanceid, $userlist->get_userids())) {
            $DB->delete_records(self::TABLE, ['userid' => $context->instanceid]);
        }
    }

    /**
     * Exports the gateway data of a payment, with the core payment data.
     *
     * @param \context $context
     * @param array $subcontext
     * @param \stdClass $payment
     */
    public static function export_payment_data(\context $context, array $subcontext, \stdClass $payment) {
        global $DB;
        $tx = $DB->get_record(self::TABLE, ['paymentid' => $payment->id]);
        if ($tx) {
            $subcontext[] = get_string('gatewayname', 'paygw_ecousp');
            writer::with_context($context)->export_data($subcontext, (object) self::export_row($tx));
        }
    }

    /**
     * Deletes the gateway data of payments.
     *
     * @param string $paymentsql SQL returning payment ids.
     * @param array $paymentparams
     */
    public static function delete_data_for_payment_sql(string $paymentsql, array $paymentparams) {
        global $DB;
        $DB->delete_records_select(self::TABLE, "paymentid IN ($paymentsql)", $paymentparams);
    }

    /**
     * One transaction as exported.
     *
     * @param \stdClass $tx
     * @return array
     */
    protected static function export_row(\stdClass $tx): array {
        return [
            'reference' => $tx->reference,
            'description' => $tx->description,
            'amount' => $tx->amount,
            'currency' => $tx->currency,
            'method' => $tx->method,
            'phone' => $tx->phone,
            'status' => $tx->status,
            'timecreated' => transform::datetime($tx->timecreated),
        ];
    }
}
