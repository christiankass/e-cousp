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

/**
 * English strings for paygw_ecousp.
 *
 * @package    paygw_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['assurance_access'] = 'Immediate access once the payment is confirmed';
$string['assurance_certificate'] = 'Certificate with QR code when you complete the course';
$string['assurance_secure'] = 'Receipt sent to your e-COUSP space';
$string['card_note'] = 'You will enter your Visa or Mastercard details on the secure page of the payment provider. e-COUSP never sees your card number.';
$string['checkout_back'] = 'Back to the course';
$string['checkout_choose'] = 'How do you want to pay?';
$string['checkout_item'] = 'e-COUSP purchase';
$string['checkout_receipt'] = 'The receipt will be available in your space and linked to {$a}.';
$string['checkout_title'] = 'Payment';
$string['col_amount'] = 'Amount';
$string['col_date'] = 'Date';
$string['col_description'] = 'Course';
$string['col_email'] = 'Email';
$string['col_method'] = 'Method';
$string['col_mode'] = 'Mode';
$string['col_payer'] = 'Learner';
$string['col_providerref'] = 'Operator reference';
$string['col_reference'] = 'Reference';
$string['col_status'] = 'Status';
$string['defaultaccount'] = 'COUSP: course payments';
$string['ecousp:viewtransactions'] = 'View the payment register and all receipts';
$string['errormethod'] = 'Choose a payment method.';
$string['errornomethod'] = 'Choose at least one payment method.';
$string['errornomobilemethod'] = 'PawaPay takes mobile money only: choose at least M-Pesa, Orange Money or Airtel Money.';
$string['errorphone'] = 'Enter a valid mobile money number, for example 0812345678 or +243 812 345 678.';
$string['errorprovider'] = 'The payment provider refused the request: {$a}';
$string['errorrealdisabled'] = 'Real payments are not enabled on this platform yet.';
$string['errortestdisabled'] = 'This payment account is still in test mode while real payments are enabled: the payment cannot be taken. Please contact the platform team.';
$string['errortransaction'] = 'This payment cannot be found.';
$string['errorunavailable'] = 'Online payment is not available for this item.';
$string['export_csv'] = 'Export CSV';
$string['export_xlsx'] = 'Export Excel';
$string['filter_allmodes'] = 'All modes';
$string['filter_allstatuses'] = 'All statuses';
$string['filter_apply'] = 'Filter';
$string['filter_search'] = 'Learner, course or reference';
$string['gatewaydescription'] = 'Mobile money (M-Pesa, Orange Money, Airtel Money) or bank card.';
$string['gatewayname'] = 'Mobile money or card';
$string['manageaccounts'] = 'Payment accounts';
$string['method_airtel'] = 'Airtel Money';
$string['method_airtel_hint'] = 'Airtel wallet';
$string['method_card'] = 'Bank card';
$string['method_card_hint'] = 'Visa, Mastercard';
$string['method_mpesa'] = 'M-Pesa';
$string['method_mpesa_hint'] = 'Vodacom wallet';
$string['method_orange'] = 'Orange Money';
$string['method_orange_hint'] = 'Orange wallet';
$string['methods'] = 'Payment methods offered';
$string['methods_help'] = 'Methods the learner can choose on the checkout page.';
$string['mode_live'] = 'Real';
$string['mode_test'] = 'Test';
$string['pawapaytoken'] = 'PawaPay API token';
$string['pawapaytoken_help'] = 'API token created in the PawaPay dashboard (sandbox: dashboard.sandbox.pawapay.io, production: dashboard.pawapay.io). Sandbox and production tokens are different. The state of each payment is always read again from the PawaPay API.';
$string['paynow'] = 'Pay {$a}';
$string['phone'] = 'Mobile money number';
$string['phone_help'] = 'The number of the wallet that pays. A request to confirm will arrive on this phone.';
$string['pluginname'] = 'e-COUSP mobile money and card';
$string['pluginname_desc'] = 'Course payments by M-Pesa, Orange Money, Airtel Money or bank card. Each payment account chooses its provider: the test mode (no money moves) or PawaPay (mobile money only), in its sandbox or in production.';
$string['privacy:metadata:pawapay'] = 'For PawaPay payments, data is sent to PawaPay, which processes the payment with the mobile money operator.';
$string['privacy:metadata:pawapay:amount'] = 'Amount and currency of the payment.';
$string['privacy:metadata:pawapay:phone'] = 'Mobile money number.';
$string['privacy:metadata:pawapay:reference'] = 'Reference of the payment.';
$string['privacy:metadata:tx'] = 'Payment attempts made through the e-COUSP gateway.';
$string['privacy:metadata:tx:amount'] = 'Amount paid.';
$string['privacy:metadata:tx:currency'] = 'Currency.';
$string['privacy:metadata:tx:description'] = 'What was bought.';
$string['privacy:metadata:tx:method'] = 'Payment method.';
$string['privacy:metadata:tx:phone'] = 'Mobile money number.';
$string['privacy:metadata:tx:reference'] = 'Reference of the payment.';
$string['privacy:metadata:tx:status'] = 'State of the payment.';
$string['privacy:metadata:tx:timecreated'] = 'Date of the payment.';
$string['privacy:metadata:tx:userid'] = 'Learner who paid.';
$string['provider'] = 'Provider';
$string['provider_help'] = 'Test mode: the learner confirms or refuses on a simulated screen and no money moves. PawaPay sandbox: the real PawaPay test API, with its test numbers; no money moves. PawaPay: real mobile money payments (M-Pesa, Orange Money, Airtel Money), once the COUSP has a merchant account and real payments are enabled. PawaPay takes no bank cards: with PawaPay the card is not offered.';
$string['provider_pawapay'] = 'PawaPay (real payments)';
$string['provider_pawapaysandbox'] = 'PawaPay sandbox (tests, no money)';
$string['provider_simulation'] = 'Test mode (simulation)';
$string['receipt'] = 'Payment receipt';
$string['receipt_print'] = 'Print or save as PDF';
$string['receipt_printed'] = 'Issued on {$a}';
$string['receipt_test'] = 'Test payment: no money was collected.';
$string['receipt_title'] = 'Receipt {$a}';
$string['result_cancelled'] = 'Payment cancelled';
$string['result_cancelled_lead'] = 'The payment was not made and nothing was charged. You can try again when you are ready.';
$string['result_failed'] = 'Payment refused';
$string['result_failed_lead'] = 'The operator or the bank refused the payment of {$a->amount}. Nothing was charged.';
$string['result_history'] = 'My payments';
$string['result_pending'] = 'Waiting for confirmation';
$string['result_pending_lead'] = 'Confirm the payment of {$a->amount} on your phone, then refresh this page. Your access opens as soon as the operator confirms.';
$string['result_receipt'] = 'View the receipt';
$string['result_refresh'] = 'Refresh';
$string['result_retry'] = 'Try again';
$string['result_start'] = 'Start the course';
$string['result_success'] = 'Payment confirmed';
$string['result_success_lead'] = 'Thank you. Your payment of {$a->amount} is recorded and you are enrolled in the course.';
$string['simulate_approve'] = 'Confirm the payment';
$string['simulate_cancel'] = 'Cancel';
$string['simulate_card_desc'] = 'In test mode, use the test card below. No money moves.';
$string['simulate_card_title'] = 'Card payment';
$string['simulate_cardnumber'] = 'Test card number';
$string['simulate_decline'] = 'Simulate a refusal';
$string['simulate_declined'] = 'Payment refused (simulation)';
$string['simulate_mobile_desc'] = 'A payment request was sent to {$a}. On a real phone you would confirm it with your PIN code.';
$string['simulate_mobile_title'] = 'Confirm on your phone';
$string['simulate_title'] = 'Payment confirmation';
$string['status_cancelled'] = 'Cancelled';
$string['status_failed'] = 'Refused';
$string['status_pending'] = 'Pending';
$string['status_success'] = 'Paid';
$string['summary'] = 'Your order';
$string['summary_fees'] = 'Payment fees ({$a})';
$string['summary_price'] = 'Course price';
$string['summary_total'] = 'Total';
$string['task_checkpending'] = 'Check pending payments';
$string['testmode'] = 'Test mode';
$string['testmode_desc'] = 'No money is collected. Payments here only show how the platform works.';
$string['totals_live'] = '{$a} real payments collected';
$string['totals_test'] = '{$a} test payments';
$string['transactions'] = 'Payment register';
$string['transactions_count'] = '{$a} payments';
$string['transactions_empty'] = 'No payment yet';
$string['transactions_empty_desc'] = 'Payments appear here as soon as a learner pays for a course.';
