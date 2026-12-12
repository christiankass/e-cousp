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

/**
 * e-COUSP payment gateway: mobile money (M-Pesa, Orange Money, Airtel Money) and bank cards.
 *
 * Each payment account chooses a provider: the built-in simulation (test mode, no money
 * moves) or PawaPay, a mobile money aggregator that serves the DRC and the rest of Africa,
 * in its sandbox or in production. PawaPay takes no cards: with it, the card method is
 * not offered.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class gateway extends \core_payment\gateway {
    /** @var string[] Payment methods, in display order. */
    public const METHODS = ['mpesa', 'orange', 'airtel', 'card'];

    /** @var string[] Methods paid from a mobile money wallet. */
    public const MOBILE_METHODS = ['mpesa', 'orange', 'airtel'];

    /**
     * Currencies accepted: US dollars and Congolese francs, both used in the DRC.
     *
     * @return string[]
     */
    public static function get_supported_currencies(): array {
        return ['USD', 'CDF'];
    }

    /**
     * Configuration form of the gateway for one payment account.
     *
     * @param \core_payment\form\account_gateway $form
     */
    public static function add_configuration_to_gateway_form(\core_payment\form\account_gateway $form): void {
        $mform = $form->get_mform();

        $mform->addElement('select', 'provider', get_string('provider', 'paygw_ecousp'), [
            'simulation' => get_string('provider_simulation', 'paygw_ecousp'),
            'pawapaysandbox' => get_string('provider_pawapaysandbox', 'paygw_ecousp'),
            'pawapay' => get_string('provider_pawapay', 'paygw_ecousp'),
        ]);
        $mform->addHelpButton('provider', 'provider', 'paygw_ecousp');
        $mform->setDefault('provider', 'simulation');

        $group = [];
        foreach (self::METHODS as $method) {
            $group[] = $mform->createElement('advcheckbox', $method, '', get_string('method_' . $method, 'paygw_ecousp'));
            $mform->setDefault('methods[' . $method . ']', 1);
        }
        $mform->addGroup($group, 'methods', get_string('methods', 'paygw_ecousp'), '<br>');
        $mform->addHelpButton('methods', 'methods', 'paygw_ecousp');
        // PawaPay takes no cards.
        $mform->hideIf('methods[card]', 'provider', 'in', ['pawapay', 'pawapaysandbox']);

        $mform->addElement('passwordunmask', 'pawapaytoken', get_string('pawapaytoken', 'paygw_ecousp'));
        $mform->setType('pawapaytoken', PARAM_RAW_TRIMMED);
        $mform->addHelpButton('pawapaytoken', 'pawapaytoken', 'paygw_ecousp');
        $mform->hideIf('pawapaytoken', 'provider', 'eq', 'simulation');
    }

    /**
     * Checks the configuration before the gateway is enabled.
     *
     * @param \core_payment\form\account_gateway $form
     * @param \stdClass $data
     * @param array $files
     * @param array $errors Form errors (passed by reference).
     */
    public static function validate_gateway_form(
        \core_payment\form\account_gateway $form,
        \stdClass $data,
        array $files,
        array &$errors
    ): void {
        if (empty($data->enabled)) {
            return;
        }
        if (!array_filter((array) ($data->methods ?? []))) {
            $errors['methods'] = get_string('errornomethod', 'paygw_ecousp');
        }
        $provider = (string) ($data->provider ?? 'simulation');
        if (in_array($provider, ['pawapay', 'pawapaysandbox'], true)) {
            if (empty($data->pawapaytoken)) {
                $errors['enabled'] = get_string('gatewaycannotbeenabled', 'payment');
            }
            if (!self::enabled_methods((array) $data)) {
                $errors['methods'] = get_string('errornomobilemethod', 'paygw_ecousp');
            }
        }
    }

    /**
     * Payment methods offered by a gateway configuration.
     *
     * Only the methods the provider can take: PawaPay takes no cards.
     *
     * @param array $config Gateway configuration of an account.
     * @return string[]
     */
    public static function enabled_methods(array $config): array {
        $chosen = (array) ($config['methods'] ?? []);
        $supported = provider\base::for_config($config)::supported_methods();
        return array_values(array_filter(
            self::METHODS,
            fn($method) => in_array($method, $supported, true) && (!$chosen || !empty($chosen[$method]))
        ));
    }

    /**
     * Common setup of the learner payment pages.
     *
     * The page heading stays "Payment": each screen carries its own title in its card.
     *
     * @param \moodle_page $page
     * @param string $title Title of the browser tab.
     */
    public static function setup_page(\moodle_page $page, string $title): void {
        $page->set_context(\context_system::instance());
        $page->set_pagelayout('standard');
        $page->add_body_class('ecousp-wide');
        $page->add_body_class('paygw-ecousp-page');
        $page->set_title($title);
        $page->set_heading(get_string('checkout_title', 'paygw_ecousp'));
        if (\core_component::get_component_directory('local_ecousp')) {
            // Payments are part of the catalogue journey.
            $page->set_primary_active_tab('local_ecousp_catalogue');
        }
    }

    /**
     * Whether real payments are allowed.
     *
     * The COUSP keeps them off until its legal and fiscal validation (setting of the
     * e-COUSP plugin). Without that plugin, nothing blocks them.
     *
     * @return bool
     */
    public static function real_payments_enabled(): bool {
        $flag = get_config('local_ecousp', 'enablerealpayments');
        return $flag === false || !empty($flag);
    }

    /**
     * Whether test payments (simulation, PawaPay sandbox) may still enrol learners.
     *
     * Once real payments are switched on, a payment account left in test mode would give
     * every paid course away for free: test providers are refused from then on.
     *
     * @return bool
     */
    public static function test_payments_allowed(): bool {
        return empty(get_config('local_ecousp', 'enablerealpayments'));
    }

    /**
     * Whether the e-COUSP gateway can take the payment of an item.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @return bool
     */
    public static function is_available_for(string $component, string $paymentarea, int $itemid): bool {
        try {
            return in_array('ecousp', \core_payment\helper::get_available_gateways($component, $paymentarea, $itemid), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * URL of the e-COUSP checkout page for an item.
     *
     * @param string $component
     * @param string $paymentarea
     * @param int $itemid
     * @param string $description
     * @return \moodle_url
     */
    public static function checkout_url(
        string $component,
        string $paymentarea,
        int $itemid,
        string $description = ''
    ): \moodle_url {
        return new \moodle_url('/payment/gateway/ecousp/checkout.php', [
            'component' => $component,
            'paymentarea' => $paymentarea,
            'itemid' => $itemid,
            'description' => $description,
        ]);
    }
}
