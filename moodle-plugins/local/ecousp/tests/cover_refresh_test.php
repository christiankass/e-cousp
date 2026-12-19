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
 * Tests for the replacement of the old shipped course photos.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\cover_refresh
 */
final class cover_refresh_test extends \advanced_testcase {
    /**
     * Gives a course an image with the given content.
     *
     * @param \stdClass $course
     * @param string $content
     * @param string $filename
     */
    protected function set_image(\stdClass $course, string $content, string $filename = 'couverture.jpg'): void {
        get_file_storage()->create_file_from_string([
            'contextid' => \context_course::instance($course->id)->id,
            'component' => 'course',
            'filearea' => 'overviewfiles',
            'itemid' => 0,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * Content hash of the course image, or null.
     *
     * @param \stdClass $course
     * @return string|null
     */
    protected function image_hash(\stdClass $course): ?string {
        $contextid = \context_course::instance($course->id)->id;
        $files = get_file_storage()->get_area_files($contextid, 'course', 'overviewfiles', 0, 'id', false);
        return $files ? reset($files)->get_contenthash() : null;
    }

    public function test_every_course_has_a_new_photo(): void {
        global $CFG;
        $this->resetAfterTest();
        foreach (glob($CFG->dirroot . '/local/ecousp/courses/*/couverture.jpg') as $path) {
            $this->assertNotContains(sha1_file($path), cover_refresh::OLD_PHOTOS, $path);
        }
        foreach (glob($CFG->dirroot . '/local/ecousp/cli/demo-images/*.jpg') as $path) {
            $this->assertNotContains(sha1_file($path), cover_refresh::OLD_PHOTOS, $path);
        }
    }

    public function test_only_old_shipped_photos_are_replaced(): void {
        global $CFG;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $old = sha1('old shipped photo');

        $shipped = $gen->create_course(['shortname' => 'COUSP-SGI-101']);
        $this->set_image($shipped, 'old shipped photo');
        $demo = $gen->create_course(['shortname' => 'DEMO-LOG']);
        $this->set_image($demo, 'old shipped photo');
        $own = $gen->create_course(['shortname' => 'COUSP-CHOL-201']);
        $this->set_image($own, 'photo uploaded by a trainer', 'ma-photo.jpg');
        $other = $gen->create_course(['shortname' => 'FORM-AUTRE']);
        $this->set_image($other, 'old shipped photo');

        $this->assertSame(2, cover_refresh::run([$old]));

        $base = $CFG->dirroot . '/local/ecousp';
        $this->assertSame(sha1_file($base . '/courses/cousp-sgi-101/couverture.jpg'), $this->image_hash($shipped));
        $this->assertSame(sha1_file($base . '/cli/demo-images/DEMO-LOG.jpg'), $this->image_hash($demo));
        $this->assertSame(sha1('photo uploaded by a trainer'), $this->image_hash($own));
        $this->assertSame($old, $this->image_hash($other));

        // A second run changes nothing.
        $this->assertSame(0, cover_refresh::run([$old]));
    }

    public function test_photos_named_by_the_importer_are_replaced(): void {
        global $CFG;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();

        // Imported course whose old photo is not byte for byte the shipped one.
        $imported = $gen->create_course(['shortname' => 'COUSP-RSI-101']);
        $this->set_image($imported, 'old photo with other bytes');
        // Course found by its idnumber only.
        $byid = $gen->create_course(['shortname' => 'RSI-COPIE', 'idnumber' => 'ecousp-sgi-101']);
        $this->set_image($byid, 'old photo with other bytes');
        // Photo uploaded by a trainer, with its own file name.
        $own = $gen->create_course(['shortname' => 'COUSP-FHV-201']);
        $this->set_image($own, 'photo uploaded by a trainer', 'ma-photo.jpg');

        $this->assertSame(2, cover_refresh::run([]));

        $base = $CFG->dirroot . '/local/ecousp/courses';
        $this->assertSame(sha1_file($base . '/cousp-rsi-101/couverture.jpg'), $this->image_hash($imported));
        $this->assertSame(sha1_file($base . '/cousp-sgi-101/couverture.jpg'), $this->image_hash($byid));
        $this->assertSame(sha1('photo uploaded by a trainer'), $this->image_hash($own));
        $this->assertSame(0, cover_refresh::run([]));
    }
}
