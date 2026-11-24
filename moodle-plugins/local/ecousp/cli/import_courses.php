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
 * Import the COUSP courses of local/ecousp/courses (lessons, quizzes, catalogue sheet).
 *
 * Unlike cli/demo.php, these are real courses meant for production. Running the script
 * again creates only what is missing; --update refreshes the texts of existing courses.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'course' => '', 'update' => false, 'list' => false, 'dir' => ''],
    ['h' => 'help', 'c' => 'course', 'u' => 'update', 'l' => 'list']
);
if ($options['help'] || $unrecognised) {
    echo "Imports the COUSP courses (lessons, quizzes, catalogue sheet, price).

Usage:
  php local/ecousp/cli/import_courses.php            import every course not yet on the platform
  php local/ecousp/cli/import_courses.php --list     list the courses available for import
  php local/ecousp/cli/import_courses.php --course=COUSP-SGI-101
  php local/ecousp/cli/import_courses.php --update   also refresh courses already imported

--update rewrites the course summary, sections, lessons and quiz settings. The questions
of a quiz are replaced only while nobody has attempted it, and completion criteria only
while nobody has completed the course.
";
    exit($options['help'] ? 0 : 1);
}

$root = $options['dir'] ?: __DIR__ . '/../courses';
$folders = \local_ecousp\course_importer::find_folders($root);
if (!$folders) {
    cli_error("No course folder found in $root");
}

if ($options['list']) {
    foreach ($folders as $shortname => $folder) {
        $data = json_decode(file_get_contents($folder . '/course.json'), true);
        $exists = $DB->record_exists('course', ['shortname' => $shortname]) ? 'imported' : 'new';
        cli_writeln(sprintf('%-16s %-10s %-9s %s', $shortname, $data['status'] ?? 'published', $exists, $data['fullname']));
    }
    exit(0);
}

if ($options['course'] !== '') {
    if (!isset($folders[$options['course']])) {
        cli_error('Unknown course ' . $options['course'] . '. Available: ' . implode(', ', array_keys($folders)));
    }
    $folders = [$options['course'] => $folders[$options['course']]];
}

\core\session\manager::set_user(get_admin());

$failed = 0;
foreach ($folders as $shortname => $folder) {
    try {
        $importer = new \local_ecousp\course_importer($folder);
        $courseid = $importer->import((bool) $options['update']);
        cli_writeln("$shortname (id $courseid)");
        foreach ($importer->get_log() as $line) {
            cli_writeln('  ' . $line);
        }
    } catch (\Throwable $e) {
        $failed++;
        cli_problem("$shortname: " . $e->getMessage());
    }
}
exit($failed ? 1 : 0);
