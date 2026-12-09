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
use moodle_url;

/**
 * Course building for trainers, without the Moodle course editor nor the site administration.
 *
 * The forms of the trainer space call this class to create a course, add modules
 * (sections) and activities: lessons, videos, documents, links, quizzes built
 * question by question, and assignments graded by the trainer. After every change
 * the course completion is set to "every required activity complete", so the
 * certificate rules keep working without any setting.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_builder {
    /** @var string[] Activity kinds offered to trainers, kind => Moodle module. */
    public const KINDS = [
        'lesson' => 'page',
        'video' => 'page',
        'file' => 'resource',
        'link' => 'url',
        'quiz' => 'quiz',
        'assign' => 'assign',
    ];

    /** @var string Idnumber prefix of videos (pages embedding a video link). */
    public const VIDEO_PREFIX = 'video-';

    /** @var int Answers offered for each multiple choice question. */
    public const ANSWERS = 4;

    /**
     * Create a course for the current user and enrol them as its teacher.
     *
     * The course is hidden and in draft state: only the validation workflow publishes it.
     *
     * @param \stdClass $data fullname, category, summary, targetaudience, hours, difficulty, languages,
     *     certmode, doctype, imageitemid (draft area, optional).
     * @return int Course id.
     */
    public static function create_course(\stdClass $data): int {
        global $CFG, $DB, $USER;
        require_once($CFG->dirroot . '/course/lib.php');
        require_once($CFG->libdir . '/enrollib.php');

        $catcontext = \context_coursecat::instance((int) $data->category);
        require_capability('moodle/course:create', $catcontext);

        $course = create_course((object) [
            'fullname' => trim($data->fullname),
            'shortname' => self::generate_shortname($data->fullname),
            'category' => (int) $data->category,
            'summary' => $data->summary ?? '',
            'summaryformat' => FORMAT_HTML,
            'format' => 'topics',
            'numsections' => 0,
            'enablecompletion' => 1,
            'showcompletionconditions' => 1,
            'newsitems' => 0,
            'visible' => 0,
            'lang' => '',
        ]);
        self::remove_news_forum((int) $course->id);

        // Teacher of the course, as Moodle does for course creators.
        $roleid = !empty($CFG->creatornewroleid) ? (int) $CFG->creatornewroleid
            : (int) $DB->get_field('role', 'id', ['shortname' => 'editingteacher']);
        enrol_try_internal_enrol($course->id, $USER->id, $roleid);

        self::save_settings((int) $course->id, $data);
        audit::log('course', 'create', (int) $course->id, $course->shortname);
        return (int) $course->id;
    }

    /**
     * Update the course sheet: title, theme, summary, catalogue fields, certificate rules, photo.
     *
     * @param int $courseid
     * @param \stdClass $data Same fields as {@see create_course()}.
     */
    public static function update_course(int $courseid, \stdClass $data): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $context = context_course::instance($courseid);
        require_capability('moodle/course:update', $context);
        $course = get_course($courseid);
        $record = (object) [
            'id' => $courseid,
            'fullname' => trim($data->fullname),
            'summary' => $data->summary ?? '',
            'summaryformat' => FORMAT_HTML,
        ];
        if (
            !empty($data->category) && (int) $data->category !== (int) $course->category
                && has_capability('moodle/course:create', \context_coursecat::instance((int) $data->category))
        ) {
            $record->category = (int) $data->category;
        }
        update_course($record);
        self::save_settings($courseid, $data);
    }

    /**
     * Catalogue fields, certificate rules and photo of a course.
     *
     * @param int $courseid
     * @param \stdClass $data
     */
    protected static function save_settings(int $courseid, \stdClass $data): void {
        global $DB;
        review_manager::update_meta($courseid, [
            'languages' => in_array($data->languages ?? '', catalogue::OPTIONS['languages'], true) ? $data->languages : 'fr',
            'difficulty' => in_array($data->difficulty ?? '', catalogue::OPTIONS['difficulty'], true)
                ? $data->difficulty : 'beginner',
            'durationminutes' => (int) round(((float) ($data->hours ?? 0)) * 60),
            'targetaudience' => trim((string) ($data->targetaudience ?? '')),
        ]);
        $meta = review_manager::get_meta($courseid);
        $meta->certmode = in_array($data->certmode ?? '', certificate::MODES, true) ? $data->certmode : certificate::MODE_AUTO;
        $meta->doctype = in_array($data->doctype ?? '', certificate::DOCTYPES, true)
            ? $data->doctype : certificate::DOCTYPE_CERTIFICATE;
        $DB->update_record('local_ecousp_course_meta', $meta);

        if (!empty($data->imageitemid)) {
            $context = context_course::instance($courseid);
            file_save_draft_area_files((int) $data->imageitemid, $context->id, 'course', 'overviewfiles', 0, self::image_options());
            \cache::make('core', 'course_image')->delete($courseid);
        }
    }

    /**
     * File options of the course photo.
     *
     * @return array
     */
    public static function image_options(): array {
        return [
            'maxfiles' => 1,
            'subdirs' => 0,
            'accepted_types' => ['.jpg', '.jpeg', '.png', '.webp'],
            'maxbytes' => 5 * 1024 * 1024,
        ];
    }

    /**
     * Unique short name built from the title: initials, year and a counter, e.g. FORM-GDS-2026-01.
     *
     * @param string $fullname
     * @return string
     */
    public static function generate_shortname(string $fullname): string {
        global $DB;
        $words = preg_split('/[^\p{L}\p{N}]+/u', \core_text::strtoupper(trim($fullname)), -1, PREG_SPLIT_NO_EMPTY);
        $stop = ['DE', 'DU', 'DES', 'LA', 'LE', 'LES', 'ET', 'EN', 'AU', 'AUX', 'L', 'D', 'THE', 'OF', 'AND', 'TO', 'A',
            'UN', 'UNE'];
        $initials = '';
        foreach ($words as $word) {
            if (!in_array($word, $stop, true)) {
                $initials .= \core_text::substr(\core_text::specialtoascii($word), 0, 1);
            }
        }
        $initials = preg_replace('/[^A-Z0-9]/', '', $initials);
        $initials = substr($initials ?: 'X', 0, 6);
        $base = 'FORM-' . $initials . '-' . date('Y');
        $n = 1;
        do {
            $shortname = $base . '-' . sprintf('%02d', $n++);
        } while ($DB->record_exists('course', ['shortname' => $shortname]));
        return $shortname;
    }

    /**
     * Remove the "Announcements" forum Moodle adds to new courses.
     *
     * @param int $courseid
     */
    protected static function remove_news_forum(int $courseid): void {
        global $DB;
        $forum = $DB->get_record('forum', ['course' => $courseid, 'type' => 'news']);
        if ($forum && ($cm = get_coursemodule_from_instance('forum', $forum->id, $courseid))) {
            ob_start();
            course_delete_module($cm->id);
            ob_end_clean();
        }
    }

    /**
     * Whether the trainer may change the contents: only drafts, so that a course under
     * review or published does not change behind the reviewers' back.
     *
     * @param int $courseid
     * @return bool
     */
    public static function is_editable(int $courseid): bool {
        return review_manager::get_state($courseid) === workflow::STATE_DRAFT
            && has_capability('moodle/course:manageactivities', context_course::instance($courseid));
    }

    /**
     * Throw unless the contents may be changed.
     *
     * @param int $courseid
     */
    public static function require_editable(int $courseid): void {
        require_capability('moodle/course:manageactivities', context_course::instance($courseid));
        if (review_manager::get_state($courseid) !== workflow::STATE_DRAFT) {
            throw new \moodle_exception('builder_locked', 'local_ecousp');
        }
    }

    /**
     * Add a module (section) at the end of the course.
     *
     * @param int $courseid
     * @param string $name
     * @param string $summary HTML.
     * @return int Section number.
     */
    public static function add_section(int $courseid, string $name, string $summary = ''): int {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        self::require_editable($courseid);
        $course = get_course($courseid);
        // A new course has one empty section: use it before creating others.
        $sections = self::sections($courseid);
        $last = end($sections);
        if ($last && $last->section > 0 && trim((string) $last->name) === '' && !$last->activities) {
            $section = $last->record;
        } else {
            $section = course_create_section($course);
        }
        course_update_section($course, $section, ['name' => trim($name), 'summary' => $summary,
            'summaryformat' => FORMAT_HTML]);
        return (int) $section->section;
    }

    /**
     * Rename a module or change its introduction.
     *
     * @param int $courseid
     * @param int $sectionnum
     * @param string $name
     * @param string $summary
     */
    public static function update_section(int $courseid, int $sectionnum, string $name, string $summary): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');
        self::require_editable($courseid);
        $section = $DB->get_record('course_sections', ['course' => $courseid, 'section' => $sectionnum], '*', MUST_EXIST);
        course_update_section(get_course($courseid), $section, ['name' => trim($name), 'summary' => $summary,
            'summaryformat' => FORMAT_HTML]);
    }

    /**
     * Delete a module and its activities.
     *
     * @param int $courseid
     * @param int $sectionnum
     */
    public static function delete_section(int $courseid, int $sectionnum): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        self::require_editable($courseid);
        if ($sectionnum < 1) {
            throw new \moodle_exception('invalidsection', 'error');
        }
        ob_start();
        course_delete_section(get_course($courseid), $sectionnum, true);
        ob_end_clean();
        self::refresh_completion($courseid);
    }

    /**
     * Modules of the course with their activities, in course order.
     *
     * @param int $courseid
     * @return \stdClass[] Objects with section, name, summary, record and activities (cm_info[]).
     */
    public static function sections(int $courseid): array {
        $modinfo = get_fast_modinfo($courseid, -1);
        $list = [];
        foreach ($modinfo->get_section_info_all() as $info) {
            if ($info->component) {
                // Delegated sections (subsections) are not handled here.
                continue;
            }
            $activities = [];
            foreach ($modinfo->sections[$info->section] ?? [] as $cmid) {
                $cm = $modinfo->get_cm($cmid);
                if (!$cm->deletioninprogress) {
                    $activities[] = $cm;
                }
            }
            $list[] = (object) [
                'section' => (int) $info->section,
                'name' => $info->name,
                'summary' => $info->summary,
                'record' => $info,
                'activities' => $activities,
            ];
        }
        return $list;
    }

    /**
     * Kind of an activity as shown to trainers, null for other Moodle activities.
     *
     * @param \cm_info $cm
     * @return string|null
     */
    public static function kind(\cm_info $cm): ?string {
        if ($cm->modname === 'page') {
            return str_starts_with((string) $cm->idnumber, self::VIDEO_PREFIX) ? 'video' : 'lesson';
        }
        $kind = array_search($cm->modname, self::KINDS, true);
        return $kind === false ? null : $kind;
    }

    /**
     * Add an activity to a module.
     *
     * @param int $courseid
     * @param int $sectionnum
     * @param string $kind One of {@see KINDS}.
     * @param \stdClass $data Fields of the activity form.
     * @return int Course module id.
     */
    public static function add_activity(int $courseid, int $sectionnum, string $kind, \stdClass $data): int {
        global $CFG;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->libdir . '/resourcelib.php');
        self::require_editable($courseid);
        if (!isset(self::KINDS[$kind])) {
            throw new \coding_exception('Unknown activity kind ' . $kind);
        }
        $course = get_course($courseid);
        $module = self::KINDS[$kind];
        $required = !empty($data->required);
        $intro = $data->intro ?? '';
        $info = [
            'modulename' => $module,
            'add' => $module,
            'course' => $courseid,
            'section' => $sectionnum,
            'name' => trim($data->name),
            'visible' => 1,
            'introeditor' => ['text' => $intro, 'format' => FORMAT_HTML, 'itemid' => 0],
            'showdescription' => trim(strip_tags($intro)) === '' ? 0 : 1,
            'cmidnumber' => $kind === 'video' ? self::VIDEO_PREFIX . random_string(8) : '',
            'completion' => $required ? COMPLETION_TRACKING_AUTOMATIC : COMPLETION_TRACKING_NONE,
        ];
        switch ($kind) {
            case 'lesson':
            case 'video':
                $info += [
                    'content' => $kind === 'video' ? self::video_content($data->url, $data->content ?? '') : ($data->content ?? ''),
                    'contentformat' => FORMAT_HTML,
                    'display' => RESOURCELIB_DISPLAY_OPEN,
                    'printintro' => 0,
                    'printlastmodified' => 0,
                    'completionview' => $required ? 1 : 0,
                ];
                break;
            case 'file':
                $info += [
                    'files' => (int) $data->files,
                    'display' => RESOURCELIB_DISPLAY_AUTO,
                    'printintro' => 1,
                    'completionview' => $required ? 1 : 0,
                ];
                break;
            case 'link':
                $info += [
                    'externalurl' => trim($data->url),
                    'display' => RESOURCELIB_DISPLAY_POPUP,
                    'popupwidth' => 1024,
                    'popupheight' => 768,
                    'completionview' => $required ? 1 : 0,
                ];
                break;
            case 'quiz':
                $info = array_merge($info, course_importer::quiz_settings([
                    'passpercent' => (int) $data->passpercent,
                    'attempts' => (int) ($data->attempts ?? 0),
                    'timelimitminutes' => (int) ($data->timelimit ?? 0),
                ]));
                $info['completion'] = $required ? COMPLETION_TRACKING_AUTOMATIC : COMPLETION_TRACKING_NONE;
                if (!$required) {
                    $info['completionusegrade'] = 0;
                    $info['completionpassgrade'] = 0;
                }
                break;
            case 'assign':
                $info += self::assign_settings($data);
                $info['completionsubmit'] = $required ? 1 : 0;
                break;
        }
        $moduleinfo = create_module((object) $info);
        $cmid = (int) $moduleinfo->coursemodule;

        if ($kind === 'lesson' && !empty($data->contentitemid)) {
            self::save_lesson_files($cmid, (int) $data->contentitemid, $info['content']);
        }
        if ($kind === 'quiz') {
            self::save_questions($cmid, $info['name'], $data->questions ?? []);
        }
        self::refresh_completion($courseid);
        return $cmid;
    }

    /**
     * Change the title and text of a lesson, video or link.
     *
     * @param int $cmid
     * @param \stdClass $data
     */
    public static function update_activity(int $cmid, \stdClass $data): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/modlib.php');
        [$course, $cm] = get_course_and_cm_from_cmid($cmid);
        self::require_editable((int) $course->id);
        $kind = self::kind($cm);
        if (!in_array($kind, ['lesson', 'video', 'link'], true)) {
            throw new \moodle_exception('builder_notsimple', 'local_ecousp');
        }
        $cm = get_coursemodule_from_id($cm->modname, $cmid, 0, false, MUST_EXIST);
        $required = !empty($data->required);
        $intro = $data->intro ?? '';
        $info = [
            'modulename' => $cm->modname,
            'coursemodule' => $cmid,
            'instance' => $cm->instance,
            'course' => $course->id,
            'section' => $cm->sectionnum ?? 0,
            'name' => trim($data->name),
            'visible' => 1,
            'cmidnumber' => $cm->idnumber,
            'introeditor' => ['text' => $intro, 'format' => FORMAT_HTML, 'itemid' => 0],
            'showdescription' => trim(strip_tags($intro)) === '' ? 0 : 1,
            'completion' => $required ? COMPLETION_TRACKING_AUTOMATIC : COMPLETION_TRACKING_NONE,
            'completionview' => $required ? 1 : 0,
            'completionunlocked' => 1,
        ];
        if ($cm->modname === 'page') {
            $content = $kind === 'video' ? self::video_content($data->url, $data->content ?? '') : ($data->content ?? '');
            $info += [
                'page' => ['text' => $content, 'format' => FORMAT_HTML, 'itemid' => 0],
                'display' => RESOURCELIB_DISPLAY_OPEN,
                'printintro' => 0,
                'printlastmodified' => 0,
                'revision' => (int) $DB->get_field('page', 'revision', ['id' => $cm->instance]),
            ];
        } else {
            $info += [
                'externalurl' => trim($data->url),
                'display' => RESOURCELIB_DISPLAY_POPUP,
                'popupwidth' => 1024,
                'popupheight' => 768,
            ];
        }
        update_moduleinfo($cm, (object) $info, $course);
        if ($kind === 'lesson' && !empty($data->contentitemid)) {
            self::save_lesson_files($cmid, (int) $data->contentitemid, $data->content ?? '');
        }
        self::refresh_completion((int) $course->id);
    }

    /**
     * Delete an activity.
     *
     * @param int $cmid
     */
    public static function delete_activity(int $cmid): void {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        [$course] = get_course_and_cm_from_cmid($cmid);
        self::require_editable((int) $course->id);
        ob_start();
        course_delete_module($cmid);
        ob_end_clean();
        self::refresh_completion((int) $course->id);
    }

    /**
     * Pictures pasted or uploaded in a lesson: keep them in the page and rewrite their links.
     *
     * @param int $cmid
     * @param int $draftitemid
     * @param string $content
     */
    protected static function save_lesson_files(int $cmid, int $draftitemid, string $content): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/page/locallib.php');
        $cm = get_coursemodule_from_id('page', $cmid, 0, false, MUST_EXIST);
        $context = context_module::instance($cmid);
        $text = file_save_draft_area_files(
            $draftitemid,
            $context->id,
            'mod_page',
            'content',
            0,
            page_get_editor_options($context),
            $content
        );
        $DB->set_field('page', 'content', $text, ['id' => $cm->instance]);
        rebuild_course_cache($cm->course, true);
    }

    /**
     * Text of a video page: the link, turned into a player by the multimedia filter, then the notes.
     *
     * @param string $url
     * @param string $notes HTML.
     * @return string
     */
    public static function video_content(string $url, string $notes = ''): string {
        $url = clean_param(trim($url), PARAM_URL);
        $link = \html_writer::link($url, s($url));
        return \html_writer::div($link, 'ecousp-video') . $notes;
    }

    /**
     * Video address stored in a video page, '' if none.
     *
     * @param string $content
     * @return string
     */
    public static function video_url(string $content): string {
        return preg_match('/<div class="ecousp-video"><a href="([^"]+)"/', $content, $m) ? html_entity_decode($m[1]) : '';
    }

    /**
     * Notes stored after the video link in a video page.
     *
     * @param string $content
     * @return string
     */
    public static function video_notes(string $content): string {
        return preg_replace('/^<div class="ecousp-video">.*?<\/div>/s', '', $content);
    }

    /**
     * Settings of an assignment: online text and/or file, graded out of 100 by the trainer.
     *
     * @param \stdClass $data name, intro, duedate (0 for none), grade.
     * @return array
     */
    protected static function assign_settings(\stdClass $data): array {
        return [
            'alwaysshowdescription' => 1,
            'submissiondrafts' => 0,
            'requiresubmissionstatement' => 0,
            'sendnotifications' => 0,
            'sendlatenotifications' => 0,
            'sendstudentnotifications' => 1,
            'duedate' => (int) ($data->duedate ?? 0),
            'cutoffdate' => 0,
            'gradingduedate' => 0,
            'allowsubmissionsfromdate' => 0,
            'grade' => max(1, (int) ($data->grade ?? 100)),
            'teamsubmission' => 0,
            'requireallteammemberssubmit' => 0,
            'blindmarking' => 0,
            'markingworkflow' => 0,
            'markingallocation' => 0,
            'attemptreopenmethod' => 'untilpass',
            'maxattempts' => -1,
            'assignsubmission_onlinetext_enabled' => 1,
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 5,
            'assignsubmission_file_maxsizebytes' => 20 * 1024 * 1024,
            'assignsubmission_comments_enabled' => 1,
            'assignfeedback_comments_enabled' => 1,
            'assignfeedback_file_enabled' => 1,
            'gradepass' => 0,
        ];
    }

    /**
     * Turn multiple choice questions typed in the form into GIFT and load them in the quiz.
     *
     * @param int $cmid
     * @param string $name
     * @param array $questions Each: text, answers (string[]), correct (index), feedback.
     * @return int Number of questions.
     */
    public static function save_questions(int $cmid, string $name, array $questions): int {
        $gift = self::to_gift($questions);
        if ($gift === '') {
            return 0;
        }
        $file = make_request_directory() . '/questions.gift';
        file_put_contents($file, $gift);
        return (int) course_importer::import_gift($cmid, $name, $file, 'questions.gift');
    }

    /**
     * GIFT text of multiple choice questions. Questions without text, with fewer than two
     * answers or whose correct answer is empty are left out.
     *
     * @param array $questions
     * @return string
     */
    public static function to_gift(array $questions): string {
        $out = [];
        $n = 0;
        foreach ($questions as $question) {
            $question = (array) $question;
            $text = trim((string) ($question['text'] ?? ''));
            // Keep the position typed in the form: the correct answer is given by that position.
            $answers = array_filter(
                array_map(fn($a) => trim((string) $a), (array) ($question['answers'] ?? [])),
                fn($a) => $a !== ''
            );
            $correct = (int) ($question['correct'] ?? 0);
            if ($text === '' || count($answers) < 2 || !isset($answers[$correct])) {
                continue;
            }
            $n++;
            $lines = ['::Q' . $n . '::' . self::gift_escape($text) . ' {'];
            foreach ($answers as $i => $answer) {
                $lines[] = ($i === $correct ? '=' : '~') . self::gift_escape($answer);
            }
            $feedback = trim((string) ($question['feedback'] ?? ''));
            if ($feedback !== '') {
                $lines[] = '####' . self::gift_escape($feedback);
            }
            $lines[] = '}';
            $out[] = implode("\n", $lines);
        }
        return implode("\n\n", $out);
    }

    /**
     * Escape the GIFT special characters.
     *
     * @param string $text
     * @return string
     */
    protected static function gift_escape(string $text): string {
        $text = preg_replace('/\s+/u', ' ', $text);
        return addcslashes($text, '~=#{}:\\');
    }

    /**
     * Course completion: every activity tracked for completion is required.
     *
     * @param int $courseid
     * @return bool False when learners already completed the course and the rules were kept.
     */
    public static function refresh_completion(int $courseid): bool {
        $course = get_course($courseid);
        $modinfo = get_fast_modinfo($course, -1);
        $cmids = [];
        foreach ($modinfo->get_cms() as $cm) {
            if (!$cm->deletioninprogress && $cm->completion != COMPLETION_TRACKING_NONE) {
                $cmids[] = (int) $cm->id;
            }
        }
        return course_importer::require_activities($course, $cmids);
    }

    /**
     * Number of activities in the course.
     *
     * @param int $courseid
     * @return int
     */
    public static function count_activities(int $courseid): int {
        $count = 0;
        foreach (get_fast_modinfo($courseid, -1)->get_cms() as $cm) {
            $count += $cm->deletioninprogress ? 0 : 1;
        }
        return $count;
    }

    /**
     * Page of the trainer workshop of a course.
     *
     * @param int $courseid
     * @param array $params
     * @return moodle_url
     */
    public static function url(int $courseid, array $params = []): moodle_url {
        return new moodle_url('/local/ecousp/atelier.php', ['id' => $courseid] + $params);
    }
}
