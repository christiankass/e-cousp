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

namespace paygw_ecousp;

use paygw_ecousp\provider\base as provider;
use paygw_ecousp\provider\pawapay;

/**
 * Tests of the payment flow: checkout, delivery of the course, PawaPay answers.
 *
 * @package    paygw_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_ecousp\transaction
 * @covers     \paygw_ecousp\provider\pawapay
 * @covers     \paygw_ecousp\setup
 */
final class transaction_test extends \advanced_testcase {
    /**
     * A course sold 25 USD through the COUSP account.
     *
     * @param array $config Gateway configuration.
     * @return array [course, enrol instance, account]
     */
    protected function paid_course(array $config = []): array {
        global $DB;
        $account = setup::configure();
        if ($config) {
            $gateway = $account->get_gateways()['ecousp'];
            $gateway->set('config', json_encode($config + ['methods' => array_fill_keys(gateway::METHODS, 1)]));
            $gateway->save();
        }
        $course = $this->getDataGenerator()->create_course(['fullname' => 'Logistique']);
        $plugin = enrol_get_plugin('fee');
        $id = $plugin->add_instance($course, ['cost' => 25, 'currency' => 'USD', 'customint1' => $account->get('id'),
            'roleid' => $DB->get_field('role', 'id', ['shortname' => 'student'])]);
        return [$course, $DB->get_record('enrol', ['id' => $id]), $account];
    }

    public function test_setup_creates_test_account(): void {
        $this->resetAfterTest();
        $account = setup::configure();
        $this->assertSame(setup::ACCOUNT_IDNUMBER, $account->get('idnumber'));
        $this->assertTrue(enrol_is_enabled('fee'));
        $config = $account->get_gateways()['ecousp']->get_configuration();
        $this->assertSame('simulation', $config['provider']);
        // Running it again keeps the same account.
        $this->assertEquals($account->get('id'), setup::configure()->get('id'));
    }

