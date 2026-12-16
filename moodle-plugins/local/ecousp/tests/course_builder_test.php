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
 * Tests for the trainer workshop, the learners page and certificates issued by the trainer.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\course_builder
 * @covers     \local_ecousp\learners
 * @covers     \local_ecousp\certificate
 */
final class course_builder_test extends \advanced_testcase {
    /**
     * An accepted trainer, logged in.
     *
     * @return \stdClass
     */
    private function trainer(): \stdClass {
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Grâce', 'lastname' => 'Mbuyi']);
        role_assign(trainer::role_id(), $user->id, \context_system::instance()->id);
        $this->setUser($user);
        return $user;
    }

    /**
     * Course sheet as the form sends it.
     *
     * @param array $fields
     * @return \stdClass
     */
    private function course_data(array $fields = []): \stdClass {
        $category = $this->getDataGenerator()->create_category(['name' => 'Surveillance']);
        return (object) ($fields + [
            'fullname' => 'Investigation des épidémies de choléra',
            'category' => $category->id,
            'summary' => '<p>Résumé</p>',
            'targetaudience' => 'Équipes provinciales',
            'hours' => 3,
            'difficulty' => 'intermediate',
            'languages' => 'fr',
            'certmode' => certificate::MODE_TRAINER,
            'doctype' => certificate::DOCTYPE_DIPLOMA,
        ]);
    }

    /**
     * A trainer creates a hidden draft course and becomes its teacher.
     */
    public function test_create_course(): void {
        $this->resetAfterTest();
        $user = $this->trainer();
        $courseid = course_builder::create_course($this->course_data());
        $course = get_course($courseid);
        $context = \context_course::instance($courseid);

        $this->assertSame('FORM-IEC-' . date('Y') . '-01', $course->shortname);
        $this->assertEquals(0, $course->visible);
        $this->assertEquals(1, $course->enablecompletion);
        $this->assertSame(workflow::STATE_DRAFT, review_manager::get_state($courseid));
        $this->assertTrue(is_enrolled($context, $user->id));
        $this->assertTrue(has_capability('moodle/course:manageactivities', $context));
        $this->assertTrue(has_capability('local/ecousp:issuecertificates', $context));
        $this->assertTrue(course_builder::is_editable($courseid));
        $meta = review_manager::get_meta($courseid);
        $this->assertEquals(180, $meta->durationminutes);
        $this->assertSame('diploma', $meta->doctype);
        $this->assertSame('trainer', $meta->certmode);

        // Same title again: next number.
        $this->assertSame('FORM-IEC-' . date('Y') . '-02', course_builder::generate_shortname($course->fullname));
    }

    /**
     * A learner cannot create a course.
     */
    public function test_create_course_needs_role(): void {
        $this->resetAfterTest();
        $data = $this->course_data();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        course_builder::create_course($data);
    }

