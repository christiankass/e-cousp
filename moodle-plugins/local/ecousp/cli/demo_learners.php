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
 * Fictitious learners spread over the provinces, to see the dashboards with figures.
 *
 * Never run on production: the learners, their progress and the two staff
 * accounts are invented, and the staff accounts get a known password.
 * Run cli/demo.php first so that the demonstration courses exist.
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
require_once($CFG->dirroot . '/user/profile/lib.php');

[$options, $unrecognised] = cli_get_params(
    ['help' => false, 'allow-public-site' => false, 'password' => 'Demo-COUSP-2026!'],
    ['h' => 'help']
);
if ($options['help'] || $unrecognised) {
    echo "Creates 180 fictitious learners (150 in the DRC, 30 abroad) with varied progress, a provincial coordinator\n"
        . "(coordo.nordkivu) and a pedagogical lead (responsable.demo) for local tests only.\n"
        . "Usage: php local/ecousp/cli/demo_learners.php [--password=...]\n";
    exit(0);
}

// Demonstration data (fictitious people, known passwords) never goes on a public site.
\local_ecousp\setup::require_local_site(!empty($options['allow-public-site']));
\core\session\manager::set_user(get_admin());

$courses = $DB->get_records_select('course', $DB->sql_like('shortname', ':prefix'), ['prefix' => 'DEMO-%'], 'id', 'id, shortname');
if (!$courses) {
    cli_error('Run local/ecousp/cli/demo.php first: no demonstration course found.');
}

mt_srand(2026);
$now = time();
$studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
$manual = enrol_get_plugin('manual');
$firstnames = ['Amani', 'Bienvenu', 'Chantal', 'Divine', 'Esther', 'Fiston', 'Grâce', 'Héritier', 'Irène', 'Jonathan',
    'Kevine', 'Léonie', 'Merveille', 'Nathan', 'Odette', 'Patience', 'Rachel', 'Samuel', 'Trésor', 'Yannick', 'Zawadi',
    'Christelle', 'Didier', 'Faustin', 'Gloria', 'Joël', 'Mireille', 'Prisca', 'Serge', 'Vanessa'];
$lastnames = ['Mukendi', 'Kabila', 'Tshisekedi', 'Mbuyi', 'Ilunga', 'Kasongo', 'Lukusa', 'Mwamba', 'Ngoy', 'Kalala',
    'Bahati', 'Mapendo', 'Kahindo', 'Masika', 'Lokondo', 'Bokele', 'Mbala', 'Nzuzi', 'Kiala', 'Lumbu', 'Kayembe',
    'Ndjoli', 'Bolamba', 'Munganga', 'Tshibangu'];
$organisations = ['Division provinciale de la santé', 'Zone de santé', 'Hôpital général de référence', 'INSP',
    'Programme national', 'Partenaire technique'];
$services = ['Surveillance épidémiologique', 'Prévention et contrôle des infections', 'Laboratoire',
    'Communication des risques', 'Logistique', 'Prise en charge'];
// More learners where the platform is expected to start.
$weights = ['KIN' => 30, 'NKV' => 20, 'SKV' => 14, 'ITU' => 12, 'EQU' => 10, 'HKA' => 10, 'KAS' => 8, 'KGC' => 8,
    'TSO' => 7, 'KCE' => 6, 'MAN' => 5, 'TAN' => 5, 'LUA' => 4, 'KWI' => 4, 'SAN' => 3, 'MND' => 3];

/**
 * Create a user with COUSP profile fields; the user_created event puts them in their provincial cohort.
 *
 * @param string $username
 * @param string $firstname
 * @param string $lastname
 * @param string|null $province Province name, or null.
 * @param string $organisation
 * @param string $service
 * @param string $country Country code (CD for the DRC).
 * @param string $auth
 * @param string $password
 * @return int User id.
 */
function local_ecousp_demo_user(
    string $username,
    string $firstname,
    string $lastname,
    ?string $province,
    string $organisation,
    string $service,
    string $country = 'CD',
    string $auth = 'nologin',
    string $password = ''
): int {
    global $CFG;
    $userid = user_create_user([
        'username' => $username,
        'firstname' => $firstname,
        'lastname' => $lastname,
        'email' => $username . '@example.invalid',
        'auth' => $auth,
        'password' => $password,
        'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id,
        'country' => $country,
        'lang' => get_string_manager()->translation_exists('fr', false) ? 'fr' : $CFG->lang,
    ], $auth === 'manual', false);
    profile_save_data((object) [
        'id' => $userid,
        'profile_field_ecouspprovince' => $province ?? '',
        'profile_field_ecousporganisation' => $organisation,
        'profile_field_ecouspservice' => $service,
    ]);
    \core\event\user_created::create_from_userid($userid)->trigger();
    return $userid;
}

