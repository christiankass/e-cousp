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
 * Admin settings for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Certificate register, for managers even without site configuration rights.
$ADMIN->add('reports', new admin_externalpage(
    'local_ecousp_certificates',
    get_string('certificates_register', 'local_ecousp'),
    new moodle_url('/local/ecousp/certificates.php'),
    'local/ecousp:managecertificates'
));

$ADMIN->add('accounts', new admin_externalpage(
    'local_ecousp_trainers',
    get_string('trainers_title', 'local_ecousp'),
    new moodle_url('/local/ecousp/formateurs.php'),
    'local/ecousp:managetrainers'
));

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_ecousp', get_string('pluginname', 'local_ecousp'));

    $settings->add(new admin_setting_heading(
        'local_ecousp/payments',
        get_string('settings_payments', 'local_ecousp'),
        get_string('settings_payments_desc', 'local_ecousp')
    ));

    // Real payments stay off until the institution's legal and fiscal validation.
    $settings->add(new admin_setting_configcheckbox(
        'local_ecousp/enablerealpayments',
        get_string('enablerealpayments', 'local_ecousp'),
        get_string('enablerealpayments_desc', 'local_ecousp'),
        0
    ));

    $settings->add(new admin_setting_configtext(
        'local_ecousp/currencies',
        get_string('currencies', 'local_ecousp'),
        get_string('currencies_desc', 'local_ecousp'),
        'USD,CDF',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_heading(
        'local_ecousp/signup',
        get_string('settings_signup', 'local_ecousp'),
        ''
    ));

    // Turned off while the platform has no mailbox to send confirmation e-mails.
    $settings->add(new admin_setting_configcheckbox(
        'local_ecousp/signupconfirmemail',
        get_string('signupconfirmemail', 'local_ecousp'),
        get_string('signupconfirmemail_desc', 'local_ecousp'),
        1
    ));

    $settings->add(new admin_setting_heading(
        'local_ecousp/dashboards',
        get_string('settings_dashboards', 'local_ecousp'),
        get_string('settings_dashboards_desc', 'local_ecousp')
    ));

    $settings->add(new admin_setting_configtext(
        'local_ecousp/inactivitydays',
        get_string('inactivitydays', 'local_ecousp'),
        get_string('inactivitydays_desc', 'local_ecousp'),
        30,
        PARAM_INT
    ));

    $settings->add(new admin_setting_heading(
        'local_ecousp/certificates',
        get_string('settings_certificates', 'local_ecousp'),
        get_string('settings_certificates_desc', 'local_ecousp')
    ));

    $settings->add(new admin_setting_configtextarea(
        'local_ecousp/certissuer',
        get_string('certissuer', 'local_ecousp'),
        get_string('certissuer_desc', 'local_ecousp'),
        get_string('certissuer_default', 'local_ecousp'),
        PARAM_TEXT,
        60,
        3
    ));

    $settings->add(new admin_setting_configtext(
        'local_ecousp/certsignatoryname',
        get_string('certsignatoryname', 'local_ecousp'),
        get_string('certsignatoryname_desc', 'local_ecousp'),
        get_string('certsignatoryname_default', 'local_ecousp'),
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configtext(
        'local_ecousp/certsignatorytitle',
        get_string('certsignatorytitle', 'local_ecousp'),
        get_string('certsignatorytitle_desc', 'local_ecousp'),
        get_string('certsignatorytitle_default', 'local_ecousp'),
        PARAM_TEXT
    ));

    $ADMIN->add('localplugins', $settings);
}
