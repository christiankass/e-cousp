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
 * Tests for the national and provincial dashboards.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\dashboard
 * @covers     \local_ecousp\output\dashboard_page
 */
final class dashboard_test extends \advanced_testcase {
    /** @var int Reference time of the scenario. */
    private const NOW = 1790000000;

    /**
     * Two courses, learners in Kinshasa, Nord-Kivu and without province.
     *
     * @return array Users and courses by name.
     */
    private function scenario(): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $now = self::NOW;

        $c1 = $generator->create_course(['fullname' => 'Surveillance', 'enablecompletion' => 1]);
        $c2 = $generator->create_course(['fullname' => 'Riposte', 'enablecompletion' => 1,
            'startdate' => $now - 90 * DAYSECS, 'enddate' => $now - 5 * DAYSECS]);

        $users = [
            'done' => $generator->create_user(['profile_field_ecouspprovince' => 'Kinshasa']),
            'active' => $generator->create_user(['profile_field_ecouspprovince' => 'Kinshasa']),
            'silent' => $generator->create_user(['profile_field_ecouspprovince' => 'Nord-Kivu']),
            'never' => $generator->create_user(['profile_field_ecouspprovince' => 'Nord-Kivu']),
            'nowhere' => $generator->create_user(),
        ];
        $enrol = function (
            string $user,
            \stdClass $course,
            int $start,
            ?int $access = null,
            ?int $completed = null
        ) use (
            $generator,
            $users,
            $DB
        ) {
            $userid = $users[$user]->id;
            $generator->enrol_user($userid, $course->id, 'student', 'manual', $start);
            if ($access) {
                $DB->insert_record('user_lastaccess', ['userid' => $userid, 'courseid' => $course->id, 'timeaccess' => $access]);
            }
            if ($completed) {
                $DB->insert_record('course_completions', ['userid' => $userid, 'course' => $course->id,
                    'timeenrolled' => $start, 'timestarted' => $start, 'timecompleted' => $completed, 'reaggregate' => 0]);
            }
        };
        $enrol('done', $c1, $now - 60 * DAYSECS, $now - 40 * DAYSECS, $now - 40 * DAYSECS);
        $enrol('active', $c1, $now - 60 * DAYSECS, $now - DAYSECS);
        $enrol('silent', $c1, $now - 90 * DAYSECS, $now - 45 * DAYSECS);
        $enrol('never', $c1, $now - 40 * DAYSECS);
        $enrol('nowhere', $c1, $now - 2 * DAYSECS);
        // Course 2 ended five days ago.
        $enrol('active', $c2, $now - 20 * DAYSECS, $now - 2 * DAYSECS);
        $enrol('done', $c2, $now - 20 * DAYSECS, $now - 10 * DAYSECS, $now - 10 * DAYSECS);

        // A teacher is not a learner.
        $teacher = $generator->create_user(['profile_field_ecouspprovince' => 'Kinshasa']);
        $generator->enrol_user($teacher->id, $c1->id, 'editingteacher');