    public function test_successful_payment_enrols_once(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        $this->assertTrue(gateway::is_available_for('enrol_fee', 'fee', $fee->id));

        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
        $this->assertEquals(25, (float) $tx->get('amount'));
        $this->assertSame('USD', $tx->get('currency'));
        $this->assertSame('simulation', $tx->get('provider'));
        $this->assertMatchesRegularExpression('/^ECP-\d{6}-[A-Z0-9]{6}$/', $tx->get('reference'));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));

        $tx->apply_result(['status' => provider::SUCCESS, 'providerref' => 'SIM-1']);
        $this->assertSame(transaction::STATUS_SUCCESS, $tx->get('status'));
        $this->assertNotEmpty($tx->get('paymentid'));
        $this->assertTrue(is_enrolled(\context_course::instance($course->id), $user));

        // A second notification changes nothing.
        $tx->apply_result(['status' => provider::SUCCESS]);
        $tx->apply_result(['status' => provider::FAILED]);
        $this->assertSame(transaction::STATUS_SUCCESS, (new transaction($tx->get('id')))->get('status'));
        $this->assertEquals(1, $DB->count_records('payments', ['userid' => $user->id]));
    }

    public function test_refused_payment_does_not_enrol(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'card', '243812345678', 'Logistique');
        $this->assertNull($tx->get('phone'), 'Card payments keep no phone number');
        $tx->apply_result(['status' => provider::FAILED, 'message' => 'Refused']);
        $this->assertSame(transaction::STATUS_FAILED, $tx->get('status'));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));
        $this->assertEquals(0, $DB->count_records('payments', ['userid' => $user->id]));
    }

    public function test_disabled_method_is_refused(): void {
        $this->resetAfterTest();
        $account = setup::configure();
        $gateway = $account->get_gateways()['ecousp'];
        $gateway->set('config', json_encode(['provider' => 'simulation', 'methods' => ['mpesa' => 1, 'card' => 0]]));
        $gateway->save();
        [, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'card', null, 'Logistique');
    }

    public function test_real_payments_blocked_until_enabled(): void {
        $this->resetAfterTest();
        set_config('enablerealpayments', 0, 'local_ecousp');
        [, $fee] = $this->paid_course(['provider' => 'pawapay', 'pawapaytoken' => 't']);
        $user = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
    }

    public function test_test_mode_refused_once_real_payments_enabled(): void {
        $this->resetAfterTest();
        [$course, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        // Test phase: a simulated payment started now...
        set_config('enablerealpayments', 0, 'local_ecousp');
        $pending = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');

        // ...then real payments are switched on while the account stays in simulation.
        set_config('enablerealpayments', 1, 'local_ecousp');
        $this->assertFalse(gateway::test_payments_allowed());
        try {
            transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
            $this->fail('A simulated payment must be refused once real payments are enabled');
        } catch (\moodle_exception $e) {
            $this->assertSame('errortestdisabled', $e->errorcode);
        }
        // The payment started earlier cannot be "approved" on the simulated screen any more.
        $pending->apply_result(['status' => provider::SUCCESS, 'providerref' => 'SIM-1']);
        $this->assertSame(transaction::STATUS_FAILED, $pending->get('status'));
        $this->assertSame('TEST_MODE_DISABLED', $pending->get('message'));
        $this->assertFalse(is_enrolled(\context_course::instance($course->id), $user));
    }

    public function test_pawapay_sandbox_is_a_test_without_cards(): void {
        $this->resetAfterTest();
        set_config('enablerealpayments', 0, 'local_ecousp');
        [, $fee] = $this->paid_course(['provider' => 'pawapaysandbox', 'pawapaytoken' => 't']);
        $user = $this->getDataGenerator()->create_user();
        // The sandbox moves no money, so it works before real payments are enabled.
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'airtel', '243973456789', 'Logistique');
        $this->assertSame('pawapaysandbox', $tx->get('provider'));
        $this->assertTrue($tx->is_test());
        $this->assertFalse($tx->is_simulation());

        // PawaPay takes no cards: the card is not offered, even when ticked.
        $config = ['provider' => 'pawapay', 'methods' => array_fill_keys(gateway::METHODS, 1)];
        $this->assertSame(['mpesa', 'orange', 'airtel'], gateway::enabled_methods($config));
        $this->assertSame(gateway::METHODS, gateway::enabled_methods(['provider' => 'simulation']));
        $this->expectException(\moodle_exception::class);
        transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'card', null, 'Logistique');
    }

    public function test_pending_payment_expires(): void {
        $this->resetAfterTest();
        [, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'orange', '243812345678', 'Logistique');
        $this->assertSame(transaction::STATUS_PENDING, $tx->refresh()->get('status'));
        global $DB;
        $DB->set_field(transaction::TABLE, 'timecreated', time() - 2 * DAYSECS, ['id' => $tx->get('id')]);
        $tx = new transaction($tx->get('id'));
        $this->assertSame(transaction::STATUS_CANCELLED, $tx->refresh()->get('status'));
    }

    /**
     * Numbers typed the Congolese and the international way.
     *
     * @return array
     */
    public static function phone_provider(): array {
        return [
            'local with 0' => ['0812345678', '243812345678'],
            'without 0' => ['812345678', '243812345678'],
            'international' => ['+243 81 234 56 78', '243812345678'],
            'with 00' => ['00243 99 765 4321', '243997654321'],
            'abroad' => ['+33 6 12 34 56 78', '33612345678'],
            'too short' => ['12', null],
            'letters' => ['abc', null],
        ];
    }

    /**
     * Phone numbers are normalised to international digits.
     *
     * @dataProvider phone_provider
     * @param string $typed
     * @param string|null $expected
     */
    public function test_normalise_phone(string $typed, ?string $expected): void {
        $this->assertSame($expected, transaction::normalise_phone($typed));
    }

    public function test_mask_phone(): void {
        $this->assertSame('+243 81 ••• 5678', transaction::mask_phone('243812345678'));
    }

    /**
     * PawaPay provider whose API calls are recorded and answered by the test.
     *
     * @param bool $sandbox
     * @return pawapay
     */
    protected function fake_pawapay(bool $sandbox = false): pawapay {
        return new class (['pawapaytoken' => 't'], $sandbox) extends pawapay {
            /** @var array Next answer: HTTP code and body. */
            public array $answer = [200, []];
            /** @var array Requests sent. */
            public array $sent = [];

            /**
             * Records the request and returns the prepared answer.
             *
             * @param string $method
             * @param string $path
             * @param array|null $data
             * @return array
             */
            protected function request(string $method, string $path, ?array $data = null): array {
                $this->sent[] = [$method, $path, $data];
                return $this->answer;
            }
        };
    }

    public function test_pawapay_start_and_check(): void {
        $this->resetAfterTest();
        set_config('enablerealpayments', 1, 'local_ecousp');
        [, $fee] = $this->paid_course(['provider' => 'pawapay', 'pawapaytoken' => 't']);
        $user = $this->getDataGenerator()->create_user();
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243813456789', 'Logistique');
        $this->assertSame('pawapay', $tx->get('provider'));
        $this->assertFalse($tx->is_test());
        $depositid = pawapay::deposit_id($tx->get('reference'));

        $provider = $this->fake_pawapay();
        $provider->answer = [200, ['depositId' => $depositid, 'status' => 'ACCEPTED']];
        $url = $provider->start($tx);
        $this->assertStringContainsString('/payment/gateway/ecousp/return.php', $url->out(false));
        [$method, $path, $sent] = $provider->sent[0];
        $this->assertSame(['POST', '/v2/deposits'], [$method, $path]);
        $this->assertSame($depositid, $sent['depositId']);
        $this->assertSame(['type' => 'MMO', 'accountDetails' => ['phoneNumber' => '243813456789',
            'provider' => 'VODACOM_MPESA_COD']], $sent['payer']);
        $this->assertSame(['25', 'USD'], [$sent['amount'], $sent['currency']]);
        $this->assertMatchesRegularExpression('/^[a-zA-Z0-9 ]{4,22}$/', $sent['customerMessage']);
        $this->assertSame($tx->get('reference'), $sent['clientReferenceId']);
        // While pending, the deposit id is kept so that the callback finds the payment.
        $this->assertSame($depositid, (new transaction($tx->get('id')))->get('providerref'));

        $provider->answer = [200, ['status' => 'FOUND', 'data' => ['depositId' => $depositid, 'status' => 'PROCESSING']]];
        $this->assertSame(provider::PENDING, $provider->check($tx)['status']);
        $this->assertSame(['GET', '/v2/deposits/' . $depositid], array_slice($provider->sent[1], 0, 2));

        $provider->answer = [200, ['status' => 'FOUND', 'data' => ['status' => 'COMPLETED', 'amount' => '5.00',
            'currency' => 'USD']]];
        $this->assertSame(provider::FAILED, $provider->check($tx)['status'], 'A smaller amount is refused');

        $provider->answer = [200, ['status' => 'FOUND', 'data' => ['status' => 'COMPLETED', 'amount' => '25.00',
            'currency' => 'CDF']]];
        $this->assertSame(provider::FAILED, $provider->check($tx)['status'], 'Another currency is refused');

        $provider->answer = [200, ['status' => 'FOUND', 'data' => ['status' => 'COMPLETED', 'amount' => '25.00',
            'currency' => 'USD', 'providerTransactionId' => 'MP123']]];
        $result = $provider->check($tx);
        $this->assertSame(provider::SUCCESS, $result['status']);
        $this->assertSame('MP123', $result['providerref']);

        $provider->answer = [200, ['status' => 'FOUND', 'data' => ['status' => 'FAILED',
            'failureReason' => ['failureCode' => 'INSUFFICIENT_BALANCE']]]];
        $this->assertSame([provider::FAILED, 'INSUFFICIENT_BALANCE'], array_values(array_intersect_key(
            $provider->check($tx),
            ['status' => 1, 'message' => 1]
        )));

        // Unknown to PawaPay: still pending at first, failed once it can no longer arrive.
        $provider->answer = [200, ['status' => 'NOT_FOUND']];
        $this->assertSame(provider::PENDING, $provider->check($tx)['status']);
        $tx->set('timecreated', time() - HOURSECS);
        $this->assertSame(provider::FAILED, $provider->check($tx)['status']);

        // No answer at all: nothing is decided.
        $provider->answer = [0, []];
        $this->assertSame(provider::PENDING, $provider->check($tx)['status']);

        // Applying the success enrols the learner and keeps the operator reference.
        $tx = new transaction($tx->get('id'));
        $tx->apply_result(['status' => provider::SUCCESS, 'providerref' => 'MP123']);
        $this->assertTrue(is_enrolled(\context_course::instance($fee->courseid), $user));
        $this->assertSame('MP123', $tx->get('providerref'));

        $provider->answer = [400, ['status' => 'REJECTED', 'failureReason' => ['failureCode' => 'INVALID_PHONE_NUMBER']]];
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessageMatches('/INVALID_PHONE_NUMBER/');
        $provider->start($tx);
    }

    public function test_pawapay_deposit_id_and_amounts(): void {
        $this->resetAfterTest();
        $id = pawapay::deposit_id('ECP-261204-ABC123');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $id);
        $this->assertSame($id, pawapay::deposit_id('ECP-261204-ABC123'), 'Always the same id for a payment');
        $this->assertNotSame($id, pawapay::deposit_id('ECP-261204-ABC124'));

        $pattern = '/^([0]|([1-9][0-9]{0,17}))([.][0-9]{0,3}[1-9])?$/';
        foreach (
            [[25, 'USD', '25'], [25.5, 'USD', '25.5'], [25.25, 'USD', '25.25'], [10.999, 'USD', '11'],
                [50000, 'CDF', '50000'], [49998.4, 'CDF', '49999']] as [$amount, $currency, $expected]
        ) {
            $formatted = pawapay::format_amount($amount, $currency);
            $this->assertSame($expected, $formatted);
            $this->assertMatchesRegularExpression($pattern, $formatted);
        }
    }

    public function test_pawapay_unknown_operator_is_refused(): void {
        $this->resetAfterTest();
        [, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'card', null, 'Logistique');
        $this->expectException(\moodle_exception::class);
        $this->fake_pawapay(true)->start($tx);
    }

    public function test_privacy_export_and_delete(): void {
        global $DB;
        $this->resetAfterTest();
        [, $fee] = $this->paid_course();
        $user = $this->getDataGenerator()->create_user();
        transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
        $contexts = \paygw_ecousp\privacy\provider::get_contexts_for_userid($user->id)->get_contextids();
        $this->assertEquals([\context_user::instance($user->id)->id], array_values($contexts));
        \paygw_ecousp\privacy\provider::delete_data_for_all_users_in_context(\context_user::instance($user->id));
        $this->assertEquals(0, $DB->count_records(transaction::TABLE, ['userid' => $user->id]));
    }
}
