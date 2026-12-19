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
 * Replaces the course photos that e-COUSP shipped earlier by the current ones.
 *
 * The importer and the demo script only add a photo to a course that has none, so a
 * course created with an old photo keeps it. This class swaps a course photo only when
 * it is byte for byte one of the photos e-COUSP shipped before (known by its SHA-1):
 * a photo uploaded by a trainer or an administrator is never touched.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class cover_refresh {
    /** @var string[] SHA-1 of the course photos shipped before December 2026, which did not show health work. */
    public const OLD_PHOTOS = [
        'dcc63978cc9a25e13dee80f5027da45738f53a32', // Office of the FDA emergency centre (SGI).
        '4a71162fb2c205bafb90ce8eaa14dd336248cc58', // Office of the FDA emergency centre (RSI, ACT).
        'c23476b4d1af175abc13f248f376b5f20927df00', // Women sitting in a village (SIMR).
        '91b7a49a5c4bd13203f8b3f025d1218abc27d7df', // Washing clothes in the Congo River (CHOL).
        'f6719b5bbb668f25cd017c24cdb04e171aff884f', // Soldiers being vaccinated (FHV, EBO).
        '477d56d5c562a41cb0553d83db0b7989c3b2867c', // Radio studio (CREC, RUM).
        '4e1dac3eafd20258a4c08d8e36734940dd54ef6b', // Man at a computer (DHIS2).
        '575ec16cc26b144c2e5a8bc5fa2ec19a41861153', // Soldiers unloading a truck (LOG).
    ];

    /**
     * Current photo shipped for a course, or null when e-COUSP ships none for it.
     *
     * @param string $shortname
     * @return string|null absolute path
     */
    public static function shipped_photo(string $shortname): ?string {
        global $CFG;
        $base = $CFG->dirroot . '/local/ecousp';
        if (preg_match('/^[A-Za-z0-9-]+$/', $shortname)) {
            $candidates = [
                $base . '/cli/demo-images/' . $shortname . '.jpg',
                $base . '/courses/' . strtolower($shortname) . '/couverture.jpg',
            ];
            foreach ($candidates as $path) {
                if (is_readable($path)) {
                    return $path;
                }
            }
        }
        return null;
    }

    /**
     * Replaces every old shipped photo still used as a course image.
     *
     * @param string[]|null $oldphotos SHA-1 of the photos to replace (default: OLD_PHOTOS)
     * @return int number of courses whose photo was replaced
     */
    public static function run(?array $oldphotos = null): int {
        global $DB;
        $oldphotos = $oldphotos ?? self::OLD_PHOTOS;
        $fs = get_file_storage();
        [$insql, $params] = $DB->get_in_or_equal($oldphotos, SQL_PARAMS_NAMED, 'oldphoto');
        $sql = "SELECT f.id, f.contextid, f.filename, ctx.instanceid AS courseid
                  FROM {files} f
                  JOIN {context} ctx ON ctx.id = f.contextid AND ctx.contextlevel = :level
                 WHERE f.component = 'course' AND f.filearea = 'overviewfiles'
                   AND f.filename <> '.' AND f.contenthash $insql";
        $rows = $DB->get_records_sql($sql, ['level' => CONTEXT_COURSE] + $params);

        $replaced = 0;
        foreach ($rows as $row) {
            $shortname = $DB->get_field('course', 'shortname', ['id' => $row->courseid]);
            $path = $shortname ? self::shipped_photo($shortname) : null;
            if (!$path || in_array(sha1_file($path), $oldphotos, true)) {
                continue;
            }
            $fs->get_file_by_id($row->id)->delete();
            $fs->create_file_from_pathname([
                'contextid' => $row->contextid,
                'component' => 'course',
                'filearea' => 'overviewfiles',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $row->filename,
            ], $path);
            \cache::make('core', 'course_image')->delete($row->courseid);
            $replaced++;
        }
        return $replaced;
    }
}
