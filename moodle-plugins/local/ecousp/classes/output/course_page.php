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
use local_ecousp\pricing;
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * Presentation page of a catalogue course: what it covers, its programme and how to join.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class course_page implements renderable, templatable {
    /**
     * Constructor.
     *
     * @param \stdClass $course A record from {@see catalogue::search()}.
     * @param int $userid
     */
    public function __construct(
        /** @var \stdClass Catalogue record of the course. */
        protected \stdClass $course,
        /** @var int User viewing the page. */
        protected int $userid
    ) {
    }

    /**
     * Data for local_ecousp/course_page.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $course = get_course($this->course->id);
        $context = \context_course::instance($course->id);
        $card = catalogue::export_card($this->course);
        $enrolled = $this->userid && is_enrolled($context, $this->userid, '', true);
        $pricenote = false;

        if ($enrolled) {
            $action = ['label' => get_string('continuecourse', 'local_ecousp'),
                'url' => (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false)];
        } else if (
            in_array($this->course->accesstype, pricing::PAID_ACCESS, true)
                && ($fee = pricing::get_fee($course->id))
        ) {
            $action = ['label' => get_string('enrolpaid', 'local_ecousp'),
                'url' => pricing::get_pay_url($fee, $card['title'])->out(false)];
            $pricenote = get_string('enrolpaid_note', 'local_ecousp');
        } else if (in_array($this->course->accesstype, catalogue::PUBLIC_ACCESS, true)) {
            $label = $this->course->accesstype === 'free' ? 'enrolfree' : 'enrolnow';
            $action = ['label' => get_string($label, 'local_ecousp'),
                'url' => (new moodle_url('/enrol/index.php', ['id' => $course->id]))->out(false)];
        } else {
            $action = false;
        }

        $modinfo = get_fast_modinfo($course, $this->userid ?: -1);
        $programme = [];
        foreach ($modinfo->get_section_info_all() as $section) {
            $count = count($modinfo->sections[$section->section] ?? []);
            if (!$section->visible || ($section->section == 0 && $section->name === null)) {
                continue;
            }
            $programme[] = [
                'number' => count($programme) + 1,
                'name' => get_section_name($course, $section),
                'activities' => get_string('activitycount', 'local_ecousp', $count),
            ];
        }

        $trainers = [];
        foreach ((new \core_course_list_element($course))->get_course_contacts() as $contact) {
            $trainers[] = ['name' => $contact['username'], 'role' => $contact['rolename']];
        }

        $learners = 0;
        foreach (get_archetype_roles('student') as $role) {
            $learners += count_role_users($role->id, $context);
        }

        $summary = format_text($course->summary, $course->summaryformat, ['context' => $context]);
        $audience = trim((string) $this->course->targetaudience);
        return $card + [
            'description' => $summary,
            'targetaudience' => $audience !== '' ? format_text($audience, FORMAT_PLAIN) : false,
            'action' => $action,
            'pricenote' => $pricenote,
            'privatemessage' => !$action,
            'learners' => $learners
                ? get_string($learners == 1 ? 'learnercount_one' : 'learnercount', 'local_ecousp', $learners)
                : false,
            'updated' => get_string(
                'lastupdated',
                'local_ecousp',
                userdate($this->course->timemodified, get_string('strftimedate', 'langconfig'))
            ),
            'hasprogramme' => !empty($programme),
            'programme' => $programme,
            'modulecount' => get_string('modulecount', 'local_ecousp', count($programme)),
            'hastrainers' => !empty($trainers),
            'trainers' => $trainers,
            'catalogueurl' => (new moodle_url('/local/ecousp/catalogue.php', ['category' => $course->category]))->out(false),
        ];
    }
}
