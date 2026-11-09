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
 * National and provincial training dashboards.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_ecousp\dashboard;
use local_ecousp\output\dashboard_page;

$province = core_text::strtoupper(optional_param('province', '', PARAM_ALPHA));
$country = core_text::strtoupper(optional_param('country', '', PARAM_ALPHA));
// The view switch sends "c-FR" for a country or "p-KIN" for a province.
$view = optional_param('view', null, PARAM_ALPHANUMEXT);
if ($view !== null) {
    [$kind, $code] = array_pad(explode('-', $view, 2), 2, '');
    $province = $kind === 'p' ? core_text::strtoupper($code) : '';
    $country = $kind === 'c' ? core_text::strtoupper($code) : '';
}
$dataformat = optional_param('download', '', PARAM_ALPHA);

require_login(null, false);
$context = context_system::instance();
if (!dashboard::can_view_any()) {
    throw new required_capability_exception($context, 'local/ecousp:viewprovincereports', 'nopermissions', '');
}

$national = dashboard::can_view_national();
if ($province !== '') {
    $country = '';
}
$params = array_filter(['province' => $province, 'country' => $country]);
$url = new moodle_url('/local/ecousp/dashboard.php', $params);
if ($province === '' && !$national) {
    // Provincial coordinators land on their own province.
    $province = (string) \local_ecousp\profile::get_user_province((int) $USER->id);
}

$PAGE->set_url($url);
$PAGE->set_primary_active_tab('local_ecousp_dashboards');
$PAGE->set_context($context);
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('ecousp-wide');
$PAGE->add_body_class('ecousp-landing');
$PAGE->set_title(get_string('dashboards', 'local_ecousp'));
$PAGE->set_heading(get_string('dashboards', 'local_ecousp'));

if ($province === '' && !$national) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('dashboard_noprovince', 'local_ecousp'), 'warning');
    echo $OUTPUT->single_button(new moodle_url('/user/edit.php'), get_string('editmyprofile'), 'get');
    echo $OUTPUT->footer();
    exit;
}
if ($province !== '' && !dashboard::can_view_province($province)) {
    throw new required_capability_exception($context, 'local/ecousp:viewnationalreports', 'nopermissions', '');
}
if ($country !== '') {
    if (!$national) {
        throw new required_capability_exception($context, 'local/ecousp:viewnationalreports', 'nopermissions', '');
    }
    if (!array_key_exists($country, get_string_manager()->get_list_of_countries(true))) {
        throw new moodle_exception('invalidparameter', 'debug');
    }
}

$data = dashboard::get_data($province === '' ? null : $province, null, $country === '' ? null : $country);

if ($dataformat !== '') {
    require_sesskey();
    $columns = [
        'name' => get_string('fullnameuser'),
        'email' => get_string('email'),
        'location' => get_string('location', 'local_ecousp'),
        'course' => get_string('course'),
        'lastaccess' => get_string('lastcourseaccess'),
        'due' => get_string('duedate', 'local_ecousp'),
        'reason' => get_string('reason', 'local_ecousp'),
    ];
    $users = dashboard_page::get_users(array_column($data['followup'], 'userid'));
    $strftime = get_string('strftimedatefullshort', 'langconfig');
    $filename = 'ecousp-relances-' . core_text::strtolower($province ?: ($country ?: 'global')) . '-' . date('Ymd');
    \core\dataformat::download_data(
        $filename,
        $dataformat,
        $columns,
        new ArrayIterator($data['followup']),
        function ($row) use ($users, $strftime) {
            $user = $users[$row->userid];
            return [
                'name' => fullname($user),
                'email' => $user->email,
                'location' => dashboard_page::location($row->country, $row->province),
                'course' => format_string($row->coursename, true, ['context' => context_course::instance($row->courseid)]),
                'lastaccess' => $row->lastaccess ? userdate($row->lastaccess, $strftime) : get_string('never'),
                'due' => $row->due ? userdate($row->due, $strftime) : '',
                'reason' => implode(', ', array_map(fn($reason) => get_string('reason_' . $reason, 'local_ecousp'), $row->reasons)),
            ];
        }
    );
    exit;
}

$download = '';
if ($data['followup']) {
    $download = $OUTPUT->download_dataformat_selector(
        get_string('followup_download', 'local_ecousp'),
        $url->out_omit_querystring(),
        'download',
        array_merge($url->params(), ['sesskey' => sesskey()])
    );
}

echo $OUTPUT->header();
$page = new dashboard_page($data, $province === '' ? null : $province, $national, $download, $country === '' ? null : $country);
echo $OUTPUT->render_from_template('local_ecousp/dashboard', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
