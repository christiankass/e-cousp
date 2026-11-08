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

namespace theme_ecousp\output;

use local_ecousp\catalogue;
use moodle_url;
use renderable;
use renderer_base;
use templatable;

/**
 * Site home of e-COUSP: search, key figures, themes and featured courses.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class home implements renderable, templatable {
    /** @var int Number of themes shown. */
    public const MAX_THEMES = 8;

    /** @var int Number of courses in a row. */
    public const ROW_SIZE = 8;

    /** @var int Number of theme rows under the latest courses. */
    public const MAX_ROWS = 4;

    /**
     * Data for theme_ecousp/home.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $DB;
        $courses = catalogue::search();
        $themes = [];
        foreach (array_slice(catalogue::get_themes(), 0, self::MAX_THEMES) as $theme) {
            $theme['url'] = (new moodle_url('/local/ecousp/catalogue.php', ['category' => $theme['id']]))->out(false);
            $theme['countlabel'] = get_string('coursecount', 'local_ecousp', $theme['count']);
            $themes[] = $theme;
        }
        $cards = [];
        foreach ($courses as $course) {
            $cards[$course->id] = catalogue::export_card($course);
        }
        $rows = [];
        $mine = $this->my_courses();
        if ($mine) {
            $rows[] = [
                'title' => get_string('continuelearning', 'theme_ecousp'),
                'url' => (new moodle_url('/my/courses.php'))->out(false),
                'courses' => $mine,
            ];
        }
        if ($cards) {
            $rows[] = [
                'title' => get_string('featured', 'theme_ecousp'),
                'url' => (new moodle_url('/local/ecousp/catalogue.php'))->out(false),
                'courses' => array_values(array_slice($cards, 0, self::ROW_SIZE)),
            ];
        }
        foreach (array_slice($themes, 0, self::MAX_ROWS) as $theme) {
            $incategory = array_filter($courses, fn($course) => (int) $course->category === (int) $theme['id']);
            $ids = array_slice(array_column($incategory, 'id'), 0, self::ROW_SIZE);
            $rows[] = [
                'title' => $theme['name'],
                'url' => $theme['url'],
                'courses' => array_map(fn($id) => $cards[$id], $ids),
            ];
        }
        return [
            'catalogueurl' => (new moodle_url('/local/ecousp/catalogue.php'))->out(false),
            'loginurl' => isloggedin() && !isguestuser() ? false : (new moodle_url('/login/index.php'))->out(false),
            'stats' => [
                ['value' => count($courses), 'label' => get_string('stat_courses', 'theme_ecousp')],
                ['value' => $DB->count_records('local_ecousp_province'), 'label' => get_string('stat_provinces', 'theme_ecousp')],
                ['value' => 'FR · EN', 'label' => get_string('stat_languages', 'theme_ecousp')],
                ['value' => '24/7', 'label' => get_string('stat_access', 'theme_ecousp')],
            ],
            'hasthemes' => !empty($themes),
            'themes' => $themes,
            'hasrows' => !empty($rows),
            'rows' => $rows,
        ];
    }

    /**
     * Cards of the courses the current user follows, with their progress, most recently accessed first.
     *
     * @return array[]
     */
    protected function my_courses(): array {
        global $USER;
        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $cards = [];
        $courses = enrol_get_my_courses(['summary', 'summaryformat'], 'ul.timeaccess DESC, c.sortorder ASC', self::ROW_SIZE);
        foreach ($courses as $course) {
            $listed = catalogue::get_listed($course->id);
            $card = $listed ? catalogue::export_card($listed) : [
                'id' => $course->id,
                'title' => format_string($course->fullname),
                'cover' => catalogue::cover_style((int) $course->category),
                'image' => false,
                'badges' => [],
            ];
            $card['url'] = (new moodle_url('/course/view.php', ['id' => $course->id]))->out(false);
            $card['isnew'] = false;
            $progress = \core_completion\progress::get_course_progress_percentage($course, $USER->id);
            $card['progress'] = $progress === null ? false : (int) round($progress);
            $card['hasprogress'] = $progress !== null;
            $cards[] = $card;
        }
        return $cards;
    }
}
