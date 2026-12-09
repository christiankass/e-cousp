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

use local_ecousp\catalogue;
use local_ecousp\certificate;
use local_ecousp\review_manager;
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * "My space": the courses a person follows as a learner and the courses they teach.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class my_space implements renderable, templatable {
    /** @var string Learner tab. */
    public const VIEW_LEARN = 'learn';

    /** @var string Trainer tab. */
    public const VIEW_TEACH = 'teach';

    /** @var int Suggested catalogue courses shown to a learner with no course. */
    public const SUGGESTIONS = 4;

    /** @var int */
    protected $userid;

    /** @var string|null Requested tab, null for the default one. */
    protected $view;

    /** @var array|null Enrolled courses split by role, see {@see split_courses()}. */
    protected $split = null;

    /**
     * Constructor.
     *
     * @param int $userid
     * @param string|null $view {@see VIEW_LEARN}, {@see VIEW_TEACH} or null.
     */
    public function __construct(int $userid, ?string $view = null) {
        $this->userid = $userid;
        $this->view = $view;
    }

    /**
     * Whether a user teaches in a course: can grade, or edit it.
     *
     * @param \context_course $context
     * @param int $userid
     * @return bool
     */
    public static function teaches(\context_course $context, int $userid): bool {
        return has_any_capability(['moodle/course:update', 'moodle/grade:viewall'], $context, $userid);
    }

    /**
     * Categories where the user may create a course, id => name.
     *
     * @return string[]
     */
    public function creation_categories(): array {
        return \local_ecousp\trainer::creation_categories($this->userid);
    }

    /**
     * Invitation to become a trainer, or the state of the request, for people who do not teach.
     *
     * @return array|false
     */
    protected function trainer_invite() {
        $request = \local_ecousp\trainer::get_request($this->userid);
        if ($request && $request->status === \local_ecousp\trainer::STATUS_APPROVED) {
            return false;
        }
        return [
            'url' => (new moodle_url('/local/ecousp/formateur.php'))->out(false),
            'ispending' => $request && $request->status === \local_ecousp\trainer::STATUS_PENDING,
        ];
    }

    /**
     * The user's courses as learner and as trainer.
     *
     * @return array ['learn' => stdClass[], 'teach' => stdClass[]]
     */
    public function split_courses(): array {
        global $DB;
        if ($this->split !== null) {
            return $this->split;
        }
        $this->split = [self::VIEW_LEARN => [], self::VIEW_TEACH => []];
        $courses = enrol_get_all_users_courses(
            $this->userid,
            true,
            ['summary', 'summaryformat', 'enablecompletion'],
            'sortorder ASC'
        );
        // Most recently accessed first, then never accessed courses in catalogue order.
        $lastaccess = $DB->get_records_menu('user_lastaccess', ['userid' => $this->userid], '', 'courseid, timeaccess');
        $order = array_flip(array_keys($courses));
        uasort($courses, fn($a, $b) => [($lastaccess[$b->id] ?? 0), $order[$a->id]]
            <=> [($lastaccess[$a->id] ?? 0), $order[$b->id]]);
        foreach ($courses as $course) {
            $context = \context_course::instance($course->id);
            $key = self::teaches($context, $this->userid) ? self::VIEW_TEACH : self::VIEW_LEARN;
            $this->split[$key][] = $course;
        }
        return $this->split;
    }

    /**
     * Whether the trainer tab applies to this user.
     *
     * @return bool
     */
    public function is_trainer(): bool {
        return !empty($this->split_courses()[self::VIEW_TEACH]) || !empty($this->creation_categories());
    }

    /**
     * Tab shown: the requested one if allowed, the trainer tab for people who only teach.
     *
     * @return string
     */
    public function current_view(): string {
        $trainer = $this->is_trainer();
        if ($this->view === self::VIEW_TEACH && $trainer) {
            return self::VIEW_TEACH;
        }
        if ($this->view === self::VIEW_LEARN || !$trainer) {
            return self::VIEW_LEARN;
        }
        return empty($this->split_courses()[self::VIEW_LEARN]) ? self::VIEW_TEACH : self::VIEW_LEARN;
    }

    /**
     * Data for local_ecousp/my_space.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $DB;
        $user = $DB->get_record('user', ['id' => $this->userid], '*', MUST_EXIST);
        $view = $this->current_view();
        $trainer = $this->is_trainer();
        $data = [
            'firstname' => format_string($user->firstname),
            'catalogueurl' => (new moodle_url('/local/ecousp/catalogue.php'))->out(false),
            'profileurl' => (new moodle_url('/user/edit.php', ['id' => $this->userid]))->out(false),
            'istrainer' => $trainer,
            'islearnview' => $view === self::VIEW_LEARN,
            'isteachview' => $view === self::VIEW_TEACH,
            'tabs' => !$trainer ? [] : [
                $this->tab(self::VIEW_LEARN, get_string('myspace_tab_learn', 'local_ecousp'), $view),
                $this->tab(self::VIEW_TEACH, get_string('myspace_tab_teach', 'local_ecousp'), $view),
            ],
        ];
        if ($view === self::VIEW_TEACH) {
            return $data + $this->export_teaching();
        }
        return $data + $this->export_learning();
    }

    /**
     * One tab of the page.
     *
     * @param string $key
     * @param string $label
     * @param string $current
     * @return array
     */
    protected function tab(string $key, string $label, string $current): array {
        return [
            'label' => $label,
            'url' => (new moodle_url('/local/ecousp/espace.php', ['view' => $key]))->out(false),
            'active' => $key === $current,
        ];
    }

    /**
     * Learner view: courses in progress, completed courses, suggestions.
     *
     * @return array
     */
    protected function export_learning(): array {
        $inprogress = [];
        $completed = [];
        foreach ($this->split_courses()[self::VIEW_LEARN] as $course) {
            $card = $this->learner_card($course);
            if ($card['iscomplete']) {
                $completed[] = $card;
            } else {
                $inprogress[] = $card;
            }
        }
        $suggestions = [];
        if (empty($inprogress)) {
            $mine = array_map(fn($course) => (int) $course->id, $this->split_courses()[self::VIEW_LEARN]);
            foreach (catalogue::search([], $this->userid) as $listed) {
                if (count($suggestions) >= self::SUGGESTIONS) {
                    break;
                }
                if (!in_array((int) $listed->id, $mine)) {
                    $suggestions[] = catalogue::export_card($listed);
                }
            }
        }
        $certificates = array_map([$this, 'certificate_row'], array_values(certificate::for_user($this->userid)));
        return [
            'stats' => [
                ['value' => count($inprogress), 'label' => get_string('myspace_stat_inprogress', 'local_ecousp')],
                ['value' => count($completed), 'label' => get_string('myspace_stat_completed', 'local_ecousp')],
                ['value' => count($certificates), 'label' => get_string('myspace_stat_certificates', 'local_ecousp')],
            ],
            'hascertificates' => !empty($certificates),
            'certificates' => $certificates,
            'hasinprogress' => !empty($inprogress),
            'inprogress' => $inprogress,
            'hascompleted' => !empty($completed),
            'completed' => $completed,
            'hassuggestions' => !empty($suggestions),
            'suggestions' => $suggestions,
            'haspayments' => !empty($payments = $this->payments()),
            'payments' => $payments,
            'invite' => $this->is_trainer() || isguestuser($this->userid) ? false : $this->trainer_invite(),
        ];
    }

    /**
     * Payments of the learner (mobile money and card), newest first.
     *
     * @return array
     */
    protected function payments(): array {
        if (!class_exists('\\paygw_ecousp\\transaction')) {
            return [];
        }
        $rows = [];
        foreach (\paygw_ecousp\transaction::get_for_user($this->userid) as $tx) {
            if (count($rows) >= 20) {
                break;
            }
            $rows[] = $tx->export();
        }
        return $rows;
    }

    /**
     * Row of a certificate of the learner: download, verification link, LinkedIn.
     *
     * @param \stdClass $cert
     * @return array
     */
    protected function certificate_row(\stdClass $cert): array {
        global $DB;
        $course = $DB->get_record('course', ['id' => $cert->courseid], 'id, category');
        $context = $course ? \context_course::instance($course->id, IGNORE_MISSING) : null;
        return [
            'title' => s($cert->coursename),
            'doctype' => certificate::title($cert),
            'grade' => empty($cert->grade) ? false : s($cert->grade),
            'code' => $cert->code,
            'date' => get_string(
                'myspace_certificate_date',
                'local_ecousp',
                userdate($cert->timecompleted, get_string('strftimedate', 'langconfig'))
            ),
            'image' => $context ? (catalogue::course_image_url($context) ?: false) : false,
            'cover' => $course ? catalogue::cover_style((int) $course->category) : 1,
            'downloadurl' => certificate::download_url($cert->code)->out(false),
            'verifyurl' => certificate::verify_url($cert->code)->out(false),
            'linkedinurl' => certificate::linkedin_url($cert),
        ];
    }

    /**
     * Card of a course followed as a learner.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function learner_card(\stdClass $course): array {
        $listed = catalogue::get_listed($course->id, $this->userid);
        $card = $listed ? catalogue::export_card($listed) : [
            'id' => $course->id,
            'title' => format_string($course->fullname, true, ['context' => \context_course::instance($course->id)]),
            'cover' => catalogue::cover_style((int) $course->category),
            'image' => catalogue::course_image_url(\context_course::instance($course->id)) ?: false,
            'badges' => [],
        ];
        $card['url'] = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
        $card['isnew'] = false;
        $card['summary'] = false;
        $progress = \core_completion\progress::get_course_progress_percentage($course, $this->userid);
        $info = new \completion_info($course);
        $card['iscomplete'] = $info->is_enabled() && $info->is_course_complete($this->userid);
        $card['hasprogress'] = $progress !== null && !$card['iscomplete'];
        $card['progress'] = $progress === null ? 0 : (int) round($progress);
        if ($card['iscomplete']) {
            array_unshift($card['badges'], ['text' => get_string('myspace_completedbadge', 'local_ecousp'),
                'kind' => 'completed']);
        }
        return $card;
    }

    /**
     * Trainer view: courses taught with their state, learners and shortcuts.
     *
     * @return array
     */
    protected function export_teaching(): array {
        global $CFG;
        require_once($CFG->dirroot . '/course/lib.php');
        $rows = [];
        $learners = 0;
        $pending = 0;
        foreach ($this->split_courses()[self::VIEW_TEACH] as $course) {
            $row = $this->teaching_row($course);
            $learners += $row['learners'];
            $pending += $row['ispending'] ? 1 : 0;
            $rows[] = $row;
        }
        $createurl = false;
        if ($this->creation_categories()) {
            $createurl = (new moodle_url('/local/ecousp/cours.php'))->out(false);
        }
        $syscontext = \context_system::instance();
        $trainersurl = false;
        $pendingtrainers = 0;
        if (has_capability(\local_ecousp\trainer::CAPABILITY, $syscontext, $this->userid)) {
            $trainersurl = (new moodle_url('/local/ecousp/formateurs.php'))->out(false);
            $pendingtrainers = \local_ecousp\trainer::count_pending();
        }
        $hasqueue = has_any_capability(
            ['local/ecousp:review', 'local/ecousp:validate', 'local/ecousp:approve'],
            $syscontext,
            $this->userid
        ) || !empty(review_manager::get_queue($this->userid));
        return [
            'stats' => [
                ['value' => count($rows), 'label' => get_string('myspace_stat_taught', 'local_ecousp')],
                ['value' => $learners, 'label' => get_string('myspace_stat_learners', 'local_ecousp')],
                ['value' => $pending, 'label' => get_string('myspace_stat_pending', 'local_ecousp')],
            ],
            'hasteaching' => !empty($rows),
            'teaching' => $rows,
            'createurl' => $createurl,
            'trainersurl' => $trainersurl,
            'pendingtrainers' => $pendingtrainers,
            'queueurl' => $hasqueue ? (new moodle_url('/local/ecousp/queue.php'))->out(false) : false,
        ];
    }

    /**
     * Row of a course taught by the user.
     *
     * @param \stdClass $course
     * @return array
     */
    protected function teaching_row(\stdClass $course): array {
        $context = \context_course::instance($course->id);
        $state = review_manager::get_state($course->id);
        $learners = count_enrolled_users($context, 'moodle/course:isincompletionreports', 0, true);
        $canedit = has_capability('moodle/course:update', $context, $this->userid);
        $links = [
            ['label' => get_string('participants'), 'url' => new moodle_url('/user/index.php', ['id' => $course->id])],
        ];
        if (has_capability('moodle/grade:viewall', $context, $this->userid)) {
            $links[] = ['label' => get_string('learners_menu', 'local_ecousp'),
                'url' => new moodle_url('/local/ecousp/apprenants.php', ['id' => $course->id])];
        }
        if ($course->enablecompletion && has_capability('report/progress:view', $context, $this->userid)) {
            $links[] = ['label' => get_string('myspace_progress', 'local_ecousp'),
                'url' => new moodle_url('/report/progress/index.php', ['course' => $course->id])];
        }
        if ($canedit) {
            $links[] = ['label' => get_string('cataloguesheet', 'local_ecousp'),
                'url' => new moodle_url('/local/ecousp/meta.php', ['id' => $course->id])];
        }
        if (has_any_capability(\local_ecousp\workflow::CAPABILITIES, $context, $this->userid)) {
            $links[] = ['label' => get_string('validation', 'local_ecousp'),
                'url' => new moodle_url('/local/ecousp/review.php', ['id' => $course->id])];
        }
        foreach ($links as &$link) {
            $link['url'] = $link['url']->out(false);
        }
        return [
            'id' => $course->id,
            'title' => format_string($course->fullname, true, ['context' => $context]),
            'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false),
            'image' => catalogue::course_image_url($context) ?: false,
            'cover' => catalogue::cover_style((int) $course->category),
            'state' => get_string('state_' . $state, 'local_ecousp'),
            'statekind' => $state,
            'ispending' => in_array($state, \local_ecousp\workflow::PENDING_STATES),
            'hidden' => empty($course->visible),
            'learners' => $learners,
            'learnerslabel' => get_string('myspace_learners', 'local_ecousp', $learners),
            'canedit' => $canedit,
            'editurl' => $canedit ? \local_ecousp\course_builder::url((int) $course->id)->out(false) : false,
            'links' => $links,
        ];
    }
}
