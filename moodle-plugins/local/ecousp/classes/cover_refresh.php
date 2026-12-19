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
 * e-COUSP put it there: one of the photos shipped before (known by its SHA-1), or a file
 * named as the importer or the demo script name it. A photo uploaded by a trainer or an
 * administrator is kept.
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
     * Photos that e-COUSP ships, by course: shortname and idnumber => [path, file name it is stored as].
     *
     * @return array[]
     */
    public static function shipped_photos(): array {
        global $CFG;
        $base = $CFG->dirroot . '/local/ecousp';
        $photos = [];
        foreach (glob($base . '/courses/*/course.json') as $json) {
            $data = json_decode(file_get_contents($json), true);
            if (empty($data['image']) || !is_readable(dirname($json) . '/' . $data['image'])) {
                continue;
            }
            $photo = [dirname($json) . '/' . $data['image'], basename($data['image'])];
            foreach (['shortname', 'idnumber'] as $key) {
                if (!empty($data[$key])) {
                    $photos[$key . ':' . $data[$key]] = $photo;
                }
            }
        }
        foreach (glob($base . '/cli/demo-images/*.jpg') as $path) {
            $shortname = basename($path, '.jpg');
            $photos['shortname:' . $shortname] = [$path, strtolower($shortname) . '.jpg'];
        }
        return $photos;
    }

    /**
     * Puts the current shipped photo on every course that still shows a photo e-COUSP shipped.
     *
     * A course photo counts as shipped by e-COUSP when it is one of OLD_PHOTOS, or when it
     * carries the file name that the importer or the demo script gives it (couverture.jpg,
     * demo-xxx.jpg). Any other photo was uploaded by someone and is kept.
     *
     * @param string[]|null $oldphotos SHA-1 of the photos to replace (default: OLD_PHOTOS)
     * @param bool $verbose print one line per course
     * @return int number of courses whose photo was replaced
     */
    public static function run(?array $oldphotos = null, bool $verbose = false): int {
        global $DB;
        $oldphotos = $oldphotos ?? self::OLD_PHOTOS;
        $fs = get_file_storage();
        $photos = self::shipped_photos();

        $replaced = 0;
        foreach ($DB->get_records('course', null, 'id', 'id, shortname, idnumber') as $course) {
            if ($course->id == SITEID) {
                continue;
            }
            $photo = $photos['shortname:' . $course->shortname]
                ?? ($course->idnumber !== '' ? ($photos['idnumber:' . $course->idnumber] ?? null) : null);
            if (!$photo) {
                continue;
            }
            [$path, $filename] = $photo;
            $newhash = sha1_file($path);
            $context = \context_course::instance($course->id);
            $files = $fs->get_area_files($context->id, 'course', 'overviewfiles', 0, 'id', false);
            foreach ($files as $file) {
                $shipped = in_array($file->get_contenthash(), $oldphotos, true)
                    || \core_text::strtolower($file->get_filename()) === \core_text::strtolower($filename);
                if (!$shipped || $file->get_contenthash() === $newhash) {
                    if ($verbose) {
                        mtrace("  {$course->shortname} : photo gardée (" . $file->get_filename() . ')');
                    }
                    continue 2;
                }
            }
            $fs->delete_area_files($context->id, 'course', 'overviewfiles', 0);
            $fs->create_file_from_pathname([
                'contextid' => $context->id,
                'component' => 'course',
                'filearea' => 'overviewfiles',
                'itemid' => 0,
                'filepath' => '/',
                'filename' => $filename,
            ], $path);
            \cache::make('core', 'course_image')->delete($course->id);
            if ($verbose) {
                mtrace("  {$course->shortname} : nouvelle photo");
            }
            $replaced++;
        }
        return $replaced;
    }
}
