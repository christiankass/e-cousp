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
 * Tests for the "Become a trainer" requests and the trainer role.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\trainer
 */
final class trainer_test extends \advanced_testcase {
    /**
     * Fields of a request.
     *
     * @return array
     */
    private function request_data(): array {
        return [
            'organisation' => 'DPS Nord-Kivu',
            'position' => 'Épidémiologiste',
            'expertise' => 'Surveillance, 10 ans',
            'courseidea' => 'Investigation des épidémies',
            'motivation' => 'Former les équipes provinciales',
        ];
    }

    /**
     * A manager who decides on requests.
     *
     * @return \stdClass
     */
    private function manager(): \stdClass {
        $manager = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability(trainer::CAPABILITY, CAP_ALLOW, $roleid, \context_system::instance()->id);
        role_assign($roleid, $manager->id, \context_system::instance()->id);
        return $manager;
    }

    /**
     * The upgrade creates the trainer role with the right to create courses, never admin rights.
     */
    public function test_role(): void {
        $this->resetAfterTest();
        $roleid = trainer::role_id();
        $this->assertNotNull($roleid);
        $caps = get_capabilities_from_role_on_context(
            (object) ['id' => $roleid],
            \context_system::instance()
        );
        $names = array_map(fn($c) => $c->capability, $caps);
        $this->assertContains('moodle/course:create', $names);
        $this->assertNotContains('moodle/site:config', $names);
    }

    /**
     * Request, notification of managers, acceptance: the person can create courses.
     */
    public function test_request_and_approve(): void {
        global $DB;
        $this->resetAfterTest();
        $manager = $this->manager();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Amani']);

        $this->setUser($user);
        $this->assertTrue(trainer::can_request($user->id));
        $this->assertFalse(trainer::can_create($user->id));
        $sink = $this->redirectMessages();
        $id = trainer::submit($this->request_data());
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($manager->id, $messages[0]->useridto);
        $this->assertFalse(trainer::can_request($user->id));
        $this->assertSame(1, trainer::count_pending());

        // Somebody without the capability cannot decide.
        try {
            trainer::approve($id);
            $this->fail('A learner approved a request');
        } catch (\required_capability_exception $e) {
            $this->assertSame('nopermissions', $e->errorcode);
        }

        $this->setUser($manager);
        $rows = trainer::list_requests(trainer::STATUS_PENDING);
        $this->assertCount(1, $rows);
        $this->assertSame('Amani', trainer::applicant($rows[0])->firstname);
        trainer::approve($id, 'Bienvenue');
        $messages = $sink->get_messages();
        $this->assertCount(2, $messages);
        $this->assertEquals($user->id, $messages[1]->useridto);
        $sink->close();

        $this->assertTrue(trainer::has_role($user->id));
        $this->setUser($user);
        $this->assertTrue(trainer::can_create($user->id));
        $this->assertFalse(trainer::can_request($user->id));
        $this->assertFalse(has_capability('moodle/site:config', \context_system::instance()));
        $this->assertSame(trainer::STATUS_APPROVED, $DB->get_field('local_ecousp_trainer_req', 'status', ['id' => $id]));

        $this->setUser($manager);
        $this->expectException(\moodle_exception::class);
        trainer::approve($id);
    }

    /**
     * A refusal needs a reason; the person may ask again. A withdrawal removes the role.
     */
    public function test_reject_and_revoke(): void {
        $this->resetAfterTest();
        $manager = $this->manager();
        $user = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $id = trainer::submit($this->request_data());

        $this->setUser($manager);
        try {
            trainer::reject($id, ' ');
            $this->fail('Refused without a reason');
        } catch (\moodle_exception $e) {
            $this->assertSame('commentrequired', $e->errorcode);
        }
        trainer::reject($id, 'Précisez votre expérience');
        $this->assertTrue(trainer::can_request($user->id));

        $this->setUser($user);
        $second = trainer::submit($this->request_data());
        $this->setUser($manager);
        trainer::approve($second);
        $this->assertTrue(trainer::has_role($user->id));

        trainer::revoke($user->id, 'Fin de mission');
        $this->assertFalse(trainer::has_role($user->id));
        $this->assertSame(trainer::STATUS_REVOKED, trainer::get_request($user->id)->status);
        $this->assertTrue(trainer::can_request($user->id));
    }

    /**
     * The administrator makes someone a trainer without any request.
     */
    public function test_grant(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();
        $sink = $this->redirectMessages();
        trainer::grant($user->id, 'Bienvenue');
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
        $this->assertTrue(trainer::has_role($user->id));
        $this->assertSame(trainer::STATUS_APPROVED, trainer::get_request($user->id)->status);
        $this->assertFalse(trainer::can_request($user->id));
    }
}