    /**
     * Modules and every kind of activity; completion requires the required ones.
     */
    public function test_contents(): void {
        global $DB;
        $this->resetAfterTest();
        $this->trainer();
        $courseid = course_builder::create_course($this->course_data());

        $one = course_builder::add_section($courseid, 'Module 1 : Notions de base');
        $this->assertSame(1, $one);
        $two = course_builder::add_section($courseid, 'Module 2');
        $this->assertSame(2, $two);

        $lesson = course_builder::add_activity($courseid, $one, 'lesson', (object) [
            'name' => 'Leçon 1', 'content' => '<p>Texte</p>', 'required' => 1]);
        $video = course_builder::add_activity($courseid, $one, 'video', (object) [
            'name' => 'Vidéo', 'url' => 'https://www.youtube.com/watch?v=abc', 'content' => '<p>Notes</p>', 'required' => 0]);
        $link = course_builder::add_activity($courseid, $one, 'link', (object) [
            'name' => 'Site OMS', 'url' => 'https://www.who.int', 'required' => 0]);
        $quiz = course_builder::add_activity($courseid, $two, 'quiz', (object) [
            'name' => 'Quiz final', 'passpercent' => 60, 'attempts' => 2, 'timelimit' => 0, 'required' => 1,
            'questions' => [
                ['text' => 'Le choléra est dû à {un} virus ?', 'answers' => ['Oui', 'Non', '', ''], 'correct' => 1,
                    'feedback' => 'C\'est une bactérie : Vibrio cholerae.'],
                ['text' => 'Mode de transmission ?', 'answers' => ['Eau', '', 'Air', ''], 'correct' => 0],
                ['text' => '', 'answers' => ['', '', '', ''], 'correct' => 0],
            ]]);
        $assign = course_builder::add_activity($courseid, $two, 'assign', (object) [
            'name' => 'Rapport', 'intro' => '<p>Rédigez</p>', 'grade' => 20, 'duedate' => 0, 'required' => 1]);

        $modinfo = get_fast_modinfo($courseid);
        $this->assertSame('lesson', course_builder::kind($modinfo->get_cm($lesson)));
        $this->assertSame('video', course_builder::kind($modinfo->get_cm($video)));
        $this->assertSame('link', course_builder::kind($modinfo->get_cm($link)));
        $this->assertSame('assign', course_builder::kind($modinfo->get_cm($assign)));
        $page = $DB->get_record('page', ['id' => $modinfo->get_cm($video)->instance]);
        $this->assertSame('https://www.youtube.com/watch?v=abc', course_builder::video_url($page->content));
        $this->assertSame('<p>Notes</p>', course_builder::video_notes($page->content));

        $quizrecord = $DB->get_record('quiz', ['id' => $modinfo->get_cm($quiz)->instance]);
        $this->assertEquals(2, $quizrecord->attempts);
        $this->assertEquals(2, \mod_quiz\quiz_settings::create($quizrecord->id)->get_structure()->get_question_count());
        $gradeitem = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quizrecord->id,
            'courseid' => $courseid]);
        $this->assertEquals(60, $gradeitem->gradepass);

        $criteria = $DB->get_fieldset_select('course_completion_criteria', 'moduleinstance', 'course = ?', [$courseid]);
        sort($criteria);
        $expected = [$lesson, $quiz, $assign];
        sort($expected);
        $this->assertEquals($expected, array_map('intval', $criteria));

        // Edit a lesson, delete the video, delete a module.
        course_builder::update_activity($lesson, (object) ['name' => 'Leçon 1 révisée', 'content' => '<p>Nouveau</p>',
            'required' => 0]);
        $this->assertSame('Leçon 1 révisée', $DB->get_field('page', 'name', ['id' => $modinfo->get_cm($lesson)->instance]));
        course_builder::delete_activity($video);
        $this->assertSame(4, course_builder::count_activities($courseid));
        $criteria = $DB->get_fieldset_select('course_completion_criteria', 'moduleinstance', 'course = ?', [$courseid]);
        $this->assertCount(2, $criteria);
        course_builder::delete_section($courseid, $two);
        $this->assertSame(2, course_builder::count_activities($courseid));

        // Submitted: locked.
        review_manager::apply($courseid, 'submit');
        $this->assertFalse(course_builder::is_editable($courseid));
        $this->expectException(\moodle_exception::class);
        course_builder::add_section($courseid, 'Trop tard');
    }

    /**
     * GIFT text: special characters escaped, the correct answer kept by its position.
     */
    public function test_to_gift(): void {
        $gift = course_builder::to_gift([
            ['text' => 'Combien = 2 + 2 ?', 'answers' => ['3', '', '4', '5'], 'correct' => 2, 'feedback' => 'Facile #1'],
            ['text' => 'Sans bonne réponse', 'answers' => ['A', 'B'], 'correct' => 3],
        ]);
        $this->assertSame("::Q1::Combien \\= 2 + 2 ?" . " {\n~3\n=4\n~5\n####Facile \\#1\n}", $gift);
    }

    /**
     * Trainer mode: no certificate at completion; the trainer grades and issues a diploma with the grade.
     */
    public function test_grading_and_award(): void {
        global $DB;
        $this->resetAfterTest();
        $trainer = $this->trainer();
        $courseid = course_builder::create_course($this->course_data(['fullname' => 'Gestion des données']));
        $learner = $this->getDataGenerator()->create_user(['firstname' => 'Amani', 'lastname' => 'Kabeya']);
        $other = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($learner->id, $courseid, 'student');

        // Completion does not issue anything in trainer mode.
        $completion = new \completion_completion(['userid' => $learner->id, 'course' => $courseid]);
        $completion->mark_complete();
        $this->assertFalse($DB->record_exists(certificate::TABLE, ['courseid' => $courseid]));
        $this->assertSame(0, certificate::issue_missing(false));

        $learners = new learners($courseid);
        $learners->set_grade($learner->id, 16.5);
        $rows = $learners->rows();
        $this->assertCount(1, $rows);
        $this->assertSame('Amani Kabeya', $rows[0]['fullname']);
        $this->assertTrue($rows[0]['complete']);
        $this->assertSame('16.5/20', str_replace(',', '.', learners::printed_grade($rows[0])));

        $sink = $this->redirectMessages();
        $cert = certificate::award($learner->id, $courseid, learners::printed_grade($rows[0]));
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
        $this->assertSame(certificate::DOCTYPE_DIPLOMA, $cert->doctype);
        $this->assertSame('Grâce Mbuyi', $cert->issuername);
        $this->assertEquals($trainer->id, $cert->issuedby);
        $this->assertSame('Diploma', certificate::title($cert, 'en'));
        $this->assertStringStartsWith('%PDF', (new certificate_pdf($cert))->content());

        // Issuing twice keeps the same document; after revocation a new number is issued.
        $this->assertSame($cert->code, certificate::award($learner->id, $courseid)->code);
        $learners->revoke((int) $cert->id, 'Erreur de note');
        $new = certificate::award($learner->id, $courseid, '17/20', false);
        $this->assertNotSame($cert->code, $new->code);
        $this->assertSame('17/20', $new->grade);
        $this->assertSame(certificate::STATUS_UNKNOWN, certificate::status(certificate::get_by_code($cert->code)));

        // Not enrolled: refused.
        $this->expectException(\moodle_exception::class);
        certificate::award($other->id, $courseid);
    }

    /**
     * The trainer grades only the learners of their course.
     */
    public function test_grade_only_enrolled_learners(): void {
        $this->resetAfterTest();
        $this->trainer();
        $courseid = course_builder::create_course($this->course_data());
        $outsider = $this->getDataGenerator()->create_user();
        $this->expectException(\moodle_exception::class);
        (new learners($courseid))->set_grade($outsider->id, 20);
    }

    /**
     * A learner of the course cannot issue documents nor grade.
     */
    public function test_learner_cannot_award(): void {
        $this->resetAfterTest();
        $this->trainer();
        $courseid = course_builder::create_course($this->course_data());
        $learner = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($learner->id, $courseid, 'student');
        $this->setUser($learner);
        $this->expectException(\required_capability_exception::class);
        certificate::award($learner->id, $courseid);
    }
}
