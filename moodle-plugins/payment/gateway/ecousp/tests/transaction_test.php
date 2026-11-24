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
use paygw_ecousp\provider\cinetpay;

/**
 * Tests of the payment flow: checkout, delivery of the course, CinetPay answers.
 *
 * @package    paygw_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \paygw_ecousp\transaction
 * @covers     \paygw_ecousp\provider\cinetpay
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
        [, $fee] = $this->paid_course(['provider' => 'cinetpay', 'cinetpayapikey' => 'k', 'cinetpaysiteid' => '1']);
        $user = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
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

    public function test_cinetpay_check_validates_amount_and_currency(): void {
        $this->resetAfterTest();
        set_config('enablerealpayments', 1, 'local_ecousp');
        [$course, $fee] = $this->paid_course(['provider' => 'cinetpay', 'cinetpayapikey' => 'k', 'cinetpaysiteid' => '1',
            'cinetpaysecret' => 's']);
        $user = $this->getDataGenerator()->create_user();
        $tx = transaction::create_for('enrol_fee', 'fee', $fee->id, $user->id, 'mpesa', '243812345678', 'Logistique');
        $this->assertSame('cinetpay', $tx->get('provider'));

        $provider = new class (['cinetpayapikey' => 'k', 'cinetpaysiteid' => '1', 'cinetpaysecret' => 's']) extends cinetpay {
            /** @var array Next answer. */
            public array $answer = [];
            /** @var array Requests sent. */
            public array $sent = [];

            /**
             * Records the request and returns the prepared answer.
             *
             * @param string $url
             * @param array $data
             * @return array
             */
            protected function post(string $url, array $data): array {
                $this->sent[] = [$url, $data];
                return $this->answer;
            }
        };

        $provider->answer = ['code' => '201', 'data' => ['payment_url' => 'https://checkout.cinetpay.com/payment/x',
            'payment_token' => 'tok']];
        $url = $provider->start($tx);
        $this->assertSame('https://checkout.cinetpay.com/payment/x', $url->out(false));
        $this->assertSame('MOBILE_MONEY', $provider->sent[0][1]['channels']);
        $this->assertSame($tx->get('reference'), $provider->sent[0][1]['transaction_id']);
        $this->assertEquals(25, $provider->sent[0][1]['amount']);

        $provider->answer = ['code' => '662', 'data' => ['status' => 'WAITING_FOR_CUSTOMER_PAYMENT']];
        $this->assertSame(provider::PENDING, $provider->check($tx)['status']);

        $provider->answer = ['code' => '00', 'data' => ['status' => 'ACCEPTED', 'amount' => '5', 'currency' => 'USD']];
        $this->assertSame(provider::FAILED, $provider->check($tx)['status'], 'A smaller amount is refused');

        $provider->answer = ['code' => '00', 'data' => ['status' => 'ACCEPTED', 'amount' => '25', 'currency' => 'CDF']];
        $this->assertSame(provider::FAILED, $provider->check($tx)['status'], 'Another currency is refused');

        $provider->answer = ['code' => '00', 'data' => ['status' => 'ACCEPTED', 'amount' => '25', 'currency' => 'USD',
            'operator_id' => 'MP123']];
        $result = $provider->check($tx);
        $this->assertSame(provider::SUCCESS, $result['status']);
        $this->assertSame('MP123', $result['providerref']);

        $provider->answer = ['code' => '600', 'data' => ['status' => 'REFUSED']];
        $this->assertSame(provider::FAILED, $provider->check($tx)['status']);

        $provider->answer = ['code' => '608', 'description' => 'Bad key'];
        $this->expectException(\moodle_exception::class);
        $provider->start($tx);
    }

    public function test_cinetpay_token_and_amounts(): void {
        $provider = new cinetpay(['cinetpaysecret' => 'secret']);
        $post = ['cpm_site_id' => '1', 'cpm_trans_id' => 'ECP-1', 'cpm_amount' => '100'];
        $token = hash_hmac('sha256', '1ECP-1100', 'secret');
        $this->assertTrue($provider->verify_token($post, $token));
        $this->assertFalse($provider->verify_token($post, 'forged'));
        $this->assertFalse((new cinetpay([]))->verify_token($post, $token));

        $this->assertSame(50000, cinetpay::format_amount(49998, 'CDF'));
        $this->assertSame(25.5, cinetpay::format_amount(25.5, 'USD'));
        $this->assertSame('Formation Ebola', cinetpay::clean_description('Formation <Ebola>'));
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
