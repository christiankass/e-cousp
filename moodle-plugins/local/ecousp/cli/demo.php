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
 * Fill a test platform with demonstration courses, published in the catalogue.
 *
 * Never run on production: the courses and the trainer account are fictitious.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/user/lib.php');

/**
 * Gives a demonstration course its photo from cli/demo-images, unless it already has an image.
 *
 * The photos come from Wikimedia Commons; authors and licences are listed in cli/demo-images/CREDITS.md.
 *
 * @param int $courseid
 * @param string $shortname
 * @return int 1 when an image was added, 0 otherwise
 */
function local_ecousp_demo_set_image(int $courseid, string $shortname): int {
    $path = __DIR__ . '/demo-images/' . $shortname . '.jpg';
    $context = context_course::instance($courseid);
    $fs = get_file_storage();
    if (!is_readable($path) || !$fs->is_area_empty($context->id, 'course', 'overviewfiles', 0)) {
        return 0;
    }
    $fs->create_file_from_pathname([
        'contextid' => $context->id,
        'component' => 'course',
        'filearea' => 'overviewfiles',
        'itemid' => 0,
        'filepath' => '/',
        'filename' => strtolower($shortname) . '.jpg',
    ], $path);
    \cache::make('core', 'course_image')->delete($courseid);
    return 1;
}

[$options, $unrecognised] = cli_get_params(['help' => false, 'allow-public-site' => false], ['h' => 'help']);
if ($options['help'] || $unrecognised) {
    echo "Creates about fifteen demonstration courses for the e-COUSP catalogue, with their photos.\n"
        . "Usage: php local/ecousp/cli/demo.php\n";
    exit(0);
}

// Demonstration data (fictitious people, known passwords) never goes on a public site.
\local_ecousp\setup::require_local_site(!empty($options['allow-public-site']));
\core\session\manager::set_user(get_admin());

$data = json_decode(file_get_contents(__DIR__ . '/demo.json'), true);

// Fictitious trainer shown on the course pages.
$trainer = $DB->get_record('user', ['username' => 'formateur.demo']);
if (!$trainer) {
    $trainerid = user_create_user([
        'username' => 'formateur.demo',
        'firstname' => 'Équipe',
        'lastname' => 'pédagogique COUSP',
        'email' => 'formateur.demo@example.invalid',
        'auth' => 'nologin',
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
    ], false, false);
    $trainer = $DB->get_record('user', ['id' => $trainerid]);
}
$teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
$manual = enrol_get_plugin('manual');
$self = enrol_get_plugin('self');

$created = 0;
$images = 0;
foreach ($data['themes'] as $theme) {
    $category = $DB->get_record('course_categories', ['name' => $theme['name']]);
    $category = $category ? core_course_category::get($category->id) : core_course_category::create(['name' => $theme['name']]);

    foreach ($theme['courses'] as $i => $item) {
        $shortname = $item['shortname'];
        $existing = $DB->get_record('course', ['shortname' => $shortname]);
        if ($existing) {
            $images += local_ecousp_demo_set_image($existing->id, $shortname);
            continue;
        }
        $course = create_course((object) [
            'fullname' => $item['title'],
            'shortname' => $shortname,
            'category' => $category->id,
            'summary' => $item['summary'],
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => count($item['sections']),
            'enablecompletion' => 1,
        ]);
        foreach ($item['sections'] as $number => $name) {
            $section = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $number + 1]);
            course_update_section($course, $section, ['name' => $name]);
            foreach (['Leçon', 'Points clés'] as $pagename) {
                create_module((object) [
                    'modulename' => 'page',
                    'course' => $course->id,
                    'section' => $number + 1,
                    'name' => $pagename . ' : ' . $name,
                    'introeditor' => ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0],
                    'content' => '<p>Contenu de démonstration.</p>',
                    'contentformat' => FORMAT_HTML,
                    'display' => 5,
                    'printintro' => 0,
                    'printlastmodified' => 0,
                    'visible' => 1,
                    'completion' => COMPLETION_TRACKING_MANUAL,
                ]);
            }
        }

        $instances = enrol_get_instances($course->id, false);
        foreach ($instances as $instance) {
            if ($instance->enrol === 'manual') {
                $manual->enrol_user($instance, $trainer->id, $teacherrole);
            }
            if ($instance->enrol === 'self' && $item['access'] === 'free') {
                $self->update_status($instance, ENROL_INSTANCE_ENABLED);
            }
        }
        if ($item['access'] === 'free' && !array_filter($instances, fn($instance) => $instance->enrol === 'self')) {
            $self->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        }

        \local_ecousp\review_manager::update_meta($course->id, [
            'accesstype' => $item['access'],
            'languages' => $item['languages'],
            'modality' => $item['modality'],
            'difficulty' => $item['difficulty'],
            'durationminutes' => $item['hours'] * 60,
            'targetaudience' => $item['audience'],
        ]);
        foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
            \local_ecousp\review_manager::apply($course->id, $action, 'Formation de démonstration');
        }
        $images += local_ecousp_demo_set_image($course->id, $shortname);
        $created++;
        cli_writeln('+ ' . $item['title']);
    }
}
cli_writeln("$created demonstration course(s) created, $images course image(s) added.");
