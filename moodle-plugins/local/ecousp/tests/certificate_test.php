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

use local_ecousp\output\verify_page;

/**
 * Tests for completion certificates and their verification.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\certificate
 * @covers     \local_ecousp\certificate_pdf
 * @covers     \local_ecousp\observer
 * @covers     \local_ecousp\output\verify_page
 */
final class certificate_test extends \advanced_testcase {
    /**
     * A course with completion, a learner enrolled in it.
     *
     * @param array $userfields
     * @return array [course, user]
     */
    private function course_and_learner(array $userfields = []): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1, 'fullname' => 'Surveillance & riposte']);
        $user = $generator->create_user($userfields + ['firstname' => 'Amani', 'lastname' => 'Kabeya']);
        $generator->enrol_user($user->id, $course->id, 'student');
        return [$course, $user];
    }

    /**
     * Mark a course completed for a user (triggers \core\event\course_completed).
     *
     * @param int $userid
     * @param int $courseid
     * @param int|null $time
     */
    private function complete(int $userid, int $courseid, ?int $time = null): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $completion = new \completion_completion(['userid' => $userid, 'course' => $courseid]);
        $completion->mark_complete($time);
    }

    /**
     * Numbers have the expected shape and typed variants are recognised.
     */
    public function test_codes(): void {
        $this->resetAfterTest();
        $code = certificate::generate_code();
        $this->assertMatchesRegularExpression('/^[2-9A-HJKMNP-Z]{5}-[2-9A-HJKMNP-Z]{5}$/', $code);
        $this->assertSame('7KQ2M-XH4PD', certificate::normalise_code(' 7kq2m xh4pd '));
        $this->assertSame('7KQ2M-XH4PD', certificate::normalise_code('7KQ2MXH4PD'));
        $this->assertSame('', certificate::normalise_code('7KQ2M'));
        $this->assertSame('', certificate::normalise_code(''));
    }

    /**
     * Completing a course issues one certificate and notifies the learner.
     */
    public function test_issued_on_completion(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $user] = $this->course_and_learner();
        $sink = $this->redirectMessages();
        $this->complete($user->id, $course->id, 1760000000);
        // Moodle may also send its own "course completed" notification.
        $messages = array_values(array_filter($sink->get_messages(), fn($m) => $m->component === 'local_ecousp'));
        $sink->close();

        $certs = certificate::for_user($user->id);
        $this->assertCount(1, $certs);
        $cert = reset($certs);
        $this->assertSame('Amani Kabeya', $cert->fullname);
        $this->assertSame('Surveillance & riposte', $cert->coursename);
        $this->assertEquals(1760000000, $cert->timecompleted);
        $this->assertCount(1, $messages);
        $this->assertStringContainsString($cert->code, $messages[0]->fullmessage);

        // Issuing again returns the same certificate.
        $again = certificate::issue($user->id, $course->id);
        $this->assertEquals($cert->id, $again->id);
        $this->assertEquals(1, $DB->count_records(certificate::TABLE));
    }

    /**
     * No certificate without completion; the catch-up issues the missing ones.
     */
    public function test_issue_missing(): void {
        global $DB;
        $this->resetAfterTest();
        [$course, $user] = $this->course_and_learner();
        $this->assertNull(certificate::issue($user->id, $course->id));

        $this->complete($user->id, $course->id);
        $DB->delete_records(certificate::TABLE);
        $this->assertSame(1, certificate::issue_missing(false));
        $this->assertSame(0, certificate::issue_missing(false));
        $this->assertCount(1, certificate::for_user($user->id));
    }

    /**
     * Verification page: valid, revoked, unknown.
     */
    public function test_verify_page(): void {
        global $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$course, $user] = $this->course_and_learner();
        $this->complete($user->id, $course->id);
        $certs = certificate::for_user($user->id);
        $cert = reset($certs);
        $output = $PAGE->get_renderer('core');

        $data = (new verify_page(strtolower($cert->code)))->export_for_template($output);
        $this->assertTrue($data['isvalid']);
        $this->assertSame($cert->code, $data['code']);
        $this->assertSame('Amani Kabeya', $data['facts'][0]['value']);
        $this->assertSame('Surveillance &amp; riposte', $data['facts'][1]['value']);
        foreach ($data['facts'] as $fact) {
            $this->assertArrayHasKey('strong', $fact);
            $this->assertArrayHasKey('url', $fact);
        }

        certificate::revoke($cert->id, 'Erreur');
        $data = (new verify_page($cert->code))->export_for_template($output);
        $this->assertTrue($data['isrevoked']);
        $this->assertFalse($data['isvalid']);
        $this->assertEmpty(certificate::for_user($user->id));

        certificate::restore($cert->id);
        $this->assertSame(certificate::STATUS_VALID, certificate::status(certificate::get_by_code($cert->code)));

        $data = (new verify_page('AAAAA-BBBBB'))->export_for_template($output);
        $this->assertTrue($data['isunknown']);
        $this->assertArrayNotHasKey('facts', $data);

        $data = (new verify_page(''))->export_for_template($output);
        $this->assertFalse($data['searched']);
    }

    /**
     * Only the holder (while valid) and certificate managers may download the PDF.
     */
    public function test_can_download(): void {
        $this->resetAfterTest();
        [$course, $user] = $this->course_and_learner();
        $this->complete($user->id, $course->id);
        $certs = certificate::for_user($user->id);
        $cert = reset($certs);

        $this->setUser($user);
        $this->assertTrue(certificate::can_download($cert));
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(certificate::can_download($cert));
        $this->setAdminUser();
        $this->assertTrue(certificate::can_download($cert));
        certificate::revoke($cert->id, 'Erreur');
        $this->setUser($user);
        $this->assertFalse(certificate::can_download(certificate::get_by_code($cert->code)));
    }

    /**
     * The PDF is produced, also for names outside the Latin subset of Inter.
     */
    public function test_pdf(): void {
        $this->resetAfterTest();
        [$course, $user] = $this->course_and_learner(['firstname' => 'Nguyễn', 'lastname' => 'Thị Ánh']);
        $this->complete($user->id, $course->id);
        $certs = certificate::for_user($user->id);
        $cert = reset($certs);
        $pdf = new certificate_pdf($cert);
        $content = $pdf->content();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertSame('certificat-ecousp-' . $cert->code . '.pdf', $pdf->filename());
    }

    /**
     * Durations printed on the certificate.
     */
    public function test_format_duration(): void {
        $this->assertSame('', certificate::format_duration(0));
        $this->assertSame('45 min', certificate::format_duration(45));
        $this->assertSame('6 h', certificate::format_duration(360));
        $this->assertSame('1 h 30 min', certificate::format_duration(90));
    }
}
