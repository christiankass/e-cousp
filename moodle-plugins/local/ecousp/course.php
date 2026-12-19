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
 * Presentation page of a catalogue course.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Public page, like the catalogue: login is only required when the site forces it (checked below).
require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing

$courseid = required_param('id', PARAM_INT);

$PAGE->set_url(new moodle_url('/local/ecousp/course.php', ['id' => $courseid]));
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_primary_active_tab('local_ecousp_catalogue');
$PAGE->add_body_class('mediumwidth');
$PAGE->add_body_class('ecousp-wide');
$PAGE->add_body_class('ecousp-landing');

if (!empty($CFG->forcelogin)) {
    require_login();
}

$course = \local_ecousp\catalogue::get_listed($courseid);
if (!$course) {
    // Unpublished or reserved courses: Moodle's own course page applies its access rules.
    redirect(new moodle_url('/course/view.php', ['id' => $courseid]));
}

$page = new \local_ecousp\output\course_page($course, (int) $USER->id);
$title = format_string($course->fullname, true, ['context' => context_course::instance($course->id)]);
$PAGE->set_title($title);
$PAGE->set_heading($title);
\local_ecousp\share_preview::set_page(
    $title,
    format_text($course->summary, $course->summaryformat, ['context' => context_course::instance($course->id)]),
    \local_ecousp\catalogue::course_image_url(context_course::instance($course->id)) ?: null
);
$PAGE->navbar->add(get_string('catalogue', 'local_ecousp'), new moodle_url('/local/ecousp/catalogue.php'));
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/course_page', $page->export_for_template($OUTPUT));
echo $OUTPUT->footer();
