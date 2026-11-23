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
 * Public verification of a completion certificate (target of the QR code).
 *
 * Open to everyone, without account, even when the site forces login: employers and
 * partners abroad must be able to check a certificate. Only the holder's name, the course,
 * the date and the status are shown.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Public page on purpose: no require_login().
require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing

$code = optional_param('code', '', PARAM_ALPHANUMEXT);

$PAGE->set_url(\local_ecousp\certificate::verify_url($code !== '' ? $code : null));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('mediumwidth');
$PAGE->add_body_class('ecousp-wide');
$PAGE->add_body_class('ecousp-verify');
$title = get_string('verify_title', 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading($title);
// Search engines must not index certificate holders.
$CFG->additionalhtmlhead = ($CFG->additionalhtmlhead ?? '') . '<meta name="robots" content="noindex, nofollow">';

$page = new \local_ecousp\output\verify_page($code);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/verify', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
