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
 * "My space": courses followed as a learner and courses taught as a trainer.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$view = optional_param('view', null, PARAM_ALPHA);

$url = new moodle_url('/local/ecousp/espace.php', $view ? ['view' => $view] : []);
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
require_login(null, false);
if (isguestuser()) {
    // Guests have no space of their own: invite them to create an account.
    redirect(get_login_url());
}

$PAGE->set_context(context_user::instance($USER->id));
$PAGE->set_pagelayout('standard');
$PAGE->add_body_class('mediumwidth');
$PAGE->add_body_class('ecousp-wide');
$PAGE->add_body_class('ecousp-myspace');
$PAGE->set_primary_active_tab('local_ecousp_myspace');
$title = get_string('myspace', 'local_ecousp');
$PAGE->set_title($title);
$PAGE->set_heading($title);

$space = new \local_ecousp\output\my_space((int) $USER->id, $view);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/my_space', $space->export_for_template($OUTPUT));
echo $OUTPUT->footer();