$pool = [];
foreach ($weights as $code => $weight) {
    $pool = array_merge($pool, array_fill(0, $weight, $code));
}
// International learners: the platform is open beyond the DRC.
$abroad = ['FR', 'BE', 'SN', 'CM', 'CI', 'RW', 'BI', 'CG', 'GN', 'CH', 'CA', 'BF'];
$internationalorgs = ['Organisation internationale', 'Ministère de la santé', 'ONG internationale', 'Université',
    'Institut de santé publique'];
$courseids = array_keys($courses);
$created = 0;
$enrolments = 0;
for ($i = 1; $i <= 180; $i++) {
    // Drawn before the existence check so that a rerun gives the same learners.
    $code = $i % 30 === 0 ? null : $pool[mt_rand(0, count($pool) - 1)];
    $firstname = $firstnames[mt_rand(0, count($firstnames) - 1)];
    $lastname = $lastnames[mt_rand(0, count($lastnames) - 1)];
    $country = $i > 150 ? $abroad[$i % count($abroad)] : 'CD';
    $organisation = $i > 150 ? $internationalorgs[$i % count($internationalorgs)]
        : $organisations[mt_rand(0, count($organisations) - 1)];
    $service = $services[mt_rand(0, count($services) - 1)];
    $username = sprintf('apprenant.demo%03d', $i);
    if ($DB->record_exists('user', ['username' => $username])) {
        // Learners created by an earlier version of this script had no country.
        $DB->set_field('user', 'country', $country, ['username' => $username, 'country' => '']);
        continue;
    }
    $userid = local_ecousp_demo_user(
        $username,
        $firstname,
        $lastname,
        ($code && $country === 'CD') ? \local_ecousp\setup::PROVINCES[$code] : null,
        $organisation,
        $service,
        $country
    );
    $created++;

    $picked = (array) array_rand(array_flip($courseids), mt_rand(1, 3));
    foreach ($picked as $courseid) {
        $instance = $DB->get_record('enrol', ['courseid' => $courseid, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
        if (!$instance) {
            continue;
        }
        $roll = mt_rand(1, 100);
        $start = $now - mt_rand(15, 120) * DAYSECS;
        $manual->enrol_user($instance, $userid, $studentrole, $start);
        $enrolments++;
        if ($roll <= 15) {
            continue; // Never opened the course.
        }
        if ($roll <= 50) {
            $access = $now - mt_rand(0, 10) * DAYSECS - mt_rand(0, DAYSECS - 1);
        } else if ($roll <= 70) {
            $access = $now - mt_rand(35, 100) * DAYSECS;
        } else {
            $access = $now - mt_rand(1, 30) * DAYSECS;
            $completion = new completion_completion(['userid' => $userid, 'course' => $courseid]);
            $completion->mark_complete(max($start + DAYSECS, $access));
        }
        $DB->insert_record('user_lastaccess', ['userid' => $userid, 'courseid' => $courseid, 'timeaccess' => max($start, $access)]);
    }
}

// A mandatory course for Nord-Kivu whose due date is past: its unfinished learners show as late.
$cohortids = \local_ecousp\cohorts::get_cohortids();
$mandatory = $DB->get_field('course', 'id', ['shortname' => 'DEMO-EBO']) ?: reset($courseids);
if (!$DB->record_exists('local_ecousp_assignment', ['courseid' => $mandatory, 'cohortid' => $cohortids['NKV']])) {
    $DB->insert_record('local_ecousp_assignment', (object) [
        'courseid' => $mandatory,
        'cohortid' => $cohortids['NKV'],
        'mandatory' => 1,
        'timedue' => $now - 7 * DAYSECS,
        'recertifymonths' => 0,
        'createdby' => get_admin()->id,
        'timecreated' => $now,
    ]);
}

// Staff accounts to try the dashboards.
$system = context_system::instance();
$staff = [
    'coordo.nordkivu' => ['Coordonnateur', 'Nord-Kivu (démo)', 'Nord-Kivu', 'Division provinciale de la santé',
        'ecousp_provcoordinator'],
    'responsable.demo' => ['Responsable', 'pédagogique (démo)', 'Kinshasa', 'COUSP national', 'ecousp_pedagogicallead'],
];
foreach ($staff as $username => [$firstname, $lastname, $province, $organisation, $role]) {
    if ($DB->record_exists('user', ['username' => $username])) {
        // Learners created by an earlier version of this script had no country.
        $DB->set_field('user', 'country', $country, ['username' => $username, 'country' => '']);
        continue;
    }
    $userid = local_ecousp_demo_user(
        $username,
        $firstname,
        $lastname,
        $province,
        $organisation,
        'Formation',
        'CD',
        'manual',
        $options['password']
    );
    role_assign($DB->get_field('role', 'id', ['shortname' => $role]), $userid, $system->id);
}

cli_writeln("{$created} demonstration learner(s) and {$enrolments} enrolment(s) created.");
cli_writeln("Accounts coordo.nordkivu and responsable.demo, password: {$options['password']}");
