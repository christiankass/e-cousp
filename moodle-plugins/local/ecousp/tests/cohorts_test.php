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
 * Tests for the COUSP profile fields and the provincial cohorts.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\profile
 * @covers     \local_ecousp\cohorts
 * @covers     \local_ecousp\observer
 */
final class cohorts_test extends \advanced_testcase {
    /**
     * Install creates the three profile fields and one cohort per province, once.
     */
    public function test_install_data(): void {
        global $DB;
        $this->resetAfterTest();
        foreach ([profile::FIELD_PROVINCE, profile::FIELD_ORGANISATION, profile::FIELD_SERVICE] as $shortname) {
            $this->assertTrue($DB->record_exists('user_info_field', ['shortname' => $shortname]), $shortname);
        }
        $province = $DB->get_record('user_info_field', ['shortname' => profile::FIELD_PROVINCE]);
        $this->assertSame('menu', $province->datatype);
        // A "none" choice first, so that the menu does not put everyone in Kinshasa by default.
        $options = explode("\n", $province->param1);
        $this->assertCount(27, $options);
        $this->assertSame(profile::PROVINCE_NONE, $options[0]);

        $cohortids = cohorts::get_cohortids();
        $this->assertCount(26, $cohortids);
        $this->assertSame(array_keys(setup::PROVINCES), array_keys(array_intersect_key(setup::PROVINCES, $cohortids)));

        profile::create_fields();
        cohorts::create_cohorts();
        $this->assertSame(1, $DB->count_records('user_info_field', ['shortname' => profile::FIELD_PROVINCE]));
        $this->assertCount(26, cohorts::get_cohortids());
    }

    /**
     * Province names and codes are recognised whatever the case and accents.
     */
    public function test_province_code(): void {
        $this->assertSame('EQU', profile::province_code('Équateur'));
        $this->assertSame('EQU', profile::province_code(' equateur '));
        $this->assertSame('KIN', profile::province_code('kin'));
        $this->assertSame('KCE', profile::province_code('KASAI-CENTRAL'));
        $this->assertNull(profile::province_code(''));
        $this->assertNull(profile::province_code('Katanga'));
        $this->assertNull(profile::province_code(profile::PROVINCE_NONE));
    }

    /**
     * A new user joins the cohort of their province, and moves with their profile.
     */
    public function test_user_follows_profile(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/lib.php');
        $this->resetAfterTest();
        $cohortids = cohorts::get_cohortids();

        $user = $this->getDataGenerator()->create_user(['profile_field_ecouspprovince' => 'Nord-Kivu']);
        $this->assertSame([$cohortids['NKV']], $this->memberships($user->id));

        // Profile edit: the form saves the profile then triggers user_updated.
        profile_save_data((object) ['id' => $user->id, 'profile_field_ecouspprovince' => 'Ituri']);
        \core\event\user_updated::create_from_userid($user->id)->trigger();
        $this->assertSame([$cohortids['ITU']], $this->memberships($user->id));

        // No province any more: out of every provincial cohort.
        $DB->delete_records('user_info_data', ['userid' => $user->id]);
        \core\event\user_updated::create_from_userid($user->id)->trigger();
        $this->assertSame([], $this->memberships($user->id));

        $nobody = $this->getDataGenerator()->create_user();
        $this->assertSame([], $this->memberships($nobody->id));
    }

    /**
     * Learners outside the DRC join no provincial cohort, even with a province.
     */
    public function test_international_user(): void {
        global $DB;
        $this->resetAfterTest();
        $cohortids = cohorts::get_cohortids();
        $field = $DB->get_record('user_info_field', ['shortname' => profile::FIELD_PROVINCE]);
        $this->assertSame('0', (string) $field->required);

        $user = $this->getDataGenerator()->create_user(['country' => 'FR', 'profile_field_ecouspprovince' => 'Ituri']);
        $this->assertSame([], $this->memberships($user->id));

        // Back in the DRC: the province applies again.
        $DB->set_field('user', 'country', 'CD', ['id' => $user->id]);
        \core\event\user_updated::create_from_userid($user->id)->trigger();
        $this->assertSame([$cohortids['ITU']], $this->memberships($user->id));

        $DB->set_field('user', 'country', 'BE', ['id' => $user->id]);
        $this->assertSame(1, cohorts::sync_all());
        $this->assertSame([], $this->memberships($user->id));
    }

    /**
     * The nightly sync repairs changes made behind Moodle's back.
     */
    public function test_sync_all(): void {
        global $DB;
        $this->resetAfterTest();
        $cohortids = cohorts::get_cohortids();
        $fieldid = profile::province_fieldid();

        $kin = $this->getDataGenerator()->create_user(['profile_field_ecouspprovince' => 'Kinshasa']);
        $moved = $this->getDataGenerator()->create_user(['profile_field_ecouspprovince' => 'Kinshasa']);
        $imported = $this->getDataGenerator()->create_user();

        // Direct database changes, no event.
        $DB->set_field('user_info_data', 'data', 'Sud-Kivu', ['userid' => $moved->id, 'fieldid' => $fieldid]);
        $DB->insert_record('user_info_data', (object) ['userid' => $imported->id, 'fieldid' => $fieldid, 'data' => 'TAN']);

        $this->assertSame(2, cohorts::sync_all());
        $this->assertSame([$cohortids['KIN']], $this->memberships($kin->id));
        $this->assertSame([$cohortids['SKV']], $this->memberships($moved->id));
        $this->assertSame([$cohortids['TAN']], $this->memberships($imported->id));
        $this->assertSame(0, cohorts::sync_all());

        // The scheduled task runs the same synchronisation.
        $DB->delete_records('cohort_members', ['userid' => $kin->id]);
        $this->expectOutputRegex('/1 user\(s\) updated/');
        (new task\sync_province_cohorts())->execute();
        $this->assertSame([$cohortids['KIN']], $this->memberships($kin->id));
    }

    /**
     * Provincial cohorts of a user.
     *
     * @param int $userid
     * @return int[]
     */
    private function memberships(int $userid): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(array_values(cohorts::get_cohortids()));
        $params[] = $userid;
        $ids = $DB->get_fieldset_select('cohort_members', 'cohortid', "cohortid $insql AND userid = ?", $params);
        return array_map('intval', $ids);
    }
}
