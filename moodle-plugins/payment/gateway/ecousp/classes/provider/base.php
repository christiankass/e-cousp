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

/**
 * A payment provider: the service that actually moves the money.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class base {
    /** @var string Payment accepted. */
    public const SUCCESS = 'success';
    /** @var string Payment refused or failed. */
    public const FAILED = 'failed';
    /** @var string Still waiting for the payer or the operator. */
    public const PENDING = 'pending';

    /**
     * Constructor.
     *
     * @param array $config Gateway configuration of the payment account.
     */
    public function __construct(
        /** @var array Gateway configuration of the payment account. */
        protected array $config
    ) {
    }

    /**
     * Provider for a gateway configuration.
     *
     * @param array $config
     * @return base
     */
    public static function for_config(array $config): base {
        switch ($config['provider'] ?? 'simulation') {
            case 'pawapay':
                return new pawapay($config);
            case 'pawapaysandbox':
                return new pawapay($config, true);
            default:
                return new simulation($config);
        }
    }

    /**
     * Short name stored with each transaction.
     *
     * @return string
     */
    abstract public function get_name(): string;

    /**
     * Whether no real money moves (test mode).
     *
     * @return bool
     */
    abstract public function is_test(): bool;

    /**
     * Payment methods this provider can take.
     *
     * @return string[]
     */
    public static function supported_methods(): array {
        return \paygw_ecousp\gateway::METHODS;
    }

    /**
     * Starts a payment and tells where to send the payer next.
     *
     * @param transaction $tx
     * @return \moodle_url
     */
    abstract public function start(transaction $tx): \moodle_url;

    /**
     * Asks the provider for the current state of a payment.
     *
     * @param transaction $tx
     * @return array Keys: status (one of the class constants), providerref, message.
     */
    abstract public function check(transaction $tx): array;
}
