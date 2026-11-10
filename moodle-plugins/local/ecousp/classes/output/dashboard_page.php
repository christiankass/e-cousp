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

namespace local_ecousp\output;

use local_ecousp\dashboard;
use local_ecousp\setup;
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * National or provincial dashboard.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class dashboard_page implements renderable, templatable {
    /** @var int Learners listed on the page; the download holds all of them. */
    public const FOLLOWUP_LIMIT = 50;

    /**
     * Constructor.
     *
     * @param array $data From {@see dashboard::get_data()}.
     * @param string|null $province Province code, null when not looking at one province.
     * @param bool $national Whether the viewer may switch country or province.
     * @param string $downloadselector HTML of the download form.
     * @param string|null $country ISO country code, null for every country.
     */
    public function __construct(
        /** @var array Dashboard figures. */
        protected array $data,
        /** @var string|null Province shown. */
        protected ?string $province,
        /** @var bool Viewer has the global dashboard. */
        protected bool $national,
        /** @var string Download form. */
        protected string $downloadselector,
        /** @var string|null Country shown. */
        protected ?string $country = null
    ) {
    }

    /**
     * Data for local_ecousp/dashboard.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $summary = $this->data['summary'];
        $baseurl = new moodle_url('/local/ecousp/dashboard.php');
        $strftime = get_string('strftimedatefullshort', 'langconfig');

        $provinces = [];
        $idle = [];
        foreach ($this->data['provinces'] as $code => $metrics) {
            $isprovince = $code !== dashboard::NO_PROVINCE;
            if (!$metrics['enrolments']) {
                // Listed in one line under the table, to keep it short.
                if ($isprovince) {
                    $idle[] = setup::PROVINCES[$code];
                }
                continue;
            }
            $provinces[] = $this->export_metrics($metrics) + [
                'name' => $isprovince ? setup::PROVINCES[$code] : get_string('noprovince', 'local_ecousp'),
                'url' => $isprovince ? (new moodle_url($baseurl, ['province' => $code]))->out(false) : null,
            ];
        }

        $countries = [];
        foreach ($this->data['countries'] as $code => $metrics) {
            $known = $code !== dashboard::NO_COUNTRY;
            $countries[] = $this->export_metrics($metrics) + [
                'name' => self::country_name($known ? $code : ''),
                'url' => $known ? (new moodle_url($baseurl, ['country' => $code]))->out(false) : null,
            ];
        }

        $courses = [];
        foreach ($this->data['courses'] as $metrics) {
            $courses[] = $this->export_metrics($metrics) + [
                'name' => format_string($metrics['fullname'], true, ['context' => \context_course::instance($metrics['courseid'])]),
                'url' => (new moodle_url('/report/completion/index.php', ['course' => $metrics['courseid']]))->out(false),
            ];
        }

        $followup = [];
        $rows = array_slice($this->data['followup'], 0, self::FOLLOWUP_LIMIT);
        $users = self::get_users(array_column($rows, 'userid'));
        foreach ($rows as $row) {
            $user = $users[$row->userid];
            $followup[] = [
                'name' => fullname($user),
                'email' => $user->email,
                'profileurl' => (new moodle_url('/user/view.php', ['id' => $row->userid, 'course' => $row->courseid]))->out(false),
                'course' => format_string($row->coursename, true, ['context' => \context_course::instance($row->courseid)]),
                'courseurl' => (new moodle_url('/course/view.php', ['id' => $row->courseid]))->out(false),
                'location' => self::location($row->country, $row->province),
                'lastaccess' => $row->lastaccess ? userdate($row->lastaccess, $strftime) : get_string('never'),
                'due' => $row->due ? userdate($row->due, $strftime) : '',
                'reasons' => array_map(fn($reason) => [
                    'label' => get_string('reason_' . $reason, 'local_ecousp'),
                    'tone' => $reason,
                ], $row->reasons),
            ];
        }

        $countryoptions = [];
        foreach (self::get_countries_in_use() as $code => $name) {
            $countryoptions[] = ['value' => 'c-' . $code, 'label' => $name,
                'selected' => $this->province === null && $this->country === $code];
        }
        $provinceoptions = [];
        foreach (setup::PROVINCES as $code => $name) {
            $provinceoptions[] = ['value' => 'p-' . $code, 'label' => $name, 'selected' => $this->province === $code];
        }

        if ($this->province !== null) {
            [$scope, $eyebrow] = [setup::PROVINCES[$this->province], 'dashboard_provincial'];
        } else if ($this->country !== null) {
            [$scope, $eyebrow] = [self::country_name($this->country), 'dashboard_country'];
        } else {
            [$scope, $eyebrow] = [get_string('allcountries', 'local_ecousp'), 'dashboard_global'];
        }
        $isglobal = $this->province === null && $this->country === null;

        $days = dashboard::inactivity_days();
        return [
            'showlocation' => $this->province === null,
            'canswitch' => $this->national,
            'scope' => $scope,
            'eyebrow' => get_string($eyebrow, 'local_ecousp'),
            'actionurl' => $baseurl->out(false),
            'nationalurl' => $this->national && !$isglobal ? $baseurl->out(false) : null,
            'allselected' => $isglobal,
            'countryoptions' => $countryoptions,
            'provinceoptions' => $provinceoptions,
            'countries' => $countries,
            'showcountries' => (bool) $countries,
            'showprovinces' => (bool) $this->data['provinces'],
            'kpis' => [
                ['label' => get_string('kpi_learners', 'local_ecousp'), 'value' => $summary['learners'],
                    'hint' => get_string('kpi_learners_hint', 'local_ecousp')],
                ['label' => get_string('kpi_enrolments', 'local_ecousp'), 'value' => $summary['enrolments'],
                    'hint' => get_string('kpi_enrolments_hint', 'local_ecousp')],
                ['label' => get_string('kpi_started', 'local_ecousp'), 'value' => $summary['startedrate'] . ' %',
                    'hint' => get_string('kpi_ofenrolments', 'local_ecousp', $summary['started']),
                    'rate' => $summary['startedrate']],
                ['label' => get_string('kpi_completed', 'local_ecousp'), 'value' => $summary['completionrate'] . ' %',
                    'hint' => get_string('kpi_ofenrolments', 'local_ecousp', $summary['completed']),
                    'rate' => $summary['completionrate'], 'good' => true],
                ['label' => get_string('kpi_inactive', 'local_ecousp'), 'value' => $summary['inactive'],
                    'hint' => get_string('kpi_inactive_hint', 'local_ecousp', $days), 'alert' => $summary['inactive'] > 0],
                ['label' => get_string('kpi_late', 'local_ecousp'), 'value' => $summary['late'],
                    'hint' => get_string('kpi_late_hint', 'local_ecousp'), 'alert' => $summary['late'] > 0],
            ],
            'provinces' => $provinces,
            'hasprovinces' => (bool) $provinces,
            'idleprovinces' => $idle ? get_string('idleprovinces', 'local_ecousp', implode(', ', $idle)) : null,
            'courses' => $courses,
            'hascourses' => (bool) $courses,
            'followup' => $followup,
            'hasfollowup' => (bool) $followup,
            'followupintro' => get_string('followup_intro', 'local_ecousp', $days),
            'followuptruncated' => count($this->data['followup']) > self::FOLLOWUP_LIMIT
                ? get_string('followup_truncated', 'local_ecousp', [
                    'shown' => self::FOLLOWUP_LIMIT, 'total' => count($this->data['followup'])])
                : null,
            'followupcount' => count($this->data['followup']),
            'downloadselector' => $this->downloadselector,
        ];
    }

    /**
     * Metrics in template form.
     *
     * @param array $metrics
     * @return array
     */
    private function export_metrics(array $metrics): array {
        return [
            'learners' => $metrics['learners'],
            'enrolments' => $metrics['enrolments'],
            'startedrate' => $metrics['startedrate'],
            'completionrate' => $metrics['completionrate'],
            'inactive' => $metrics['inactive'],
            'late' => $metrics['late'],
        ];
    }

    /**
     * Where a learner works: the province for the DRC, otherwise the country.
     *
     * @param string $country ISO country code, may be empty.
     * @param string $province Province code or {@see dashboard::NO_PROVINCE}.
     * @return string
     */
    public static function location(string $country, string $province): string {
        if (isset(setup::PROVINCES[$province]) || $country === dashboard::DRC) {
            return self::province_name($province);
        }
        return self::country_name($country);
    }

    /**
     * Display name of a country code.
     *
     * @param string $code ISO country code, empty when not set.
     * @return string
     */
    public static function country_name(string $code): string {
        $countries = get_string_manager()->get_list_of_countries(true);
        return $countries[$code] ?? get_string('nocountry', 'local_ecousp');
    }

    /**
     * Countries of the active accounts, by name, for the view switch.
     *
     * @return string[] Country names keyed by ISO code, the DRC first.
     */
    public static function get_countries_in_use(): array {
        global $DB;
        $codes = $DB->get_fieldset_select('user', 'DISTINCT country', "deleted = 0 AND country <> ''");
        $codes[] = dashboard::DRC;
        $countries = array_intersect_key(get_string_manager()->get_list_of_countries(true), array_flip($codes));
        \core_collator::asort($countries);
        return [dashboard::DRC => $countries[dashboard::DRC]] + $countries;
    }

    /**
     * Display name of a province code.
     *
     * @param string $code
     * @return string
     */
    public static function province_name(string $code): string {
        return setup::PROVINCES[$code] ?? get_string('noprovince', 'local_ecousp');
    }

    /**
     * Users with the fields needed for their full name and email.
     *
     * @param int[] $userids
     * @return \stdClass[]
     */
    public static function get_users(array $userids): array {
        global $DB;
        if (!$userids) {
            return [];
        }
        $fields = \core_user\fields::for_name()->with_identity(\context_system::instance())->including('email');
        $select = $fields->get_sql('', false, '', '', false)->selects;
        return $DB->get_records_list('user', 'id', array_unique($userids), '', 'id, ' . $select);
    }
}
