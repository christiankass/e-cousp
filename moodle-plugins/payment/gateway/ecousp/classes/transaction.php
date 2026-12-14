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

use core_payment\helper;
use paygw_ecousp\provider\base as provider;

/**
 * One payment attempt: created when the payer confirms the checkout, final once paid,
 * refused or abandoned.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class transaction extends \core\persistent {
    /** @var string Table name. */
    const TABLE = 'paygw_ecousp_tx';

    /** @var string Waiting for the payer or the operator. */
    const STATUS_PENDING = 'pending';
    /** @var string Paid; the order was delivered. */
    const STATUS_SUCCESS = 'success';
    /** @var string Refused by the operator or the bank. */
    const STATUS_FAILED = 'failed';
    /** @var string Abandoned by the payer, or expired. */
    const STATUS_CANCELLED = 'cancelled';

    /** @var string[] Providers with which no money moves. */
    const TEST_PROVIDERS = ['simulation', 'pawapaysandbox'];

    /** @var int A pending payment older than this is considered abandoned. */
    const EXPIRY = DAYSECS;

    /**
     * Fields of the table.
     *
     * @return array
     */
    protected static function define_properties() {
        return [
            'reference' => ['type' => PARAM_ALPHANUMEXT],
            'userid' => ['type' => PARAM_INT],
            'accountid' => ['type' => PARAM_INT],
            'component' => ['type' => PARAM_COMPONENT],
            'paymentarea' => ['type' => PARAM_AREA],
            'itemid' => ['type' => PARAM_INT],
            'description' => ['type' => PARAM_TEXT, 'null' => NULL_ALLOWED, 'default' => null],
            'amount' => ['type' => PARAM_FLOAT],
            'currency' => ['type' => PARAM_ALPHA],
            'provider' => ['type' => PARAM_ALPHA],
            'method' => ['type' => PARAM_ALPHA, 'choices' => gateway::METHODS],
            'phone' => ['type' => PARAM_RAW, 'null' => NULL_ALLOWED, 'default' => null],
            'status' => ['type' => PARAM_ALPHA, 'default' => self::STATUS_PENDING,
                'choices' => [self::STATUS_PENDING, self::STATUS_SUCCESS, self::STATUS_FAILED, self::STATUS_CANCELLED]],
            'providerref' => ['type' => PARAM_TEXT, 'null' => NULL_ALLOWED, 'default' => null],
            'message' => ['type' => PARAM_TEXT, 'null' => NULL_ALLOWED, 'default' => null],
            'paymentid' => ['type' => PARAM_INT, 'null' => NULL_ALLOWED, 'default' => null],
        ];
    }

    /**
     * Starts a payment of an item by a user.
     *
     * The amount and the currency come from the item itself (never from the browser).
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param int $userid
     * @param string $method One of {@see gateway::METHODS}.
     * @param string|null $phone Mobile money number.
     * @param string $description
     * @return transaction
     */
    public static function create_for(
        string $component,
        string $paymentarea,
        int $itemid,
        int $userid,
        string $method,
        ?string $phone,
        string $description
    ): transaction {
        $payable = helper::get_payable($component, $paymentarea, $itemid);
        $config = helper::get_gateway_configuration($component, $paymentarea, $itemid, 'ecousp');
        $provider = provider::for_config($config);
        if (!$provider->is_test() && !gateway::real_payments_enabled()) {
            throw new \moodle_exception('errorrealdisabled', 'paygw_ecousp');
        }
        if ($provider->is_test() && !gateway::test_payments_allowed()) {
            throw new \moodle_exception('errortestdisabled', 'paygw_ecousp');
        }
        if (!in_array($method, gateway::enabled_methods($config), true)) {
            throw new \moodle_exception('errormethod', 'paygw_ecousp');
        }
        $surcharge = helper::get_gateway_surcharge('ecousp');
        $tx = new self(0, (object) [
            'reference' => self::new_reference(),
            'userid' => $userid,
            'accountid' => $payable->get_account_id(),
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'description' => \core_text::substr($description, 0, 255),
            'amount' => helper::get_rounded_cost($payable->get_amount(), $payable->get_currency(), $surcharge),
            'currency' => $payable->get_currency(),
            'provider' => $provider->get_name(),
            'method' => $method,
            'phone' => in_array($method, gateway::MOBILE_METHODS, true) ? $phone : null,
        ]);
        return $tx->create();
    }

    /**
     * A reference that is unique and easy to read on the phone: ECP-YYMMDD-XXXXXX.
     *
     * @return string
     */
    public static function new_reference(): string {
        do {
            $reference = 'ECP-' . date('ymd') . '-' . strtoupper(random_string(6));
        } while (self::record_exists_select('reference = ?', [$reference]));
        return $reference;
    }

    /**
     * Transaction with a given reference.
     *
     * @param string $reference
     * @return transaction|null
     */
    public static function get_by_reference(string $reference): ?transaction {
        return self::get_record(['reference' => $reference]) ?: null;
    }

    /**
     * Provider of this transaction, with the configuration of its payment account.
     *
     * @return provider
     */
    public function get_provider_instance(): provider {
        $config = [];
        $gateways = (new \core_payment\account($this->get('accountid')))->get_gateways();
        if (isset($gateways['ecousp'])) {
            $config = $gateways['ecousp']->get_configuration();
        }
        $config['provider'] = $this->get('provider');
        return provider::for_config($config);
    }

    /**
     * Whether a user may see this transaction: its payer, or a payments manager.
     *
     * @param int $userid
     * @return bool
     */
    public function can_view(int $userid): bool {
        return (int) $this->get('userid') === $userid
            || has_capability('paygw/ecousp:viewtransactions', \context_system::instance(), $userid);
    }


    /**
     * Whether the transaction will not change any more.
     *
     * @return bool
     */
    public function is_final(): bool {
        return $this->get('status') !== self::STATUS_PENDING;
    }

    /**
     * Whether the transaction was made in test mode.
     *
     * @return bool
     */
    public function is_test(): bool {
        return in_array($this->get('provider'), self::TEST_PROVIDERS, true);
    }

    /**
     * Whether the transaction is answered on the simulated operator screen.
     *
     * @return bool
     */
    public function is_simulation(): bool {
        return $this->get('provider') === 'simulation';
    }

    /**
     * Applies an answer of the provider ({@see provider::check()}).
     *
     * A successful payment is recorded with the core payment API and the order is
     * delivered (the learner is enrolled) exactly once, even when the provider
     * notifies several times at once.
     *
     * @param array $result Keys: status, providerref, message.
     * @return transaction The transaction as stored after the update.
     */
    public function apply_result(array $result): transaction {
        $lock = \core\lock\lock_config::get_lock_factory('paygw_ecousp')->get_lock('tx' . $this->get('id'), 30);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            $this->read();
            if ($this->is_final() || ($result['status'] ?? '') === provider::PENDING) {
                return $this;
            }
            if ($result['status'] === provider::SUCCESS && $this->is_test() && !gateway::test_payments_allowed()) {
                // A test payment started before real payments were switched on never enrols.
                $result = ['status' => provider::FAILED, 'message' => 'TEST_MODE_DISABLED'];
            }
            if (!empty($result['providerref'])) {
                $this->set('providerref', \core_text::substr($result['providerref'], 0, 100));
            }
            $this->set('message', \core_text::substr((string) ($result['message'] ?? ''), 0, 255) ?: null);
            if ($result['status'] === provider::SUCCESS) {
                $paymentid = helper::save_payment(
                    $this->get('accountid'),
                    $this->get('component'),
                    $this->get('paymentarea'),
                    $this->get('itemid'),
                    $this->get('userid'),
                    (float) $this->get('amount'),
                    $this->get('currency'),
                    'ecousp'
                );
                $this->set('paymentid', $paymentid);
                $this->set('status', self::STATUS_SUCCESS);
                $this->save();
                helper::deliver_order(
                    $this->get('component'),
                    $this->get('paymentarea'),
                    $this->get('itemid'),
                    $paymentid,
                    $this->get('userid')
                );
            } else {
                $status = $result['status'] === self::STATUS_CANCELLED ? self::STATUS_CANCELLED : self::STATUS_FAILED;
                $this->set('status', $status);
                $this->save();
            }
            return $this;
        } finally {
            $lock->release();
        }
    }

    /**
     * Asks the provider again for a pending transaction.
     *
     * @return transaction
     */
    public function refresh(): transaction {
        if ($this->is_final()) {
            return $this;
        }
        try {
            $result = $this->get_provider_instance()->check($this);
        } catch (\Throwable $e) {
            debugging('paygw_ecousp: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return $this;
        }
        if ($result['status'] === provider::PENDING && $this->get('timecreated') < time() - self::EXPIRY) {
            $result = ['status' => self::STATUS_CANCELLED, 'message' => 'EXPIRED'];
        }
        return $this->apply_result($result);
    }

    /**
     * Transactions of a user, newest first.
     *
     * @param int $userid
     * @return transaction[]
     */
    public static function get_for_user(int $userid): array {
        return self::get_records(['userid' => $userid], 'timecreated', 'DESC');
    }

    /**
     * Data for the receipt and the history lists.
     *
     * @return array
     */
    public function export(): array {
        $status = $this->get('status');
        $phone = (string) $this->get('phone');
        return [
            'reference' => $this->get('reference'),
            'description' => format_string((string) $this->get('description')),
            'amount' => helper::get_cost_as_string((float) $this->get('amount'), $this->get('currency')),
            'method' => get_string('method_' . $this->get('method'), 'paygw_ecousp'),
            'methodkey' => $this->get('method'),
            'phone' => $phone !== '' ? self::mask_phone($phone) : false,
            'status' => get_string('status_' . $status, 'paygw_ecousp'),
            'statuskey' => $status,
            'issuccess' => $status === self::STATUS_SUCCESS,
            'ispending' => $status === self::STATUS_PENDING,
            'date' => userdate($this->get('timecreated'), get_string('strftimedatetimeshort', 'langconfig')),
            'istest' => $this->is_test(),
            'providerref' => $this->get('providerref') ?: false,
            'receipturl' => (new \moodle_url('/payment/gateway/ecousp/receipt.php', ['ref' => $this->get('reference')]))
                ->out(false),
            'returnurl' => (new \moodle_url('/payment/gateway/ecousp/return.php', ['ref' => $this->get('reference')]))->out(false),
        ];
    }

    /**
     * Phone number with the middle digits hidden: +243 81 ••• 4567.
     *
     * @param string $phone
     * @return string
     */
    public static function mask_phone(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strlen($digits) < 7) {
            return $phone;
        }
        return '+' . substr($digits, 0, 3) . ' ' . substr($digits, 3, 2) . ' ••• ' . substr($digits, -4);
    }

    /**
     * Normalises a mobile money number to international digits: 243812345678.
     *
     * Numbers typed the Congolese way (0812345678 or 812345678) get the +243 prefix.
     *
     * @param string $phone
     * @return string|null Null when the number is not valid.
     */
    public static function normalise_phone(string $phone): ?string {
        $digits = preg_replace('/\D+/', '', $phone);
        if (str_starts_with(trim($phone), '00')) {
            $digits = substr($digits, 2);
        } else if (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = '243' . substr($digits, 1);
        } else if (strlen($digits) === 9) {
            $digits = '243' . $digits;
        }
        return preg_match('/^[1-9]\d{8,14}$/', $digits) ? $digits : null;
    }
}
