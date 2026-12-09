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

use context_course;
use context_module;

/**
 * Builds a Moodle course from a content folder of local/ecousp/courses.
 *
 * A folder holds course.json (catalogue data, sections, activities), the lessons as
 * HTML files and the quizzes in GIFT format. Pedagogical teams edit those files; this
 * class turns them into a course with completion tracking, so that passing every quiz
 * and reading every lesson completes the course and issues the QR certificate.
 *
 * Every activity has an idnumber: a second import finds it again and, with $update,
 * refreshes its text. Quiz questions are only replaced while nobody has attempted the
 * quiz, so results already recorded are never touched.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_importer {
    /** @var string Folder of the course contents. */
    protected string $dir;

    /** @var array Decoded course.json. */
    protected array $data;

    /** @var string[] Messages for the command line. */
    protected array $log = [];

    /**
     * Load a content folder.
     *
     * @param string $dir Folder holding course.json.
     * @throws \moodle_exception When course.json is missing or invalid.
     */
    public function __construct(string $dir) {
        $this->dir = rtrim($dir, '/');
        $json = @file_get_contents($this->dir . '/course.json');
        $data = $json === false ? null : json_decode($json, true);
        if (!is_array($data) || empty($data['shortname']) || empty($data['fullname']) || empty($data['sections'])) {
            throw new \moodle_exception('error', 'error', '', null, 'Invalid or missing course.json in ' . $this->dir);
        }
        $this->data = $data;
    }

    /**
     * Content folders found in a directory, in name order.
     *
     * @param string $root
     * @return string[] Shortname => folder.
     */
    public static function find_folders(string $root): array {
        $folders = [];
        foreach (glob(rtrim($root, '/') . '/*/course.json') ?: [] as $file) {
            $data = json_decode(file_get_contents($file), true);
            if (!empty($data['shortname'])) {
                $folders[$data['shortname']] = dirname($file);
            }
        }
        ksort($folders);
        return $folders;
    }

    /**
     * Short name of the course described by the folder.
     *
     * @return string
     */
    public function get_shortname(): string {
        return $this->data['shortname'];
    }

    /**
     * Messages written by the last import.
     *
     * @return string[]
     */
    public function get_log(): array {
        return $this->log;
    }

    /**
     * Create the course, or refresh it when it exists and $update is true.
     *
     * @param bool $update Refresh texts and quizzes of an existing course.
     * @return int Course id.
     */
    public function import(bool $update = false): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/resourcelib.php');

        $this->log = [];
        $data = $this->data;
        $course = $DB->get_record('course', ['shortname' => $data['shortname']]);
        if ($course && !$update) {
            $this->log[] = 'exists, skipped (use --update to refresh it)';
            return (int) $course->id;
        }

        $category = $this->get_category($data['category'] ?? 'Formations COUSP');
        $published = ($data['status'] ?? 'published') === 'published';
        $fields = [
            'fullname' => $data['fullname'],
            'shortname' => $data['shortname'],
            'idnumber' => $data['idnumber'] ?? '',
            'category' => $category,
            'summary' => $data['summary'] ?? '',
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => count($data['sections']) - 1,
            'enablecompletion' => 1,
            'showcompletionconditions' => 1,
            'lang' => $data['lang'] ?? '',
            'newsitems' => 0,
            'visible' => $published ? 1 : 0,
        ];
        if ($course) {
            update_course((object) (['id' => $course->id] + $fields));
            $this->log[] = 'course updated';
        } else {
            $course = create_course((object) $fields);
            $this->log[] = 'course created';
        }
        $created = end($this->log) === 'course created';
        $this->remove_empty_news_forum((int) $course->id);
        $course = get_course($course->id);

        try {
            $cmids = [];
            foreach (array_values($data['sections']) as $number => $section) {
                $this->import_section($course, $number, $section, $update, $cmids);
            }
            rebuild_course_cache($course->id, true);

            $this->set_completion_criteria($course, $cmids);
            $this->set_image($course);
            $this->set_catalogue($course, $published);
        } catch (\Throwable $e) {
            // A half-built new course would be skipped by the next run: remove it.
            if ($created) {
                delete_course($course->id, false);
            }
            throw $e;
        }
        return (int) $course->id;
    }

    /**
     * Id of the course category, created when missing.
     *
     * @param string $name
     * @return int
     */
    protected function get_category(string $name): int {
        global $DB;
        $id = $DB->get_field('course_categories', 'id', ['name' => $name], IGNORE_MULTIPLE);
        return $id ? (int) $id : (int) \core_course_category::create(['name' => $name])->id;
    }

    /**
     * Remove the "Announcements" forum Moodle may add, as long as nothing was posted in it.
     *
     * The courses have no announcements: an empty forum would only clutter the first section.
     *
     * @param int $courseid
     */
    protected function remove_empty_news_forum(int $courseid): void {
        global $DB;
        $forum = $DB->get_record('forum', ['course' => $courseid, 'type' => 'news']);
        if (!$forum || $DB->record_exists('forum_discussions', ['forum' => $forum->id])) {
            return;
        }
        $cm = get_coursemodule_from_instance('forum', $forum->id, $courseid);
        if ($cm) {
            // The recycle bin backs the forum up and prints its progress: keep the CLI output readable.
            ob_start();
            course_delete_module($cm->id);
            ob_end_clean();
        }
    }

    /**
     * Name and summary of a section, then its activities.
     *
     * @param \stdClass $course
     * @param int $number Section number (0 = general section).
     * @param array $section
     * @param bool $update
     * @param array $cmids Collects the course module ids that count for completion.
     */
    protected function import_section(\stdClass $course, int $number, array $section, bool $update, array &$cmids): void {
        global $DB;
        $record = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $number]);
        if (!$record) {
            course_create_sections_if_missing($course, $number);
            $record = $DB->get_record('course_sections', ['course' => $course->id, 'section' => $number], '*', MUST_EXIST);
        }
        course_update_section($course, $record, [
            'name' => $section['name'] ?? null,
            'summary' => $section['summary'] ?? '',
            'summaryformat' => FORMAT_HTML,
        ]);
        foreach ($section['activities'] ?? [] as $activity) {
            $cmid = $this->import_activity($course, $number, $activity, $update);
            if ($cmid && ($activity['required'] ?? true)) {
                $cmids[] = $cmid;
            }
        }
    }

    /**
     * Create or refresh one activity.
     *
     * @param \stdClass $course
     * @param int $section
     * @param array $activity
     * @param bool $update
     * @return int|null Course module id.
     */
    protected function import_activity(\stdClass $course, int $section, array $activity, bool $update): ?int {
        global $DB;
        $type = $activity['type'];
        if (!in_array($type, ['page', 'url', 'quiz'], true)) {
            $this->log[] = "unknown activity type $type, skipped";
            return null;
        }
        $idnumber = $activity['idnumber'];
        $cm = $DB->get_record_sql(
            "SELECT cm.*
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module
              WHERE cm.course = :course AND cm.idnumber = :idnumber AND m.name = :type AND cm.deletioninprogress = 0",
            ['course' => $course->id, 'idnumber' => $idnumber, 'type' => $type]
        );
        if ($cm && !$update) {
            return (int) $cm->id;
        }

        $info = [
            'modulename' => $type,
            'course' => $course->id,
            'section' => $section,
            'name' => $activity['name'],
            'cmidnumber' => $idnumber,
            'visible' => 1,
            'introeditor' => ['text' => $activity['intro'] ?? '', 'format' => FORMAT_HTML, 'itemid' => 0],
            'showdescription' => empty($activity['intro']) ? 0 : 1,
        ];
        $required = $activity['required'] ?? true;
        if ($type === 'page') {
            $info += [
                'content' => $this->read_file($activity['file']),
                'contentformat' => FORMAT_HTML,
                'display' => RESOURCELIB_DISPLAY_OPEN,
                'printintro' => 0,
                'printlastmodified' => 0,
                'completion' => $required ? COMPLETION_TRACKING_AUTOMATIC : COMPLETION_TRACKING_NONE,
                'completionview' => $required ? 1 : 0,
            ];
        } else if ($type === 'url') {
            $info += [
                'externalurl' => $activity['url'],
                'display' => RESOURCELIB_DISPLAY_POPUP,
                'popupwidth' => 1024,
                'popupheight' => 768,
                'completion' => COMPLETION_TRACKING_NONE,
            ];
        } else {
            $info += self::quiz_settings($activity);
        }

        if ($cm) {
            $cm = get_coursemodule_from_id($type, $cm->id, $course->id, false, MUST_EXIST);
            $info['instance'] = $cm->instance;
            $info['completionunlocked'] = 1;
            if ($type === 'page') {
                // The page module reads its text from the editor field when updating.
                $info['page'] = ['text' => $info['content'], 'format' => FORMAT_HTML, 'itemid' => 0];
                $info['revision'] = (int) $DB->get_field('page', 'revision', ['id' => $cm->instance]);
            }
            update_moduleinfo($cm, (object) $info, $course);
            $cmid = (int) $cm->id;
        } else {
            $info['add'] = $type;
            $cmid = (int) create_module((object) $info)->coursemodule;
            $this->log[] = "+ $type $idnumber";
        }
        if ($type === 'quiz') {
            $this->import_questions($cmid, $activity);
        }
        return $cmid;
    }

    /**
     * Settings of a quiz: one question per page, feedback after submission, pass mark.
     *
     * Also used by the trainer forms ({@see course_builder}).
     *
     * @param array $activity Optional keys: timelimitminutes, attempts, questionsperpage, passpercent.
     * @return array
     */
    public static function quiz_settings(array $activity): array {
        global $CFG;
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
        $settings = [
            'timeopen' => 0,
            'timeclose' => 0,
            'timelimit' => ($activity['timelimitminutes'] ?? 0) * 60,
            'overduehandling' => 'autosubmit',
            'graceperiod' => 0,
            'preferredbehaviour' => 'deferredfeedback',
            'canredoquestions' => 0,
            'attempts' => $activity['attempts'] ?? 0,
            'attemptonlast' => 0,
            'grademethod' => QUIZ_GRADEHIGHEST,
            'decimalpoints' => 0,
            'questiondecimalpoints' => -1,
            'questionsperpage' => $activity['questionsperpage'] ?? 1,
            'navmethod' => 'free',
            'shuffleanswers' => 1,
            'sumgrades' => 0,
            'grade' => 100,
            'gradepass' => $activity['passpercent'] ?? 70,
            'quizpassword' => '',
            'subnet' => '',
            'browsersecurity' => '-',
            'delay1' => 0,
            'delay2' => 0,
            'showuserpicture' => 0,
            'showblocks' => 0,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionusegrade' => 1,
            'completionpassgrade' => 1,
            'completionattemptsexhausted' => 0,
            'completionminattempts' => 0,
        ];
        // Review options: answers and explanations are shown once the attempt is submitted.
        $options = ['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
            'rightanswer', 'overallfeedback'];
        foreach ($options as $option) {
            $settings[$option . 'during'] = in_array($option, ['attempt', 'maxmarks']) ? 1 : 0;
            foreach (['immediately', 'open', 'closed'] as $when) {
                $settings[$option . $when] = 1;
            }
        }
        return $settings;
    }

    /**
     * Load the GIFT questions of a quiz, unless it has attempts.
     *
     * @param int $cmid
     * @param array $activity
     */
    protected function import_questions(int $cmid, array $activity): void {
        $count = self::import_gift($cmid, $activity['name'], $this->dir . '/' . $activity['gift'], $activity['gift']);
        if ($count === null) {
            $this->log[] = "quiz {$activity['idnumber']} has attempts, questions kept";
        } else {
            $this->log[] = "quiz {$activity['idnumber']}: $count question(s)";
        }
    }

    /**
     * Replace the questions of a quiz by those of a GIFT file, unless the quiz has attempts.
     *
     * Also used by the trainer forms ({@see course_builder}).
     *
     * @param int $cmid Quiz course module.
     * @param string $name Name of the question category of the quiz.
     * @param string $path GIFT file.
     * @param string $filename File name shown in error messages.
     * @return int|null Number of questions, null when the quiz has attempts and was left alone.
     * @throws \moodle_exception When the GIFT text is invalid.
     */
    public static function import_gift(int $cmid, string $name, string $path, string $filename): ?int {
        global $CFG, $DB;
        require_once($CFG->libdir . '/questionlib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        require_once($CFG->dirroot . '/question/format.php');
        require_once($CFG->dirroot . '/question/format/gift/format.php');

        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $quiz = $DB->get_record('quiz', ['id' => $cm->instance], '*', MUST_EXIST);
        $quiz->cmid = $cm->id;
        if ($DB->record_exists('quiz_attempts', ['quiz' => $quiz->id, 'preview' => 0])) {
            return null;
        }
        // Empty the quiz, last slot first, with a fresh structure each time.
        while ($count = \mod_quiz\quiz_settings::create($quiz->id)->get_structure()->get_question_count()) {
            \mod_quiz\quiz_settings::create($quiz->id)->get_structure()->remove_slot($count);
        }

        $context = context_module::instance($cm->id);
        $top = question_get_top_category($context->id, true);
        $category = $DB->get_record('question_categories', ['contextid' => $context->id, 'parent' => $top->id,
            'name' => $name]);
        if ($category) {
            // Questions of the previous import, no longer used by the quiz.
            $questionids = $DB->get_fieldset_sql(
                "SELECT qv.questionid
                   FROM {question_versions} qv
                   JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
                  WHERE qbe.questioncategoryid = ?",
                [$category->id]
            );
            foreach ($questionids as $questionid) {
                question_delete_question($questionid);
            }
        } else {
            $category = (object) [
                'name' => $name,
                'contextid' => $context->id,
                'info' => '',
                'infoformat' => FORMAT_HTML,
                'stamp' => make_unique_id_code(),
                'parent' => $top->id,
                'sortorder' => 999,
                'idnumber' => null,
            ];
            $category->id = $DB->insert_record('question_categories', $category);
        }

        $format = new \qformat_gift();
        $format->setCategory($category);
        $format->setContexts([$context]);
        $format->setCourse(get_course($cm->course));
        $format->setFilename($path);
        $format->setRealfilename($filename);
        $format->setMatchgrades('error');
        $format->setCatfromfile(false);
        $format->setContextfromfile(false);
        $format->setStoponerror(true);
        $format->set_display_progress(false);
        ob_start();
        $ok = $format->importpreprocess() && $format->importprocess() && $format->importpostprocess();
        $output = ob_get_clean();
        if (!$ok) {
            $message = 'GIFT import failed for ' . $filename . ': ' . trim(strip_tags($output));
            throw new \moodle_exception('error', 'error', '', null, $message);
        }
        foreach ($format->questionids as $questionid) {
            quiz_add_quiz_question($questionid, $quiz, 0);
        }
        $calculator = \mod_quiz\quiz_settings::create($quiz->id)->get_grade_calculator();
        $calculator->recompute_quiz_sumgrades();
        $calculator->recompute_all_final_grades();
        return count($format->questionids);
    }

    /**
     * Course completion: every required activity complete (lessons read, quizzes passed).
     *
     * @param \stdClass $course
     * @param int[] $cmids
     */
    protected function set_completion_criteria(\stdClass $course, array $cmids): void {
        if (!$cmids) {
            return;
        }
        if (self::require_activities($course, $cmids)) {
            $this->log[] = count($cmids) . ' activity(ies) required for completion';
        } else {
            $this->log[] = 'learners already completed the course, completion criteria kept';
        }
    }

    /**
     * Make the course complete when every listed activity is complete.
     *
     * Criteria are not changed once a learner has completed the course, so that the
     * completions (and certificates) already recorded stay consistent. Also used by
     * the trainer forms ({@see course_builder}).
     *
     * @param \stdClass $course
     * @param int[] $cmids
     * @return bool False when the criteria were kept because learners completed the course.
     */
    public static function require_activities(\stdClass $course, array $cmids): bool {
        global $CFG, $DB;
        require_once($CFG->libdir . '/completionlib.php');
        require_once($CFG->dirroot . '/completion/criteria/completion_criteria_activity.php');
        if ($DB->record_exists_select('course_completions', 'course = ? AND timecompleted > 0', [$course->id])) {
            return false;
        }
        $DB->delete_records('course_completion_criteria', ['course' => $course->id,
            'criteriatype' => COMPLETION_CRITERIA_TYPE_ACTIVITY]);
        if ($cmids) {
            $criterion = new \completion_criteria_activity();
            $config = (object) ['id' => $course->id, 'criteria_activity' => array_fill_keys($cmids, 1)];
            $criterion->update_config($config);
            foreach ([null, COMPLETION_CRITERIA_TYPE_ACTIVITY] as $type) {
                $aggregation = new \completion_aggregation(['course' => $course->id, 'criteriatype' => $type]);
                $aggregation->setMethod(COMPLETION_AGGREGATION_ALL);
                $aggregation->save();
            }
        }
        \cache::make('core', 'coursecompletion')->purge();
        return true;
    }

    /**
     * Course photo, when the folder has one and the course has none.
     *
     * @param \stdClass $course
     */
    protected function set_image(\stdClass $course): void {
        if (empty($this->data['image']) || !is_readable($this->dir . '/' . $this->data['image'])) {
            return;
        }
        $context = context_course::instance($course->id);
        $fs = get_file_storage();
        if (!$fs->is_area_empty($context->id, 'course', 'overviewfiles', 0)) {
            return;
        }
        $fs->create_file_from_pathname([
            'contextid' => $context->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => basename($this->data['image']),
        ], $this->dir . '/' . $this->data['image']);
        \cache::make('core', 'course_image')->delete($course->id);
    }

    /**
     * Catalogue sheet, enrolment methods, price and publication.
     *
     * @param \stdClass $course
     * @param bool $published Publish in the catalogue (otherwise the course stays a draft).
     */
    protected function set_catalogue(\stdClass $course, bool $published): void {
        $catalogue = $this->data['catalogue'] ?? [];
        $access = $catalogue['access'] ?? 'free';
        review_manager::update_meta($course->id, [
            'accesstype' => $access,
            'languages' => $catalogue['languages'] ?? 'fr',
            'modality' => $catalogue['modality'] ?? 'online',
            'difficulty' => $catalogue['difficulty'] ?? 'beginner',
            'durationminutes' => (int) round(($catalogue['hours'] ?? 0) * 60),
            'targetaudience' => $catalogue['audience'] ?? '',
        ]);

        // Free and mixed courses: learners enrol themselves.
        $self = enrol_get_plugin('self');
        $instances = enrol_get_instances($course->id, false);
        $selfinstances = array_filter($instances, fn($instance) => $instance->enrol === 'self');
        $selfwanted = in_array($access, ['free', 'mixed'], true);
        foreach ($selfinstances as $instance) {
            $status = $selfwanted ? ENROL_INSTANCE_ENABLED : ENROL_INSTANCE_DISABLED;
            if ($instance->status != $status) {
                $self->update_status($instance, $status);
            }
        }
        if ($selfwanted && !$selfinstances) {
            $self->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        }

        $price = $this->data['price'] ?? null;
        if (!pricing::apply($course->id, $access, (float) ($price['amount'] ?? 0), $price['currency'] ?? 'USD')) {
            $this->log[] = 'no payment account: price not applied (install paygw_ecousp, then import again with --update)';
        } else if ($price && in_array($access, pricing::PAID_ACCESS, true)) {
            $this->log[] = 'price: ' . pricing::get_price_label($course->id);
        }

        if ($published && review_manager::get_state($course->id) !== workflow::STATE_PUBLISHED) {
            $comment = 'Import du contenu pédagogique (local/ecousp/courses)';
            foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
                if (in_array($action, review_manager::get_available_actions($course->id), true)) {
                    review_manager::apply($course->id, $action, $comment);
                }
            }
            $this->log[] = 'state: ' . review_manager::get_state($course->id);
        }
    }

    /**
     * Text of a content file of the folder.
     *
     * @param string $name
     * @return string
     */
    protected function read_file(string $name): string {
        $text = @file_get_contents($this->dir . '/' . $name);
        if ($text === false) {
            throw new \moodle_exception('error', 'error', '', null, "Missing file $name in {$this->dir}");
        }
        return $text;
    }
}
