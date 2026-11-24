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
 * Download the PDF of a completion certificate.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$code = required_param('code', PARAM_ALPHANUMEXT);

$PAGE->set_url(\local_ecousp\certificate::download_url($code));
$PAGE->set_context(context_system::instance());
require_login(null, false);

$certificate = \local_ecousp\certificate::get_by_code($code);
if (!$certificate || !\local_ecousp\certificate::can_download($certificate)) {
    throw new moodle_exception('certificate_notavailable', 'local_ecousp', new moodle_url('/local/ecousp/espace.php'));
}

\core\session\manager::write_close();
(new \local_ecousp\certificate_pdf($certificate))->send();
