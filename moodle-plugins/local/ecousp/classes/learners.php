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
use moodle_url;

/**
 * Learners of a course as the trainer sees them: progress, results of the tests and
 * assignments, the trainer's grade, the final grade and the certificate or diploma.
 *
 * The trainer's grade is a manual item of the Moodle gradebook ("Trainer's grade",
 * out of 20), so it also appears in the usual grade reports.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class learners {
    /** @var string Idnumber of the gradebook item holding the trainer's grade. */
    public const GRADE_IDNUMBER = 'ecousp_trainergrade';

    /** @var int Maximum of the trainer's grade. */
    public const GRADE_MAX = 20;

    /** @var int */
    protected $courseid;

    /** @var context_course */
    protected $context;

    /**
     * Constructor.
     *
     * @param int $courseid
     */
    public function __construct(int $courseid) {
        global $CFG;
        require_once($CFG->libdir . '/gradelib.php');
        require_once($CFG->libdir . '/completionlib.php');
        $this->courseid = $courseid;
        $this->context = context_course::instance($courseid);
    }

    /**
     * Gradebook item of the trainer's grade, created on first use.
     *
     * @param bool $create
     * @return \grade_item|null
     */
    public function grade_item(bool $create = true): ?\grade_item {
        $item = \grade_item::fetch(['courseid' => $this->courseid, 'itemtype' => 'manual', 'idnumber' => self::GRADE_IDNUMBER]);
        if ($item || !$create) {
            return $item ?: null;
        }
        $item = new \grade_item([
            'courseid' => $this->courseid,
            'itemtype' => 'manual',
            'itemname' => get_string('learners_trainergrade', 'local_ecousp'),
            'idnumber' => self::GRADE_IDNUMBER,
            'gradetype' => GRADE_TYPE_VALUE,
            'grademax' => self::GRADE_MAX,
            'grademin' => 0,
        ], false);
        $item->insert('local_ecousp');
        return $item;
    }

    /**
     * Record the trainer's grade of a learner. Null clears it.
     *
     * @param int $userid
     * @param float|null $grade
     */
    public function set_grade(int $userid, ?float $grade): void {
        require_capability('moodle/grade:edit', $this->context);
        if (!is_enrolled($this->context, $userid)) {
            // Only learners of this course get a grade in its gradebook.
            throw new \moodle_exception('award_notenrolled', 'local_ecousp');
        }
        if ($grade !== null && ($grade < 0 || $grade > self::GRADE_MAX)) {
            throw new \moodle_exception('learners_gradeerror', 'local_ecousp', '', self::GRADE_MAX);
        }
        $item = $this->grade_item();
        $current = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $userid]);
        $old = $current && $current->finalgrade !== null ? (float) $current->finalgrade : null;
        if ($old === $grade) {
            return;
        }
        $item->update_final_grade($userid, $grade, 'local_ecousp');
    }

    /**
     * Grade printed on the document: the trainer's grade, otherwise the final grade of the course.
     *
     * @param array $row A row of {@see rows()}.
     * @return string
     */
    public static function printed_grade(array $row): string {
        if ($row['trainergrade'] !== '') {
            return $row['trainergrade'] . '/' . self::GRADE_MAX;
        }
        return $row['total'] ?: '';
    }

    /**
     * Graded activities of the course: tests and assignments.
     *
     * @return \grade_item[] Indexed by item id, in course order.
     */
    public function activity_items(): array {
        $items = \grade_item::fetch_all(['courseid' => $this->courseid, 'itemtype' => 'mod']) ?: [];
        $modinfo = get_fast_modinfo($this->courseid, -1);
        $order = array_flip(array_keys($modinfo->get_cms()));
        $list = [];
        foreach ($items as $item) {
            if ($item->itemnumber != 0 || $item->gradetype != GRADE_TYPE_VALUE) {
                continue;
            }
            $cms = $modinfo->get_instances_of($item->itemmodule);
            $cm = $cms[$item->iteminstance] ?? null;
            if (!$cm || $cm->deletioninprogress) {
                continue;
            }
            $item->cm = $cm;
            $item->position = $order[$cm->id] ?? PHP_INT_MAX;
            $list[] = $item;
        }
        usort($list, fn($a, $b) => [$a->position, $a->id] <=> [$b->position, $b->id]);
        $byid = [];
        foreach ($list as $item) {
            $byid[$item->id] = $item;
        }
        return $byid;
    }

    /**
     * One row per learner.
     *
     * @return array[]
     */
    public function rows(): array {
        global $DB;
        $course = get_course($this->courseid);
        grade_regrade_final_grades_if_required($course);
        $users = get_enrolled_users(
            $this->context,
            'moodle/course:isincompletionreports',
            0,
            'u.*',
            'u.lastname ASC, u.firstname ASC',
            0,
            0,
            true
        );
        if (!$users) {
            return [];
        }
        $items = $this->activity_items();
        $trainer = $this->grade_item(false);
        $total = \grade_item::fetch_course_item($this->courseid);
        $itemids = array_merge(array_keys($items), $trainer ? [$trainer->id] : [], [$total->id]);
        [$itemsql, $params] = $DB->get_in_or_equal($itemids, SQL_PARAMS_NAMED, 'i');
        [$usersql, $userparams] = $DB->get_in_or_equal(array_keys($users), SQL_PARAMS_NAMED, 'u');
        $grades = [];
        $rs = $DB->get_recordset_select(
            'grade_grades',
            "itemid $itemsql AND userid $usersql",
            $params + $userparams,
            '',
            'id, itemid, userid, finalgrade'
        );
        foreach ($rs as $grade) {
            $grades[$grade->userid][$grade->itemid] = $grade->finalgrade;
        }
        $rs->close();
        $certificates = [];
        foreach ($DB->get_records(certificate::TABLE, ['courseid' => $this->courseid]) as $cert) {
            $certificates[$cert->userid] = $cert;
        }
        $info = new \completion_info($course);

        $rows = [];
        foreach ($users as $user) {
            $results = [];
            foreach ($items as $item) {
                $value = $grades[$user->id][$item->id] ?? null;
                $results[] = [
                    'name' => format_string($item->cm->name),
                    'value' => $value === null ? '–'
                        : format_float((float) $value, 0) . '/' . format_float((float) $item->grademax, 0),
                    'passed' => $value !== null && $item->gradepass > 0 && $value >= $item->gradepass,
                    'failed' => $value !== null && $item->gradepass > 0 && $value < $item->gradepass,
                ];
            }
            $trainergrade = $trainer ? ($grades[$user->id][$trainer->id] ?? null) : null;
            $totalvalue = $grades[$user->id][$total->id] ?? null;
            $progress = \core_completion\progress::get_course_progress_percentage($course, $user->id);
            $cert = $certificates[$user->id] ?? null;
            $rows[] = [
                'id' => (int) $user->id,
                'fullname' => fullname($user),
                'email' => s($user->email),
                'progress' => $progress === null ? 0 : (int) round($progress),
                'complete' => $info->is_enabled() && $info->is_course_complete($user->id),
                'results' => $results,
                'trainergrade' => $trainergrade === null ? '' : format_float((float) $trainergrade, 2, true, true),
                'total' => $totalvalue === null || $total->grademax <= 0 ? ''
                    : format_float(100 * $totalvalue / $total->grademax, 0) . ' %',
                'certificate' => $cert ? [
                    'id' => (int) $cert->id,
                    'code' => $cert->code,
                    'title' => certificate::title($cert),
                    'grade' => $cert->grade ? s($cert->grade) : false,
                    'revoked' => !empty($cert->timerevoked),
                    'downloadurl' => certificate::download_url($cert->code)->out(false),
                    'verifyurl' => certificate::verify_url($cert->code)->out(false),
                ] : false,
            ];
        }
        return $rows;
    }

    /**
     * Withdraw a certificate of this course issued by mistake.
     *
     * @param int $certificateid
     * @param string $reason
     */
    public function revoke(int $certificateid, string $reason): void {
        global $DB;
        require_capability('local/ecousp:issuecertificates', $this->context);
        if (trim($reason) === '') {
            throw new \moodle_exception('certificates_reasonrequired', 'local_ecousp');
        }
        $DB->get_record(certificate::TABLE, ['id' => $certificateid, 'courseid' => $this->courseid], 'id', MUST_EXIST);
        certificate::revoke($certificateid, trim($reason));
    }

    /**
     * Page of the learners of a course.
     *
     * @param int $courseid
     * @return moodle_url
     */
    public static function url(int $courseid): moodle_url {
        return new moodle_url('/local/ecousp/apprenants.php', ['id' => $courseid]);
    }
}
