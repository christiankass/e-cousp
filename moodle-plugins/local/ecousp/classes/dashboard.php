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
 * Figures of the national and provincial dashboards.
 *
 * Counts learner enrolments (users holding a student role in a course through
 * an active enrolment). The province of a learner is their provincial cohort,
 * itself filled from the profile.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard {
    /** @var string Learners without a province. */
    public const NO_PROVINCE = 'none';

    /** @var string ISO code of the Democratic Republic of the Congo, the only country with provinces here. */
    public const DRC = 'CD';

    /** @var string Learners without a country. */
    public const NO_COUNTRY = 'none';

    /** @var string Learner who never opened the course. */
    public const REASON_NOTSTARTED = 'notstarted';

    /** @var string Learner who has not opened the course for a while. */
    public const REASON_INACTIVE = 'inactive';

    /** @var string Learner past the course end date or the due date of a cohort assignment. */
    public const REASON_LATE = 'late';

    /**
     * Whether the current user sees the national dashboard.
     *
     * @return bool
     */
    public static function can_view_national(): bool {
        return has_capability('local/ecousp:viewnationalreports', \context_system::instance());
    }

    /**
     * Whether the current user sees the dashboard of a province.
     *
     * Provincial coordinators see the province of their own profile; the
     * national team sees every province.
     *
     * @param string $province Province code.
     * @return bool
     */
    public static function can_view_province(string $province): bool {
        global $USER;
        if (!isset(setup::PROVINCES[$province])) {
            return false;
        }
        if (self::can_view_national()) {
            return true;
        }
        return has_capability('local/ecousp:viewprovincereports', \context_system::instance())
            && profile::get_coordinator_province((int) $USER->id) === $province;
    }

    /**
     * Whether the current user may open the dashboard page at all.
     *
     * @return bool
     */
    public static function can_view_any(): bool {
        $context = \context_system::instance();
        return has_any_capability(['local/ecousp:viewnationalreports', 'local/ecousp:viewprovincereports'], $context);
    }

    /**
     * Number of days without opening a course after which a learner is inactive.
     *
     * @return int
     */
    public static function inactivity_days(): int {
        $days = (int) get_config('local_ecousp', 'inactivitydays');
        return $days > 0 ? $days : 30;
    }

    /**
     * Compute the dashboard.
     *
     * The platform serves the DRC and international learners: the global view
     * splits by country and, for the DRC, by province.
     *
     * @param string|null $province Province code, null for no province filter.
     * @param int|null $now Reference time, for tests.
     * @param string|null $country ISO country code, null for every country.
     * @return array{summary: array, countries: array, provinces: array, courses: array, followup: array}
     */
    public static function get_data(?string $province = null, ?int $now = null, ?string $country = null): array {
        $now = $now ?? time();
        $inactiveafter = $now - self::inactivity_days() * DAYSECS;
        $enrolments = self::get_enrolments($province, $country);
        $duedates = self::get_due_dates();

        $summary = self::empty_metrics();
        $bycountry = [];
        $byprovince = [];
        $withcountries = $province === null && $country === null;
        $withprovinces = $province === null && ($country === null || $country === self::DRC);
        if ($withprovinces) {
            foreach (array_merge(array_keys(setup::PROVINCES), [self::NO_PROVINCE]) as $code) {
                $byprovince[$code] = self::empty_metrics();
            }
        }
        $bycourse = [];
        $followup = [];

        foreach ($enrolments as $row) {
            $completed = !empty($row->timecompleted);
            $started = $completed || !empty($row->lastaccess);
            $due = $duedates[$row->courseid . '-' . $row->userid] ?? 0;
            $late = !$completed && (
                ($row->enddate > 0 && $row->enddate < $now) || ($due > 0 && $due < $now)
            );
            $reference = $row->lastaccess ?: $row->enrolstart;
            $inactive = !$completed && $reference > 0 && $reference < $inactiveafter;

            $code = isset(setup::PROVINCES[(string) $row->province]) ? $row->province : self::NO_PROVINCE;
            $countrycode = $row->country !== '' ? $row->country : self::NO_COUNTRY;
            if (!isset($bycourse[$row->courseid])) {
                $bycourse[$row->courseid] = self::empty_metrics() + [
                    'courseid' => (int) $row->courseid,
                    'fullname' => $row->coursename,
                ];
            }
            $flags = [$started, $completed, $inactive, $late];
            self::add($summary, (int) $row->userid, ...$flags);
            self::add($bycourse[$row->courseid], (int) $row->userid, ...$flags);
            if ($withcountries) {
                $bycountry[$countrycode] = $bycountry[$countrycode] ?? self::empty_metrics();
                self::add($bycountry[$countrycode], (int) $row->userid, ...$flags);
            }
            // Learners abroad have no province: only DRC accounts go to the province table.
            if ($withprovinces && ($code !== self::NO_PROVINCE || $row->country === self::DRC)) {
                self::add($byprovince[$code], (int) $row->userid, ...$flags);
            }

            if ($inactive || $late) {
                $reasons = [];
                if (!$started) {
                    $reasons[] = self::REASON_NOTSTARTED;
                } else if ($inactive) {
                    $reasons[] = self::REASON_INACTIVE;
                }
                if ($late) {
                    $reasons[] = self::REASON_LATE;
                }
                $followup[] = (object) [
                    'userid' => (int) $row->userid,
                    'courseid' => (int) $row->courseid,
                    'coursename' => $row->coursename,
                    'province' => $code,
                    'country' => $row->country,
                    'lastaccess' => (int) $row->lastaccess,
                    'due' => (int) max($due, $row->enddate),
                    'reasons' => $reasons,
                ];
            }
        }

        // Longest silence first: never opened, then oldest access.
        usort($followup, fn($a, $b) => [$a->lastaccess, $a->userid, $a->courseid] <=> [$b->lastaccess, $b->userid, $b->courseid]);
        uasort($bycourse, fn($a, $b) => [$b['enrolments'], $a['fullname']] <=> [$a['enrolments'], $b['fullname']]);
        // The DRC on top, then most enrolments, learners without country last.
        uksort($bycountry, fn($a, $b) => [$b === self::DRC, $a === self::NO_COUNTRY, $bycountry[$b]['enrolments'], $a]
            <=> [$a === self::DRC, $b === self::NO_COUNTRY, $bycountry[$a]['enrolments'], $b]);

        return [
            'summary' => self::finish($summary),
            'countries' => array_map([self::class, 'finish'], $bycountry),
            'provinces' => array_map([self::class, 'finish'], $byprovince),
            'courses' => array_map([self::class, 'finish'], $bycourse),
            'followup' => $followup,
        ];
    }

    /**
     * Fresh counters.
     *
     * @return array
     */
    private static function empty_metrics(): array {
        return ['learners' => [], 'enrolments' => 0, 'started' => 0, 'completed' => 0, 'inactive' => 0, 'late' => 0];
    }

    /**
     * Count one enrolment.
     *
     * @param array $metrics Counters to update.
     * @param int $userid
     * @param bool $started
     * @param bool $completed
     * @param bool $inactive
     * @param bool $late
     */
    private static function add(array &$metrics, int $userid, bool $started, bool $completed, bool $inactive, bool $late): void {
        $metrics['enrolments']++;
        $metrics['learners'][$userid] = true;
        $metrics['started'] += (int) $started;
        $metrics['completed'] += (int) $completed;
        $metrics['inactive'] += (int) $inactive;
        $metrics['late'] += (int) $late;
    }

    /**
     * Turn the learner set into a count and add the rates, in whole percent.
     *
     * @param array $metrics
     * @return array
     */
    private static function finish(array $metrics): array {
        $metrics['learners'] = count($metrics['learners']);
        $total = $metrics['enrolments'];
        $metrics['startedrate'] = $total ? (int) round(100 * $metrics['started'] / $total) : 0;
        $metrics['completionrate'] = $total ? (int) round(100 * $metrics['completed'] / $total) : 0;
        return $metrics;
    }

    /**
     * One row per learner and course, with progress dates and province.
     *
     * @param string|null $province
     * @param string|null $country
     * @return \stdClass[]
     */
    private static function get_enrolments(?string $province, ?string $country): array {
        global $DB;

        $studentroles = array_keys(get_archetype_roles('student'));
        if (!$studentroles) {
            return [];
        }
        [$rolesql, $params] = $DB->get_in_or_equal($studentroles, SQL_PARAMS_NAMED, 'role');

        $params += [
            'siteid' => SITEID,
            'enrolenabled' => ENROL_INSTANCE_ENABLED,
            'ueactive' => ENROL_USER_ACTIVE,
            'ctxcourse' => CONTEXT_COURSE,
            'component' => 'local_ecousp',
            'prefix' => cohorts::IDNUMBER_PREFIX . '%',
        ];
        $provincejoin = "LEFT JOIN (
                             SELECT cm.userid, MIN(ch.idnumber) AS idnumber
                               FROM {cohort_members} cm
                               JOIN {cohort} ch ON ch.id = cm.cohortid
                              WHERE ch.component = :component AND " . $DB->sql_like('ch.idnumber', ':prefix') . "
                           GROUP BY cm.userid
                         ) pc ON pc.userid = u.id";
        $where = '';
        if ($province !== null) {
            $provincejoin = str_replace('LEFT JOIN', 'JOIN', $provincejoin);
            $where = 'AND pc.idnumber = :provinceidnumber';
            $params['provinceidnumber'] = cohorts::IDNUMBER_PREFIX . $province;
        }
        if ($country !== null) {
            $where .= ' AND u.country = :country';
            $params['country'] = $country;
        }

        // A learner may be enrolled twice in a course (manual and self): one row per pair.
        $sql = "SELECT " . $DB->sql_concat('u.id', "'-'", 'c.id') . " AS pairid,
                       u.id AS userid, u.country, c.id AS courseid, c.fullname AS coursename, c.enddate,
                       MIN(CASE WHEN ue.timestart > 0 THEN ue.timestart ELSE ue.timecreated END) AS enrolstart,
                       MAX(ula.timeaccess) AS lastaccess, MAX(cc.timecompleted) AS timecompleted,
                       MAX(pc.idnumber) AS provinceidnumber
                  FROM {user_enrolments} ue
                  JOIN {enrol} e ON e.id = ue.enrolid AND e.status = :enrolenabled
                  JOIN {course} c ON c.id = e.courseid AND c.id <> :siteid
                  JOIN {user} u ON u.id = ue.userid AND u.deleted = 0 AND u.suspended = 0
                  $provincejoin
             LEFT JOIN {user_lastaccess} ula ON ula.userid = u.id AND ula.courseid = c.id
             LEFT JOIN {course_completions} cc ON cc.userid = u.id AND cc.course = c.id
                 WHERE ue.status = :ueactive $where
                       AND EXISTS (
                           SELECT 1
                             FROM {role_assignments} ra
                             JOIN {context} ctx ON ctx.id = ra.contextid
                            WHERE ra.userid = u.id AND ra.roleid $rolesql
                                  AND ctx.contextlevel = :ctxcourse AND ctx.instanceid = c.id
                       )
              GROUP BY u.id, u.country, c.id, c.fullname, c.enddate";
        $rows = $DB->get_records_sql($sql, $params);

        $prefixlength = strlen(cohorts::IDNUMBER_PREFIX);
        foreach ($rows as $row) {
            $row->province = $row->provinceidnumber ? substr($row->provinceidnumber, $prefixlength) : null;
            $row->country = (string) $row->country;
            $row->enddate = (int) $row->enddate;
            $row->enrolstart = (int) $row->enrolstart;
            $row->lastaccess = (int) $row->lastaccess;
            $row->timecompleted = (int) $row->timecompleted;
        }
        return $rows;
    }

    /**
     * Earliest due date of the cohort assignments of each learner, keyed "courseid-userid".
     *
     * @return int[]
     */
    private static function get_due_dates(): array {
        global $DB;
        $records = $DB->get_recordset_sql(
            "SELECT a.courseid, cm.userid, MIN(a.timedue) AS timedue
               FROM {local_ecousp_assignment} a
               JOIN {cohort_members} cm ON cm.cohortid = a.cohortid
              WHERE a.timedue > 0
           GROUP BY a.courseid, cm.userid"
        );
        $dates = [];
        foreach ($records as $record) {
            $dates[$record->courseid . '-' . $record->userid] = (int) $record->timedue;
        }
        $records->close();
        return $dates;
    }
}
