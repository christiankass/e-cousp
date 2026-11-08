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

    /** @var int Number of featured courses. */
    public const MAX_FEATURED = 3;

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
        $featured = array_map([catalogue::class, 'export_card'], array_slice($courses, 0, self::MAX_FEATURED));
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
            'hasfeatured' => !empty($featured),
            'featured' => $featured,
        ];
    }
}
