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
 * Test accounts to try "My space": one learner and one trainer, on the demonstration courses.
 *
 * Never run on production. Run cli/demo.php first.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->dirroot . '/user/lib.php');

[$options, $unrecognised] = cli_get_params(['help' => false, 'allow-public-site' => false, 'password' => ''], ['h' => 'help']);
if ($options['help'] || $unrecognised || $options['password'] === '') {
    echo "Creates the test accounts apprenant.demo (learner) and formateur.test (trainer).\n"
        . "Usage: php local/ecousp/cli/demo_accounts.php --password=\"MotDePasse#2026\"\n";
    exit($options['help'] ? 0 : 1);
}

// Demonstration data (fictitious people, known passwords) never goes on a public site.
\local_ecousp\setup::require_local_site(!empty($options['allow-public-site']));
\core\session\manager::set_user(get_admin());

/**
 * Creates the account, or resets its password when it exists.
 *
 * @param string $username
 * @param string $firstname
 * @param string $lastname
 * @param string $password
 * @return stdClass
 */
function local_ecousp_demo_account(string $username, string $firstname, string $lastname, string $password): stdClass {
    global $CFG, $DB;
    $user = $DB->get_record('user', ['username' => $username, 'mnethostid' => $CFG->mnet_localhost_id]);
    if (!$user) {
        $id = user_create_user([
            'username' => $username,
            'password' => $password,
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $username . '@example.org',
            'city' => 'Kinshasa',
            'country' => 'CD',
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
        ], true, false);
        return $DB->get_record('user', ['id' => $id]);
    }
    update_internal_user_password($user, $password);
    return $user;
}

$learner = local_ecousp_demo_account('apprenant.demo', 'Amani', 'Kabeya', $options['password']);
$trainer = local_ecousp_demo_account('formateur.test', 'Grâce', 'Mbuyi', $options['password']);

$data = json_decode(file_get_contents(__DIR__ . '/demo.json'), true);
$shortnames = [];
foreach ($data['themes'] as $theme) {
    foreach ($theme['courses'] as $item) {
        $shortnames[] = $item['shortname'];
    }
}
$courses = [];
foreach ($shortnames as $shortname) {
    $course = $DB->get_record('course', ['shortname' => $shortname]);
    if ($course) {
        $courses[] = $course;
    }
}
if (count($courses) < 6) {
    cli_error('Run local/ecousp/cli/demo.php first: the demonstration courses are missing.');
}

$manual = enrol_get_plugin('manual');
$studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
$teacherrole = $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);

/**
 * Enrols a user with the manual method.
 *
 * @param stdClass $course
 * @param int $userid
 * @param int $roleid
 */
function local_ecousp_demo_enrol(stdClass $course, int $userid, int $roleid): void {
    global $DB;
    $manual = enrol_get_plugin('manual');
    $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
    if (!$instance) {
        $instance = $DB->get_record('enrol', ['id' => $manual->add_default_instance($course)]);
    }
    $manual->enrol_user($instance, $userid, $roleid);
}

// Learner: three courses, at different stages (one completed, one started, one not started).
foreach (array_slice($courses, 0, 3) as $index => $course) {
    local_ecousp_demo_enrol($course, $learner->id, $studentrole);
    $cms = array_values(get_fast_modinfo($course, $learner->id)->get_cms());
    $done = $index === 0 ? count($cms) : ($index === 1 ? (int) floor(count($cms) / 2) : 0);
    $completion = new completion_info($course);
    foreach (array_slice($cms, 0, $done) as $cm) {
        $completion->update_state($cm, COMPLETION_COMPLETE, $learner->id, true);
    }
    if ($index === 0) {
        $ccompletion = new completion_completion(['userid' => $learner->id, 'course' => $course->id]);
        $ccompletion->mark_complete();
    }
}

// Trainer: teaches three courses and may create new ones in their category.
foreach (array_slice($courses, 3, 3) as $course) {
    local_ecousp_demo_enrol($course, $trainer->id, $teacherrole);
}
$creatorrole = $DB->get_field('role', 'id', ['shortname' => 'coursecreator']);
role_assign($creatorrole, $trainer->id, context_coursecat::instance($courses[3]->category)->id);

// Two learners in the trainer's first course, so the counts are not all zero.
local_ecousp_demo_enrol($courses[3], $learner->id, $studentrole);

cli_writeln('Accounts ready: apprenant.demo (learner) and formateur.test (trainer).');
