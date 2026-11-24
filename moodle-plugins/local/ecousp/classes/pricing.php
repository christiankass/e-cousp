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
 * Price of paid courses, kept in Moodle's "Enrolment on payment" method (enrol_fee).
 *
 * The catalogue sheet sets the price; the catalogue, the course page and the checkout
 * read it from the enrolment instance, so there is a single source of truth.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pricing {
    /** @var string[] Access types sold through a payment. */
    public const PAID_ACCESS = ['paid', 'mixed'];

    /**
     * Enabled "Enrolment on payment" instance of a course.
     *
     * @param int $courseid
     * @return \stdClass|null
     */
    public static function get_fee(int $courseid): ?\stdClass {
        global $DB;
        if (!enrol_is_enabled('fee')) {
            return null;
        }
        $instances = $DB->get_records(
            'enrol',
            ['courseid' => $courseid, 'enrol' => 'fee', 'status' => ENROL_INSTANCE_ENABLED],
            'sortorder, id',
            '*',
            0,
            1
        );
        $fee = reset($instances);
        return $fee && (float) $fee->cost > 0 ? $fee : null;
    }

    /**
     * Price of a course as text, e.g. "25,00 $US", or null for a course without price.
     *
     * @param int $courseid
     * @return string|null
     */
    public static function get_price_label(int $courseid): ?string {
        $fee = self::get_fee($courseid);
        return $fee ? \core_payment\helper::get_cost_as_string((float) $fee->cost, $fee->currency) : null;
    }

    /**
     * Where a learner pays for a course: the e-COUSP checkout when the account offers it,
     * otherwise Moodle's enrolment page.
     *
     * @param \stdClass $fee Instance from {@see get_fee()}.
     * @param string $description
     * @return \moodle_url
     */
    public static function get_pay_url(\stdClass $fee, string $description): \moodle_url {
        if (class_exists('\paygw_ecousp\gateway') && \paygw_ecousp\gateway::is_available_for('enrol_fee', 'fee', (int) $fee->id)) {
            return \paygw_ecousp\gateway::checkout_url('enrol_fee', 'fee', (int) $fee->id, $description);
        }
        return new \moodle_url('/enrol/index.php', ['id' => $fee->courseid]);
    }

    /**
     * Currencies offered on the catalogue sheet.
     *
     * @return array Code => name.
     */
    public static function get_currency_options(): array {
        $wanted = array_filter(array_map('trim', explode(',', (string) get_config('local_ecousp', 'currencies'))));
        $supported = \core_payment\helper::get_supported_currencies();
        $options = [];
        foreach ($wanted ?: ['USD', 'CDF'] as $code) {
            $code = strtoupper($code);
            if (isset($supported[$code])) {
                $options[$code] = $supported[$code];
            }
        }
        return $options ?: ['USD' => 'USD'];
    }

    /**
     * Payment account used for new prices: the COUSP account, or the first enabled one.
     *
     * @return int|null
     */
    public static function get_default_account_id(): ?int {
        global $DB;
        $accounts = $DB->get_records('payment_accounts', ['enabled' => 1, 'archived' => 0], 'id');
        foreach ($accounts as $account) {
            if ($account->idnumber === 'ecousp') {
                return (int) $account->id;
            }
        }
        return $accounts ? (int) reset($accounts)->id : null;
    }

    /**
     * Applies the access type and price of a course to its enrolment methods.
     *
     * Paid or mixed: an "Enrolment on payment" instance carries the price. Paid only:
     * self enrolment is disabled, so the course cannot be joined for free. Free or
     * private: the payment instance is disabled.
     *
     * @param int $courseid
     * @param string $accesstype
     * @param float $cost
     * @param string $currency
     * @return bool False when a price was asked but no payment account exists.
     */
    public static function apply(int $courseid, string $accesstype, float $cost, string $currency): bool {
        global $DB;
        $course = get_course($courseid);
        $fee = enrol_get_plugin('fee');
        $existing = $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'fee'], 'sortorder, id');
        $instance = reset($existing) ?: null;

        if (!in_array($accesstype, self::PAID_ACCESS, true) || $cost <= 0) {
            if ($instance && $instance->status == ENROL_INSTANCE_ENABLED) {
                $fee->update_status($instance, ENROL_INSTANCE_DISABLED);
            }
            return true;
        }

        $accountid = $instance && $instance->customint1 ? (int) $instance->customint1 : self::get_default_account_id();
        if (!$fee || !$accountid) {
            return false;
        }
        \core\plugininfo\enrol::enable_plugin('fee', 1);
        $fields = [
            'cost' => format_float($cost, 2, false),
            'currency' => $currency,
            'customint1' => $accountid,
            'roleid' => $fee->get_config('roleid') ?: $DB->get_field('role', 'id', ['shortname' => 'student']),
            'status' => ENROL_INSTANCE_ENABLED,
        ];
        if ($instance) {
            $fee->update_instance($instance, (object) ($fields + (array) $instance));
            if ($instance->status != ENROL_INSTANCE_ENABLED) {
                $fee->update_status($instance, ENROL_INSTANCE_ENABLED);
            }
        } else {
            $fee->add_instance($course, $fields);
        }

        if ($accesstype === 'paid') {
            $self = enrol_get_plugin('self');
            foreach (
                $DB->get_records('enrol', ['courseid' => $courseid, 'enrol' => 'self',
                    'status' => ENROL_INSTANCE_ENABLED]) as $selfinstance
            ) {
                $self->update_status($selfinstance, ENROL_INSTANCE_DISABLED);
            }
        }
        return true;
    }
}
