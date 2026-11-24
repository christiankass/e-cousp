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
 * Tests for the course importer (cli/import_courses.php) and the shipped course contents.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\course_importer
 */
final class course_importer_test extends \advanced_testcase {
    /** @var string Fixture folder. */
    protected string $fixture;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        $this->fixture = __DIR__ . '/fixtures/courses/sample';
    }

    /**
     * Course modules of a course, by idnumber.
     *
     * @param int $courseid
     * @return \cm_info[]
     */
    protected function get_cms(int $courseid): array {
        $cms = [];
        foreach (get_fast_modinfo($courseid)->get_cms() as $cm) {
            $cms[$cm->idnumber] = $cm;
        }
        return $cms;
    }

    public function test_import_builds_the_course(): void {
        global $DB;
        $importer = new course_importer($this->fixture);
        $courseid = $importer->import();
        $course = get_course($courseid);

        $this->assertSame('TEST-IMPORT-1', $course->shortname);
        $this->assertEquals(1, $course->enablecompletion);
        $this->assertEquals(1, $course->visible);

        $cms = $this->get_cms($courseid);
        $this->assertSame(['t-00', 't-01-lecon', 't-01-quiz', 't-02-url'], array_keys($cms));
        $this->assertSame('page', $cms['t-00']->modname);
        $this->assertEquals(COMPLETION_TRACKING_NONE, $cms['t-02-url']->completion);
        $this->assertEquals(1, $cms['t-01-lecon']->completionview);
        $this->assertFalse($DB->record_exists('forum', ['course' => $courseid, 'type' => 'news']));

        // Quiz: two questions, pass mark, completion on passing grade.
        $quiz = $DB->get_record('quiz', ['id' => $cms['t-01-quiz']->instance]);
        $this->assertEquals(2, $DB->count_records('quiz_slots', ['quizid' => $quiz->id]));
        $this->assertEquals(2, (float) $quiz->sumgrades);
        $item = \grade_item::fetch(['itemtype' => 'mod', 'itemmodule' => 'quiz', 'iteminstance' => $quiz->id,
            'courseid' => $courseid]);
        $this->assertEquals(50, (float) $item->gradepass);
        $this->assertEquals(1, $cms['t-01-quiz']->completionpassgrade);

        // Course completion: the two lessons and the quiz, not the link.
        $criteria = $DB->get_fieldset_select('course_completion_criteria', 'moduleinstance',
            'course = ? AND criteriatype = ?', [$courseid, COMPLETION_CRITERIA_TYPE_ACTIVITY]);
        sort($criteria);
        $expected = [$cms['t-00']->id, $cms['t-01-lecon']->id, $cms['t-01-quiz']->id];
        sort($expected);
        $this->assertEquals($expected, $criteria);

        // Catalogue: published, free (self enrolment), duration in minutes.
        $this->assertSame(workflow::STATE_PUBLISHED, review_manager::get_state($courseid));
        $meta = review_manager::get_meta($courseid);
        $this->assertSame('free', $meta->accesstype);
        $this->assertEquals(90, $meta->durationminutes);
        $this->assertTrue($DB->record_exists('enrol', ['courseid' => $courseid, 'enrol' => 'self',
            'status' => ENROL_INSTANCE_ENABLED]));
    }

    public function test_second_import_creates_nothing(): void {
        global $DB;
        $first = (new course_importer($this->fixture))->import();
        $modules = $DB->count_records('course_modules', ['course' => $first]);

        $importer = new course_importer($this->fixture);
        $this->assertSame($first, $importer->import());
        $this->assertSame(['exists, skipped (use --update to refresh it)'], $importer->get_log());
        $this->assertEquals($modules, $DB->count_records('course_modules', ['course' => $first]));
    }

    public function test_update_refreshes_texts_and_keeps_activities(): void {
        global $DB;
        $dir = make_request_directory() . '/sample';
        mkdir($dir);
        foreach (glob($this->fixture . '/*') as $file) {
            copy($file, $dir . '/' . basename($file));
        }
        $courseid = (new course_importer($dir))->import();
        $modules = $DB->count_records('course_modules', ['course' => $courseid]);

        file_put_contents($dir . '/lecon.html', '<p>Texte corrigé.</p>');
        file_put_contents($dir . '/quiz.gift', "::Q1::Trois plus trois ?{=six ~cinq}\n");
        (new course_importer($dir))->import(true);

        $cms = $this->get_cms($courseid);
        $this->assertEquals($modules, $DB->count_records('course_modules', ['course' => $courseid]));
        $this->assertSame('<p>Texte corrigé.</p>', $DB->get_field('page', 'content', ['id' => $cms['t-01-lecon']->instance]));
        $this->assertEquals(1, $DB->count_records('quiz_slots', ['quizid' => $cms['t-01-quiz']->instance]));
    }

    public function test_draft_course_stays_hidden(): void {
        $dir = make_request_directory() . '/draft';
        mkdir($dir);
        foreach (glob($this->fixture . '/*') as $file) {
            copy($file, $dir . '/' . basename($file));
        }
        $data = json_decode(file_get_contents($dir . '/course.json'), true);
        $data['status'] = 'draft';
        file_put_contents($dir . '/course.json', json_encode($data));

        $courseid = (new course_importer($dir))->import();
        $this->assertEquals(0, get_course($courseid)->visible);
        $this->assertSame(workflow::STATE_DRAFT, review_manager::get_state($courseid));
        $this->assertNull(catalogue::get_listed($courseid));
    }

    public function test_failed_quiz_does_not_complete_the_course(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        $courseid = (new course_importer($this->fixture))->import();
        $course = get_course($courseid);
        $user = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $cms = $this->get_cms($courseid);

        $completion = new \completion_info($course);
        foreach (['t-00', 't-01-lecon'] as $idnumber) {
            $completion->set_module_viewed($cms[$idnumber], $user->id);
        }
        $this->assertFalse($completion->is_course_complete($user->id));

        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $attempt = $quizgenerator->create_attempt($cms['t-01-quiz']->instance, $user->id);
        $quizgenerator->submit_responses($attempt->id, [1 => 'trois', 2 => 'False'], false, true);
        $state = $completion->get_data($cms['t-01-quiz'], false, $user->id)->completionstate;
        $this->assertEquals(COMPLETION_COMPLETE_FAIL, $state);
    }

    public function test_invalid_folder_is_rejected(): void {
        $this->expectException(\moodle_exception::class);
        new course_importer(make_request_directory());
    }

    /**
     * Every course shipped in local/ecousp/courses imports without error.
     */
    public function test_shipped_courses_import(): void {
        global $DB;
        $folders = course_importer::find_folders(__DIR__ . '/../courses');
        $this->assertArrayHasKey('COUSP-SGI-101', $folders);
        $this->assertArrayHasKey('COUSP-RSI-101', $folders);
        foreach ($folders as $shortname => $folder) {
            $courseid = (new course_importer($folder))->import();
            $this->assertSame($shortname, get_course($courseid)->shortname);
        }
        $sgi = $DB->get_record('course', ['shortname' => 'COUSP-SGI-101']);
        $this->assertSame(workflow::STATE_PUBLISHED, review_manager::get_state($sgi->id));
        $quizzes = $DB->get_records('quiz', ['course' => $sgi->id]);
        $this->assertCount(6, $quizzes);
        foreach ($quizzes as $quiz) {
            $this->assertGreaterThanOrEqual(5, $DB->count_records('quiz_slots', ['quizid' => $quiz->id]));
        }
    }
}
