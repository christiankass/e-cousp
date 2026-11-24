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

namespace paygw_ecousp\provider;

use paygw_ecousp\transaction;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * CinetPay: mobile money (M-Pesa, Orange Money, Airtel Money) and Visa / Mastercard cards.
 *
 * The payer is sent to the CinetPay payment page. CinetPay then calls notify.php and sends
 * the payer back to return.php; in both cases the state is read again from the CinetPay
 * API, so a forged notification cannot validate a payment.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cinetpay extends base {
    /** @var string API of the CinetPay checkout. */
    public const API = 'https://api-checkout.cinetpay.com/v2/payment';

    /** @var string[] Fields of a notification signed by the x-token header, in order. */
    public const SIGNED_FIELDS = ['cpm_site_id', 'cpm_trans_id', 'cpm_trans_date', 'cpm_amount', 'cpm_currency',
        'signature', 'payment_method', 'cel_phone_num', 'cpm_phone_prefixe', 'cpm_language', 'cpm_version',
        'cpm_payment_config', 'cpm_page_action', 'cpm_custom', 'cpm_designation', 'cpm_error_message'];

    /**
     * Short name stored with each transaction.
     *
     * @return string
     */
    public function get_name(): string {
        return 'cinetpay';
    }

    /**
     * Real payments.
     *
     * @return bool
     */
    public function is_test(): bool {
        return false;
    }

    /**
     * Creates the payment at CinetPay and returns its payment page.
     *
     * @param transaction $tx
     * @return \moodle_url
     */
    public function start(transaction $tx): \moodle_url {
        global $DB;
        $user = $DB->get_record('user', ['id' => $tx->get('userid')], '*', MUST_EXIST);
        $card = $tx->get('method') === 'card';
        $request = [
            'apikey' => $this->config['cinetpayapikey'] ?? '',
            'site_id' => $this->config['cinetpaysiteid'] ?? '',
            'transaction_id' => $tx->get('reference'),
            'amount' => self::format_amount((float) $tx->get('amount'), $tx->get('currency')),
            'currency' => $tx->get('currency'),
            'description' => self::clean_description((string) $tx->get('description')),
            'notify_url' => (new \moodle_url('/payment/gateway/ecousp/notify.php'))->out(false),
            'return_url' => (new \moodle_url('/payment/gateway/ecousp/return.php', ['ref' => $tx->get('reference')]))->out(false),
            'channels' => $card ? 'CREDIT_CARD' : 'MOBILE_MONEY',
            'lang' => current_language() === 'en' ? 'en' : 'fr',
            'metadata' => $tx->get('reference'),
            'customer_id' => (string) $user->id,
            'customer_name' => $user->lastname ?: '-',
            'customer_surname' => $user->firstname ?: '-',
            'customer_email' => $user->email,
            'customer_phone_number' => $tx->get('phone') ?: '',
            // Card payments need an address; the profile seldom has one, so defaults are sent.
            'customer_address' => $user->address ?: '-',
            'customer_city' => $user->city ?: '-',
            'customer_country' => $user->country ?: 'CD',
            'customer_state' => $user->country ?: 'CD',
            'customer_zip_code' => '00000',
        ];
        $response = $this->post(self::API, $request);
        if (($response['code'] ?? '') !== '201' || empty($response['data']['payment_url'])) {
            $reason = $response['description'] ?? ($response['message'] ?? '');
            throw new \moodle_exception('errorprovider', 'paygw_ecousp', '', s($reason));
        }
        $tx->set('providerref', (string) ($response['data']['payment_token'] ?? ''));
        $tx->save();
        return new \moodle_url($response['data']['payment_url']);
    }

    /**
     * Reads the state of the payment from the CinetPay API.
     *
     * @param transaction $tx
     * @return array
     */
    public function check(transaction $tx): array {
        $response = $this->post(self::API . '/check', [
            'apikey' => $this->config['cinetpayapikey'] ?? '',
            'site_id' => $this->config['cinetpaysiteid'] ?? '',
            'transaction_id' => $tx->get('reference'),
        ]);
        $data = $response['data'] ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        $result = [
            'status' => self::PENDING,
            'providerref' => (string) ($data['operator_id'] ?? $tx->get('providerref')),
            'message' => (string) ($response['message'] ?? ''),
        ];
        if ($status === 'ACCEPTED') {
            // Never trust a payment for another amount or currency than the one asked for.
            $expected = self::format_amount((float) $tx->get('amount'), $tx->get('currency'));
            if (($data['currency'] ?? '') !== $tx->get('currency') || (float) ($data['amount'] ?? 0) + 0.001 < $expected) {
                $result['status'] = self::FAILED;
                $result['message'] = 'AMOUNT_MISMATCH';
            } else {
                $result['status'] = self::SUCCESS;
            }
        } else if (in_array($status, ['REFUSED', 'CANCELED', 'CANCELLED', 'FAILED'], true)) {
            $result['status'] = self::FAILED;
        }
        return $result;
    }

    /**
     * Checks the x-token header of a notification (HMAC-SHA256 with the secret key).
     *
     * @param array $post Fields of the notification.
     * @param string $token Value of the x-token header.
     * @return bool
     */
    public function verify_token(array $post, string $token): bool {
        $secret = (string) ($this->config['cinetpaysecret'] ?? '');
        if ($secret === '' || $token === '') {
            return false;
        }
        $data = '';
        foreach (self::SIGNED_FIELDS as $field) {
            $data .= (string) ($post[$field] ?? '');
        }
        return hash_equals(hash_hmac('sha256', $data, $secret), $token);
    }

    /**
     * Amount as CinetPay expects it: whole number, multiple of 5, except for US dollars.
     *
     * @param float $amount
     * @param string $currency
     * @return float|int
     */
    public static function format_amount(float $amount, string $currency) {
        if ($currency === 'USD') {
            return round($amount, 2);
        }
        return (int) (ceil($amount / 5) * 5);
    }

    /**
     * CinetPay refuses some characters in the description.
     *
     * @param string $description
     * @return string
     */
    public static function clean_description(string $description): string {
        $clean = trim(preg_replace(['/[^\p{L}\p{N} .,\'-]+/u', '/\s+/u'], ' ', $description));
        return \core_text::substr($clean !== '' ? $clean : 'e-COUSP', 0, 100);
    }

    /**
     * Sends a JSON request to CinetPay.
     *
     * @param string $url
     * @param array $data
     * @return array Decoded answer, empty when the call failed.
     */
    protected function post(string $url, array $data): array {
        $curl = new \curl();
        $curl->setHeader(['Content-Type: application/json', 'Accept: application/json']);
        $body = $curl->post($url, json_encode($data), ['CURLOPT_TIMEOUT' => 30, 'CURLOPT_CONNECTTIMEOUT' => 10]);
        $decoded = json_decode((string) $body, true);
        return is_array($decoded) ? $decoded : [];
    }
}
