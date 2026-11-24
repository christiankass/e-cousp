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
 * Tests of course prices.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\pricing
 */
final class pricing_test extends \advanced_testcase {
    /**
     * A payment account for the prices.
     *
     * @return int
     */
    protected function account(): int {
        global $DB;
        // The e-COUSP gateway, when installed, has already created the COUSP account.
        if ($id = $DB->get_field('payment_accounts', 'id', ['idnumber' => 'ecousp', 'archived' => 0])) {
            return (int) $id;
        }
        $account = new \core_payment\account(0, (object) ['name' => 'COUSP', 'idnumber' => 'ecousp',
            'contextid' => \context_system::instance()->id, 'enabled' => 1]);
        $account->create();
        return (int) $account->get('id');
    }

    public function test_apply_paid_price(): void {
        global $DB;
        $this->resetAfterTest();
        $accountid = $this->account();
        $course = $this->getDataGenerator()->create_course();
        $self = enrol_get_plugin('self');
        $self->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);

        $this->assertTrue(pricing::apply($course->id, 'paid', 25, 'USD'));
        $fee = pricing::get_fee($course->id);
        $this->assertEquals(25, (float) $fee->cost);
        $this->assertSame('USD', $fee->currency);
        $this->assertEquals($accountid, $fee->customint1);
        $this->assertNotEmpty(pricing::get_price_label($course->id));
        // A paid course cannot be joined for free any more.
        $this->assertFalse($DB->record_exists('enrol', ['courseid' => $course->id, 'enrol' => 'self',
            'status' => ENROL_INSTANCE_ENABLED]));

        // New price, same instance.
        pricing::apply($course->id, 'paid', 30, 'CDF');
        $this->assertEquals(1, $DB->count_records('enrol', ['courseid' => $course->id, 'enrol' => 'fee']));
        $this->assertSame('CDF', pricing::get_fee($course->id)->currency);

        // Becoming free disables the payment.
        pricing::apply($course->id, 'free', 0, 'USD');
        $this->assertNull(pricing::get_fee($course->id));
        $this->assertNull(pricing::get_price_label($course->id));
    }

    public function test_mixed_keeps_self_enrolment(): void {
        global $DB;
        $this->resetAfterTest();
        $this->account();
        $course = $this->getDataGenerator()->create_course();
        enrol_get_plugin('self')->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        pricing::apply($course->id, 'mixed', 15, 'USD');
        $this->assertNotNull(pricing::get_fee($course->id));
        $this->assertTrue($DB->record_exists('enrol', ['courseid' => $course->id, 'enrol' => 'self',
            'status' => ENROL_INSTANCE_ENABLED]));
    }

    public function test_no_account(): void {
        global $DB;
        $this->resetAfterTest();
        $DB->delete_records('payment_gateways');
        $DB->delete_records('payment_accounts');
        $course = $this->getDataGenerator()->create_course();
        $this->assertFalse(pricing::apply($course->id, 'paid', 25, 'USD'));
        $this->assertNull(pricing::get_fee($course->id));
    }

    public function test_currency_options(): void {
        $this->resetAfterTest();
        set_config('currencies', 'USD,CDF', 'local_ecousp');
        $this->assertSame(['USD', 'CDF'], array_keys(pricing::get_currency_options()));
    }
}
