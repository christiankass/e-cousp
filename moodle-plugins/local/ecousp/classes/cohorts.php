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

namespace local_ecousp;

/**
 * One cohort per province, filled from the province of the user profile.
 *
 * Only accounts whose country is the DRC (or not set) join a provincial
 * cohort: international learners are followed by country instead.
 *
 * The cohorts belong to this plugin (component local_ecousp), so their members
 * cannot be edited by hand: the profile is the single source of truth. They
 * can be used anywhere Moodle accepts a cohort, for example the cohort sync
 * enrolment method to enrol a whole province in a course.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cohorts {
    /** @var string Prefix of the cohort idnumber, followed by the province code. */
    public const IDNUMBER_PREFIX = 'ecousp_prov_';

    /**
     * Create the missing provincial cohorts.
     */
    public static function create_cohorts(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');

        $contextid = \context_system::instance()->id;
        foreach (setup::PROVINCES as $code => $name) {
            if ($DB->record_exists('cohort', ['idnumber' => self::IDNUMBER_PREFIX . $code])) {
                continue;
            }
            cohort_add_cohort((object) [
                'contextid' => $contextid,
                'name' => get_string('cohortname', 'local_ecousp', $name),
                'idnumber' => self::IDNUMBER_PREFIX . $code,
                'description' => get_string('cohortdescription', 'local_ecousp', $name),
                'descriptionformat' => FORMAT_HTML,
                'component' => 'local_ecousp',
                'visible' => 1,
            ]);
        }
    }

    /**
     * Provincial cohort ids, indexed by province code.
     *
     * @return int[]
     */
    public static function get_cohortids(): array {
        global $DB;
        $records = $DB->get_records_select(
            'cohort',
            'component = :component AND ' . $DB->sql_like('idnumber', ':prefix'),
            ['component' => 'local_ecousp', 'prefix' => self::IDNUMBER_PREFIX . '%'],
            '',
            'id, idnumber'
        );
        $ids = [];
        foreach ($records as $record) {
            $ids[substr($record->idnumber, strlen(self::IDNUMBER_PREFIX))] = (int) $record->id;
        }
        return $ids;
    }

    /**
     * Put a user in the cohort of the province of their profile, and only that one.
     *
     * @param int $userid
     * @param int[]|null $cohortids From get_cohortids(), passed in when syncing many users.
     * @return bool True when the membership changed.
     */
    public static function sync_user(int $userid, ?array $cohortids = null): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/cohort/lib.php');

        $cohortids = $cohortids ?? self::get_cohortids();
        if (!$cohortids) {
            return false;
        }
        $user = $DB->get_record('user', ['id' => $userid], 'id, deleted, country');
        // Provinces only make sense for people working in the DRC (or who have not set a country yet).
        $indrc = $user && !$user->deleted && in_array($user->country, ['', dashboard::DRC], true);
        $province = $indrc ? profile::get_user_province($userid) : null;
        $wanted = ($province && isset($cohortids[$province])) ? $cohortids[$province] : null;

        [$insql, $params] = $DB->get_in_or_equal(array_values($cohortids), SQL_PARAMS_NAMED);
        $params['userid'] = $userid;
        $current = $DB->get_fieldset_select('cohort_members', 'cohortid', "userid = :userid AND cohortid $insql", $params);

        $changed = false;
        foreach ($current as $cohortid) {
            if ((int) $cohortid !== $wanted) {
                cohort_remove_member($cohortid, $userid);
                $changed = true;
            }
        }
        if ($wanted && !in_array($wanted, array_map('intval', $current), true)) {
            cohort_add_member($wanted, $userid);
            $changed = true;
        }
        return $changed;
    }

    /**
     * Resynchronise every user who has a province or a provincial cohort.
     *
     * @return int Number of users whose membership changed.
     */
    public static function sync_all(): int {
        global $DB;
        $cohortids = self::get_cohortids();
        if (!$cohortids) {
            return 0;
        }
        $userids = [];
        $fieldid = profile::province_fieldid();
        if ($fieldid) {
            $userids = $DB->get_fieldset_sql(
                "SELECT d.userid
                   FROM {user_info_data} d
                   JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                  WHERE d.fieldid = :fieldid",
                ['fieldid' => $fieldid]
            );
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($cohortids), SQL_PARAMS_NAMED);
        $members = $DB->get_fieldset_select('cohort_members', 'userid', "cohortid $insql", $params);

        $changed = 0;
        foreach (array_unique(array_merge($userids, $members)) as $userid) {
            if (self::sync_user((int) $userid, $cohortids)) {
                $changed++;
            }
        }
        return $changed;
    }
}
