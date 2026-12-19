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
 * Upgrade steps for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade local_ecousp.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_ecousp_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026111001) {
        // Visitors could only log in: open account creation with e-mail confirmation.
        \local_ecousp\signup::enable();
        upgrade_plugin_savepoint(true, 2026111001, 'local', 'ecousp');
    }

    if ($oldversion < 2026111100) {
        // Profile fields, provincial cohorts and their first fill. The province is optional:
        // the platform also serves learners outside the DRC (it was required in early test builds).
        \local_ecousp\profile::create_fields();
        \local_ecousp\profile::make_province_optional();
        \local_ecousp\cohorts::create_cohorts();
        \local_ecousp\cohorts::sync_all();

        // Provincial coordinators now work at system level, on the province of their profile.
        $roleid = $DB->get_field('role', 'id', ['shortname' => 'ecousp_provcoordinator']);
        if ($roleid) {
            $levels = get_role_contextlevels($roleid);
            if (!in_array(CONTEXT_SYSTEM, $levels)) {
                set_role_contextlevels($roleid, array_merge($levels, [CONTEXT_SYSTEM]));
            }
        }

        upgrade_plugin_savepoint(true, 2026111100, 'local', 'ecousp');
    }

    if ($oldversion < 2026111101) {
        // The province menu selected Kinshasa by default: add a "none" choice at the top.
        \local_ecousp\profile::add_province_none_option();
        upgrade_plugin_savepoint(true, 2026111101, 'local', 'ecousp');
    }

    if ($oldversion < 2026111102) {
        // Shorter sign-up form: e-mail as sign-in name, organisation and service asked later.
        \local_ecousp\signup::enable();
        \local_ecousp\profile::shorten_signup();
        upgrade_plugin_savepoint(true, 2026111102, 'local', 'ecousp');
    }

    if ($oldversion < 2026111103) {
        // Sign-up asks only e-mail and password: names, country and province are asked at first login.
        \local_ecousp\profile::shorten_signup();
        upgrade_plugin_savepoint(true, 2026111103, 'local', 'ecousp');
    }

    if ($oldversion < 2026112300) {
        // Completion certificates with QR code and public verification page.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('local_ecousp_certificate');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('code', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('fullname', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('coursename', XMLDB_TYPE_CHAR, '1333', null, XMLDB_NOTNULL, null, null);
        $table->add_field('durationminutes', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecompleted', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timerevoked', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revokedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('revokedreason', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_key('courseid', XMLDB_KEY_FOREIGN, ['courseid'], 'course', ['id']);
        $table->add_index('code', XMLDB_INDEX_UNIQUE, ['code']);
        $table->add_index('userid-courseid', XMLDB_INDEX_UNIQUE, ['userid', 'courseid']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        // Courses already completed get their certificate, without a notification burst.
        \local_ecousp\certificate::issue_missing(false, PHP_INT_MAX);
        upgrade_plugin_savepoint(true, 2026112300, 'local', 'ecousp');
    }

    if ($oldversion < 2026112401) {
        // Signatory of the certificates: Christian Ngandu, coordinator of the COUSP.
        // Values already changed by an administrator are kept.
        if (trim((string) get_config('local_ecousp', 'certsignatoryname')) === '') {
            set_config('certsignatoryname', 'Christian Ngandu', 'local_ecousp');
        }
        $title = trim((string) get_config('local_ecousp', 'certsignatorytitle'));
        if ($title === '' || $title === 'Direction du COUSP, INSP') {
            set_config('certsignatorytitle', 'Coordonnateur du COUSP, INSP', 'local_ecousp');
        }
        upgrade_plugin_savepoint(true, 2026112401, 'local', 'ecousp');
    }

    if ($oldversion < 2026120800) {
        // Fresh installs lost "log in with the e-mail address": Moodle applies its default
        // settings after the plugins are installed. Accounts whose address has characters
        // not allowed in usernames (+, ') could not log in.
        \local_ecousp\signup::enable();
        upgrade_plugin_savepoint(true, 2026120800, 'local', 'ecousp');
    }

    if ($oldversion < 2026120900) {
        // Trainer space without site administration: requests to become a trainer.
        $dbman = $DB->get_manager();
        $table = new xmldb_table('local_ecousp_trainer_req');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('organisation', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('position', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('expertise', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('courseidea', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
        $table->add_field('motivation', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('status', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'pending');
        $table->add_field('reviewerid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('reviewcomment', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timereviewed', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
        $table->add_index('status', XMLDB_INDEX_NOTUNIQUE, ['status']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        // New capability first, then the "Formateur e-COUSP" role and the right to
        // decide on requests for the pedagogical leads.
        // Certificates and diplomas issued by the trainer, with the final grade.
        $table = new xmldb_table('local_ecousp_course_meta');
        foreach (
            [
            new xmldb_field('certmode', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'auto', 'confidentiality'),
            new xmldb_field('doctype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'certificate', 'certmode'),
            ] as $field
        ) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }
        $table = new xmldb_table('local_ecousp_certificate');
        foreach (
            [
            new xmldb_field('doctype', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, 'certificate', 'revokedreason'),
            new xmldb_field('grade', XMLDB_TYPE_CHAR, '50', null, null, null, null, 'doctype'),
            new xmldb_field('issuedby', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'grade'),
            new xmldb_field('issuername', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'issuedby'),
            ] as $field
        ) {
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        update_capabilities('local_ecousp');
        \local_ecousp\setup::create_roles();
        upgrade_plugin_savepoint(true, 2026120900, 'local', 'ecousp');
    }

    if ($oldversion < 2026121200) {
        // Security: the province of a provincial coordinator no longer comes from their own
        // (self-editable) profile. Existing coordinators keep the province they have today.
        $users = get_users_by_capability(\context_system::instance(), 'local/ecousp:viewprovincereports', 'u.id');
        foreach ($users as $user) {
            \local_ecousp\profile::assign_coordinator_province((int) $user->id);
        }
        upgrade_plugin_savepoint(true, 2026121200, 'local', 'ecousp');
    }

    if ($oldversion < 2026121901) {
        // New course photos that show health work: replace the old shipped ones still in use.
        \local_ecousp\cover_refresh::run();
        upgrade_plugin_savepoint(true, 2026121901, 'local', 'ecousp');
    }

    if ($oldversion < 2026121902) {
        // The first pass only knew the old photos by their SHA-1 and missed some imported courses:
        // also recognise the photos by the file name the importer and the demo script give them.
        \local_ecousp\cover_refresh::run(null, true);
        upgrade_plugin_savepoint(true, 2026121902, 'local', 'ecousp');
    }

    return true;
}
