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
 * Sends the payer from Moodle's payment dialogue to the e-COUSP checkout page.
 *
 * @module     paygw_ecousp/gateways_modal
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Process the payment.
 *
 * @param {string} component Name of the component that the itemId belongs to
 * @param {string} paymentArea The area of the component that the itemId belongs to
 * @param {number} itemId An internal identifier that is used by the component
 * @param {string} description Description of the payment
 * @returns {Promise<string>} Never resolved: the browser leaves the page.
 */
export const process = (component, paymentArea, itemId, description) => {
    const params = new URLSearchParams({component, paymentarea: paymentArea, itemid: itemId, description});
    window.location.href = M.cfg.wwwroot + '/payment/gateway/ecousp/checkout.php?' + params.toString();
    return new Promise(() => null);
};
