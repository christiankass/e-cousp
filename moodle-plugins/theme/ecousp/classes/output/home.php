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
 * Site home of e-COUSP: hero, key figures, partners, the learner's courses and the courses by theme.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class home implements renderable, templatable {
    /** @var int Number of theme tabs above the courses. */
    public const MAX_THEMES = 6;

    /** @var int Number of courses shown at once in a block. */
    public const ROW_SIZE = 8;

    /** @var int Number of courses loaded for the theme tabs. */
    public const MAX_COURSES = 48;

    /**
     * Data for theme_ecousp/home.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        global $CFG;
        require_once($CFG->libdir . '/authlib.php');
        $listed = catalogue::search();
        $courses = array_slice($listed, 0, self::MAX_COURSES);
        $allthemes = catalogue::get_themes();
        $themes = [];
        foreach (array_slice($allthemes, 0, self::MAX_THEMES) as $theme) {
            $themes[] = [
                'name' => $theme['name'],
                'url' => (new moodle_url('/local/ecousp/catalogue.php', ['category' => $theme['id']]))->out(false),
            ];
        }
        $cards = [];
        foreach ($courses as $index => $course) {
            $card = catalogue::export_card($course);
            $card['hidden'] = $index >= self::ROW_SIZE;
            $cards[] = $card;
        }
        $loggedin = isloggedin() && !isguestuser();
        $mine = $this->my_courses();
        $catalogueurl = (new moodle_url('/local/ecousp/catalogue.php'))->out(false);
        $signupurl = !$loggedin && signup_is_enabled() ? (new moodle_url('/login/signup.php'))->out(false) : false;
        $heroimage = \theme_config::load('ecousp')->setting_file_url('heroimage', 'heroimage');
        $partnerlines = explode("\n", (string) get_config('theme_ecousp', 'partners'));
        $partners = array_values(array_filter(array_map('trim', $partnerlines)));
        return [
            'catalogueurl' => $catalogueurl,
            'loginurl' => $loggedin ? false : (new moodle_url('/login/index.php'))->out(false),
            'signupurl' => $signupurl,
            'mycoursesurl' => $loggedin ? (new moodle_url('/local/ecousp/espace.php'))->out(false) : false,
            'heroimage' => $heroimage ? $heroimage->out(false) : $output->image_url('hero', 'theme_ecousp')->out(false),
            'heroalt' => $heroimage ? '' : get_string('heroimage_alt', 'theme_ecousp'),
            'stats' => [
                ['value' => count($listed), 'label' => get_string('stat_courses', 'theme_ecousp')],
                ['value' => count($allthemes), 'label' => get_string('stat_themes', 'theme_ecousp')],
                ['value' => 'FR · EN', 'label' => get_string('stat_languages', 'theme_ecousp')],
            ],
            'haspartners' => !empty($partners),
            'partners' => array_map(fn($name) => ['name' => format_string($name)], $partners),
            'hasmine' => !empty($mine),
            'mine' => $mine,
            'hasthemes' => count($themes) > 1,
            'themes' => $themes,
            'hascourses' => !empty($cards),
            'courses' => $cards,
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
        $courses = enrol_get_my_courses(['summary', 'summaryformat'], 'ul.timeaccess DESC, c.sortorder ASC', 4);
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
