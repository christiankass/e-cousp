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
 * PawaPay: mobile money in the DRC (Vodacom M-Pesa, Orange Money, Airtel Money).
 *
 * Direct deposit (API v2): the payer gives the number on the e-COUSP checkout, then
 * approves the payment with the PIN on the phone. PawaPay calls notify.php when the
 * payment is final; the state is always read again from the PawaPay API, so a forged
 * notification cannot validate a payment. PawaPay takes no bank cards.
 *
 * Two variants: the sandbox (PawaPay test API, no money moves) and production.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class pawapay extends base {
    /** @var string Production API. */
    public const API = 'https://api.pawapay.io';

    /** @var string Sandbox API (test accounts, no money moves). */
    public const SANDBOX_API = 'https://api.sandbox.pawapay.io';

    /** @var string[] PawaPay provider code of each e-COUSP payment method (DRC). */
    public const OPERATORS = [
        'mpesa' => 'VODACOM_MPESA_COD',
        'orange' => 'ORANGE_COD',
        'airtel' => 'AIRTEL_COD',
    ];

    /** @var string Text shown on the payer's phone (4 to 22 letters, digits or spaces). */
    public const CUSTOMER_MESSAGE = 'COUSP RDC formation';

    /** @var int A payment PawaPay does not know after this delay never reached it. */
    public const NOT_FOUND_DELAY = 15 * MINSECS;

    /**
     * Constructor.
     *
     * @param array $config Gateway configuration of the payment account.
     * @param bool $sandbox Whether to use the PawaPay sandbox.
     */
    public function __construct(
        array $config,
        /** @var bool Whether to use the PawaPay sandbox. */
        protected bool $sandbox = false
    ) {
        parent::__construct($config);
    }

    /**
     * Short name stored with each transaction.
     *
     * @return string
     */
    public function get_name(): string {
        return $this->sandbox ? 'pawapaysandbox' : 'pawapay';
    }

    /**
     * The sandbox moves no money.
     *
     * @return bool
     */
    public function is_test(): bool {
        return $this->sandbox;
    }

    /**
     * Methods PawaPay can take: mobile money only.
     *
     * @return string[]
     */
    public static function supported_methods(): array {
        return array_keys(self::OPERATORS);
    }

    /**
     * Asks PawaPay to send the payment request to the payer's phone.
     *
     * @param transaction $tx
     * @return \moodle_url The result page, which waits for the confirmation.
     */
    public function start(transaction $tx): \moodle_url {
        $method = $tx->get('method');
        $phone = (string) $tx->get('phone');
        if (!isset(self::OPERATORS[$method]) || $phone === '') {
            throw new \moodle_exception('errormethod', 'paygw_ecousp');
        }
        $depositid = self::deposit_id($tx->get('reference'));
        $request = [
            'depositId' => $depositid,
            'payer' => [
                'type' => 'MMO',
                'accountDetails' => ['phoneNumber' => $phone, 'provider' => self::OPERATORS[$method]],
            ],
            'amount' => self::format_amount((float) $tx->get('amount'), $tx->get('currency')),
            'currency' => $tx->get('currency'),
            'customerMessage' => self::CUSTOMER_MESSAGE,
            'clientReferenceId' => $tx->get('reference'),
            'metadata' => [['reference' => $tx->get('reference')]],
        ];
        $tx->set('providerref', $depositid);
        $tx->save();

        [$code, $response] = $this->request('POST', '/v2/deposits', $request);
        $status = (string) ($response['status'] ?? '');
        if ($code === 200 && in_array($status, ['ACCEPTED', 'DUPLICATE_IGNORED'], true)) {
            return self::return_url($tx);
        }
        if ($status === 'REJECTED' || in_array($code, [400, 401, 403], true)) {
            $reason = $response['failureReason']['failureCode'] ?? ($response['failureReason']['failureMessage'] ?? $code);
            throw new \moodle_exception('errorprovider', 'paygw_ecousp', '', s((string) $reason));
        }
        // Server error or no answer: the request may still have reached PawaPay. The result
        // page checks again, and a payment PawaPay never received ends as failed.
        return self::return_url($tx);
    }

    /**
     * Reads the state of the payment from the PawaPay API.
     *
     * @param transaction $tx
     * @return array
     */
    public function check(transaction $tx): array {
        [$code, $response] = $this->request('GET', '/v2/deposits/' . self::deposit_id($tx->get('reference')));
        $result = ['status' => self::PENDING, 'providerref' => '', 'message' => ''];
        if ($code !== 200) {
            return $result;
        }
        if (($response['status'] ?? '') === 'NOT_FOUND') {
            if ($tx->get('timecreated') < time() - self::NOT_FOUND_DELAY) {
                $result['status'] = self::FAILED;
                $result['message'] = 'NOT_FOUND';
            }
            return $result;
        }
        $data = $response['data'] ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        if ($status === 'COMPLETED') {
            // Never trust a payment for another amount or currency than the one asked for.
            $expected = (float) self::format_amount((float) $tx->get('amount'), $tx->get('currency'));
            if (($data['currency'] ?? '') !== $tx->get('currency') || (float) ($data['amount'] ?? 0) + 0.001 < $expected) {
                $result['status'] = self::FAILED;
                $result['message'] = 'AMOUNT_MISMATCH';
            } else {
                $result['status'] = self::SUCCESS;
                $result['providerref'] = (string) ($data['providerTransactionId'] ?? '');
            }
        } else if ($status === 'FAILED') {
            $result['status'] = self::FAILED;
            $result['message'] = (string) ($data['failureReason']['failureCode'] ?? 'FAILED');
        }
        // ACCEPTED, PROCESSING, IN_RECONCILIATION...: still pending.
        return $result;
    }

    /**
     * Deposit id sent to PawaPay: a UUID derived from our reference and this site.
     *
     * Derived rather than random so that it can always be found again, even when the
     * answer to the first request was lost.
     *
     * @param string $reference
     * @return string
     */
    public static function deposit_id(string $reference): string {
        global $CFG;
        $hash = sha1('paygw_ecousp:' . ($CFG->siteidentifier ?? '') . ':' . $reference);
        // Version 4 and RFC 4122 variant bits, so that the id looks like any UUID v4.
        $hash[12] = '4';
        $hash[16] = dechex((hexdec($hash[16]) & 0x3) | 0x8);
        return substr($hash, 0, 8) . '-' . substr($hash, 8, 4) . '-' . substr($hash, 12, 4) . '-'
            . substr($hash, 16, 4) . '-' . substr($hash, 20, 12);
    }

    /**
     * Amount as PawaPay expects it: a string, whole francs for CDF (M-Pesa takes no
     * decimals in CDF), at most two decimals for US dollars, no trailing zero.
     *
     * @param float $amount
     * @param string $currency
     * @return string
     */
    public static function format_amount(float $amount, string $currency): string {
        if ($currency !== 'USD') {
            return (string) (int) ceil($amount - 0.000001);
        }
        $formatted = number_format(round($amount, 2), 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    }

    /**
     * Result page of a transaction, which waits for the confirmation.
     *
     * @param transaction $tx
     * @return \moodle_url
     */
    protected static function return_url(transaction $tx): \moodle_url {
        return new \moodle_url('/payment/gateway/ecousp/return.php', ['ref' => $tx->get('reference')]);
    }

    /**
     * Sends a request to the PawaPay API.
     *
     * @param string $method GET or POST.
     * @param string $path
     * @param array|null $data Body of a POST.
     * @return array HTTP code and decoded answer (empty when the call failed).
     */
    protected function request(string $method, string $path, ?array $data = null): array {
        $curl = new \curl();
        $curl->setHeader([
            'Authorization: Bearer ' . trim((string) ($this->config['pawapaytoken'] ?? '')),
            'Content-Type: application/json',
            'Accept: application/json',
        ]);
        $options = ['CURLOPT_TIMEOUT' => 30, 'CURLOPT_CONNECTTIMEOUT' => 10];
        $url = ($this->sandbox ? self::SANDBOX_API : self::API) . $path;
        $body = $method === 'POST' ? $curl->post($url, json_encode($data), $options) : $curl->get($url, [], $options);
        $decoded = json_decode((string) $body, true);
        return [(int) ($curl->get_info()['http_code'] ?? 0), is_array($decoded) ? $decoded : []];
    }
}