        return ['users' => $users, 'c1' => $c1, 'c2' => $c2];
    }

    /**
     * National figures, per province and per course.
     */
    public function test_national(): void {
        $this->resetAfterTest();
        $s = $this->scenario();
        $data = dashboard::get_data(null, self::NOW);

        $summary = $data['summary'];
        $this->assertSame(5, $summary['learners']);
        $this->assertSame(7, $summary['enrolments']);
        $this->assertSame(5, $summary['started']);
        $this->assertSame(2, $summary['completed']);
        $this->assertSame(71, $summary['startedrate']);
        $this->assertSame(29, $summary['completionrate']);
        $this->assertSame(2, $summary['inactive']);
        $this->assertSame(1, $summary['late']);

        $this->assertCount(27, $data['provinces']);
        $kin = $data['provinces']['KIN'];
        $this->assertSame([2, 4, 4, 2, 0, 1], [$kin['learners'], $kin['enrolments'], $kin['started'], $kin['completed'],
            $kin['inactive'], $kin['late']]);
        $this->assertSame(50, $kin['completionrate']);
        $nkv = $data['provinces']['NKV'];
        $this->assertSame([2, 2, 1, 0, 2, 0], [$nkv['learners'], $nkv['enrolments'], $nkv['started'], $nkv['completed'],
            $nkv['inactive'], $nkv['late']]);
        // Without a country, a learner without province is not counted as a DRC learner.
        $this->assertSame(0, $data['provinces'][dashboard::NO_PROVINCE]['enrolments']);
        $this->assertSame([dashboard::NO_COUNTRY], array_keys($data['countries']));
        $this->assertSame(7, $data['countries'][dashboard::NO_COUNTRY]['enrolments']);
        $this->assertSame(0, $data['provinces']['ITU']['enrolments']);

        // Most enrolled course first.
        $this->assertSame([(int) $s['c1']->id, (int) $s['c2']->id], array_keys($data['courses']));
        $this->assertSame(5, $data['courses'][$s['c1']->id]['enrolments']);
        $this->assertSame(50, $data['courses'][$s['c2']->id]['completionrate']);

        // Never opened first, then the oldest access.
        $followup = array_map(fn($row) => [$row->userid, $row->courseid, $row->reasons], $data['followup']);
        $this->assertSame([
            [(int) $s['users']['never']->id, (int) $s['c1']->id, [dashboard::REASON_NOTSTARTED]],
            [(int) $s['users']['silent']->id, (int) $s['c1']->id, [dashboard::REASON_INACTIVE]],
            [(int) $s['users']['active']->id, (int) $s['c2']->id, [dashboard::REASON_LATE]],
        ], $followup);
    }

    /**
     * Learners abroad are counted by country, never by province.
     */
    public function test_international(): void {
        global $DB;
        $this->resetAfterTest();
        $s = $this->scenario();
        $generator = $this->getDataGenerator();
        foreach ($s['users'] as $name => $user) {
            if ($name !== 'nowhere') {
                $DB->set_field('user', 'country', 'CD', ['id' => $user->id]);
            }
        }
        // A learner in Senegal who picked a province anyway, and a DRC learner without province.
        $dakar = $generator->create_user(['country' => 'SN', 'profile_field_ecouspprovince' => 'Kinshasa']);
        $generator->enrol_user($dakar->id, $s['c1']->id, 'student', 'manual', self::NOW - 40 * DAYSECS);
        $goma = $generator->create_user(['country' => 'CD']);
        $generator->enrol_user($goma->id, $s['c1']->id, 'student', 'manual', self::NOW - DAYSECS);

        $data = dashboard::get_data(null, self::NOW);
        $this->assertSame(9, $data['summary']['enrolments']);
        // The DRC first, then by enrolments, no country last.
        $this->assertSame([dashboard::DRC, 'SN', dashboard::NO_COUNTRY], array_keys($data['countries']));
        $this->assertSame(7, $data['countries'][dashboard::DRC]['enrolments']);
        $this->assertSame(1, $data['countries']['SN']['inactive']);
        // Senegal is not in Kinshasa; the DRC learner without province is.
        $this->assertSame(4, $data['provinces']['KIN']['enrolments']);
        $this->assertSame(1, $data['provinces'][dashboard::NO_PROVINCE]['enrolments']);

        $senegal = dashboard::get_data(null, self::NOW, 'SN');
        $this->assertSame(1, $senegal['summary']['enrolments']);
        $this->assertSame([], $senegal['countries']);
        $this->assertSame([], $senegal['provinces']);
        $this->assertSame([dashboard::REASON_NOTSTARTED], $senegal['followup'][0]->reasons);
        $this->assertSame('Senegal', output\dashboard_page::location('SN', dashboard::NO_PROVINCE));

        $drc = dashboard::get_data(null, self::NOW, dashboard::DRC);
        $this->assertSame(7, $drc['summary']['enrolments']);
        $this->assertCount(27, $drc['provinces']);
    }

    /**
     * A province only counts the learners of its cohort.
     */
    public function test_province(): void {
        $this->resetAfterTest();
        $s = $this->scenario();
        $data = dashboard::get_data('NKV', self::NOW);
        $this->assertSame(2, $data['summary']['learners']);
        $this->assertSame(2, $data['summary']['enrolments']);
        $this->assertSame([], $data['provinces']);
        $this->assertSame([(int) $s['c1']->id], array_keys($data['courses']));
        $this->assertCount(2, $data['followup']);

        $this->assertSame(0, dashboard::get_data('ITU', self::NOW)['summary']['enrolments']);
    }

    /**
     * Due dates of cohort assignments make learners late.
     */
    public function test_assignment_due_date(): void {
        global $DB;
        $this->resetAfterTest();
        $s = $this->scenario();
        $DB->insert_record('local_ecousp_assignment', (object) [
            'courseid' => $s['c1']->id,
            'cohortid' => cohorts::get_cohortids()['KIN'],
            'mandatory' => 1,
            'timedue' => self::NOW - DAYSECS,
            'createdby' => 2,
            'timecreated' => self::NOW,
        ]);
        $data = dashboard::get_data('KIN', self::NOW);
        $this->assertSame(2, $data['summary']['late']);
        $rows = array_values(array_filter($data['followup'], fn($row) => $row->courseid == $s['c1']->id));
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $this->assertSame((int) $s['users']['active']->id, $row->userid);
        $this->assertSame([dashboard::REASON_LATE], $row->reasons);
        $this->assertSame(self::NOW - DAYSECS, $row->due);
    }

    /**
     * Who sees which dashboard.
     */
    public function test_access(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $system = \context_system::instance();

        $lead = $generator->create_user();
        $generator->role_assign($DB->get_field('role', 'id', ['shortname' => 'ecousp_pedagogicallead']), $lead->id, $system);
        $coordinator = $generator->create_user(['profile_field_ecouspprovince' => 'Sud-Kivu']);
        $generator->role_assign($DB->get_field('role', 'id', ['shortname' => 'ecousp_provcoordinator']), $coordinator->id, $system);
        $learner = $generator->create_user(['profile_field_ecouspprovince' => 'Sud-Kivu']);

        $this->setUser($lead);
        $this->assertTrue(dashboard::can_view_any());
        $this->assertTrue(dashboard::can_view_national());
        $this->assertTrue(dashboard::can_view_province('KIN'));
        $this->assertFalse(dashboard::can_view_province('XXX'));

        $this->setUser($coordinator);
        $this->assertTrue(dashboard::can_view_any());
        $this->assertFalse(dashboard::can_view_national());
        $this->assertTrue(dashboard::can_view_province('SKV'));
        $this->assertFalse(dashboard::can_view_province('KIN'));

        $this->setUser($learner);
        $this->assertFalse(dashboard::can_view_any());
        $this->assertFalse(dashboard::can_view_province('SKV'));
    }

    /**
     * A provincial coordinator cannot widen their view by editing their own profile.
     */
    public function test_coordinator_cannot_change_own_province(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $system = \context_system::instance();
        $coordinator = $generator->create_user(['profile_field_ecouspprovince' => 'Nord-Kivu']);
        $generator->role_assign($DB->get_field('role', 'id', ['shortname' => 'ecousp_provcoordinator']), $coordinator->id, $system);
        $this->assertSame('NKV', \local_ecousp\profile::get_coordinator_province((int) $coordinator->id));

        // The coordinator picks Kinshasa in their own profile.
        $this->setUser($coordinator);
        profile_save_data((object) ['id' => $coordinator->id, 'profile_field_ecouspprovince' => 'Kinshasa']);
        user_update_user((object) ['id' => $coordinator->id], false, true);
        $this->assertSame('KIN', \local_ecousp\profile::get_user_province((int) $coordinator->id));
        $this->assertTrue(dashboard::can_view_province('NKV'));
        $this->assertFalse(dashboard::can_view_province('KIN'));

        // An administrator moves the coordinator: the assignment follows.
        $this->setAdminUser();
        profile_save_data((object) ['id' => $coordinator->id, 'profile_field_ecouspprovince' => 'Kinshasa']);
        user_update_user((object) ['id' => $coordinator->id], false, true);
        $this->setUser($coordinator);
        $this->assertTrue(dashboard::can_view_province('KIN'));
        $this->assertFalse(dashboard::can_view_province('NKV'));
    }

    /**
     * The page data renders with the template.
     */
    public function test_render(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->scenario();
        $PAGE->set_url('/local/ecousp/dashboard.php');

        $output = $PAGE->get_renderer('core');
        $page = new output\dashboard_page(dashboard::get_data(null, self::NOW), null, true, '');
        $context = $page->export_for_template($output);
        $this->assertCount(6, $context['kpis']);
        // Kinshasa and Nord-Kivu; the others in one line.
        $this->assertSame(['Kinshasa', 'Nord-Kivu'], array_column($context['provinces'], 'name'));
        $this->assertSame([get_string('nocountry', 'local_ecousp')], array_column($context['countries'], 'name'));
        $this->assertStringContainsString('Ituri', $context['idleprovinces']);
        $this->assertCount(3, $context['followup']);
        $html = $output->render_from_template('local_ecousp/dashboard', $context);
        $this->assertStringContainsString('Nord-Kivu', $html);
        $this->assertStringContainsString('ecousp-reason-late', $html);
    }
}
