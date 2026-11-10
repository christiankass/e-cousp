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
 * Tests for the course catalogue.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\catalogue
 */
final class catalogue_test extends \advanced_testcase {
    /**
     * Create a course, give it catalogue metadata and optionally publish it.
     *
     * @param array $meta
     * @param bool $publish
     * @param array $course
     * @return \stdClass
     */
    private function make_course(array $meta, bool $publish = true, array $course = []): \stdClass {
        $course = $this->getDataGenerator()->create_course($course + ['summary' => 'Résumé de test']);
        review_manager::update_meta($course->id, $meta);
        if ($publish) {
            foreach (['submit', 'acceptreview', 'validate', 'approve', 'publish'] as $action) {
                review_manager::apply($course->id, $action);
            }
        }
        return $course;
    }

    /**
     * Drafts and private courses stay out of the public catalogue; enrolled users see their private courses.
     */
    public function test_visibility(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $free = $this->make_course(['accesstype' => 'free']);
        $private = $this->make_course(['accesstype' => 'private']);
        $this->make_course(['accesstype' => 'free'], false);

        $user = $this->getDataGenerator()->create_user();
        $this->assertSame([(int) $free->id], array_map('intval', array_column(catalogue::search([], $user->id), 'id')));

        $this->getDataGenerator()->enrol_user($user->id, $private->id);
        $ids = array_map('intval', array_column(catalogue::search([], $user->id), 'id'));
        sort($ids);
        $this->assertSame([(int) $free->id, (int) $private->id], $ids);
    }

    /**
     * Filters narrow the results, and unknown filter values are ignored.
     */
    public function test_filters(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category();
        $a = $this->make_course(['accesstype' => 'free', 'languages' => 'fr,en', 'difficulty' => 'beginner',
            'modality' => 'online'], true, ['fullname' => 'Surveillance intégrée', 'category' => $category->id]);
        $b = $this->make_course(['accesstype' => 'paid', 'languages' => 'fr', 'difficulty' => 'advanced',
            'modality' => 'blended'], true, ['fullname' => 'Gestion des incidents']);

        $ids = fn(array $filters) => array_map('intval', array_column(catalogue::search($filters, 0), 'id'));
        $this->assertSame([(int) $a->id], $ids(['language' => 'en']));
        $this->assertSame([(int) $b->id], $ids(['difficulty' => 'advanced']));
        $this->assertSame([(int) $b->id], $ids(['accesstype' => 'paid']));
        $this->assertSame([(int) $a->id], $ids(['modality' => 'online']));
        $this->assertSame([(int) $a->id], $ids(['category' => $category->id]));
        $this->assertSame([(int) $b->id], $ids(['q' => 'incidents']));
        $this->assertCount(2, $ids(['difficulty' => 'nonsense']));
        $this->assertCount(1, catalogue::search([], 0, 1));
    }

    /**
     * Themes count listed courses, and cards carry translated badges.
     */
    public function test_themes_and_card(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $category = $this->getDataGenerator()->create_category(['name' => 'Surveillance']);
        $this->make_course(['accesstype' => 'free', 'languages' => 'fr,en', 'difficulty' => 'beginner',
            'durationminutes' => 90], true, ['category' => $category->id]);

        $themes = catalogue::get_themes(0);
        $this->assertCount(1, $themes);
        $this->assertSame('Surveillance', $themes[0]['name']);
        $this->assertSame(1, $themes[0]['count']);

        $card = catalogue::export_card(catalogue::search([], 0)[0]);
        $this->assertSame('free', $card['badges'][0]['kind']);
        $this->assertSame(get_string('languages_fren', 'local_ecousp'), $card['badges'][1]['text']);
        $this->assertStringContainsString(get_string('difficulty_beginner', 'local_ecousp'), $card['meta']);
        $this->assertStringContainsString('local/ecousp/course.php', $card['url']);
        $this->assertSame('Surveillance', $card['theme']);
        $this->assertSame(catalogue::cover_style((int) $category->id), $card['cover']);
    }

    /**
     * Only known metadata fields are written.
     */
    public function test_update_meta(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        review_manager::update_meta($course->id, ['difficulty' => 'advanced', 'state' => 'published', 'targetaudience' => 'COUSP']);
        $meta = review_manager::get_meta($course->id);
        $this->assertSame('advanced', $meta->difficulty);
        $this->assertSame('COUSP', $meta->targetaudience);
        $this->assertSame(workflow::STATE_DRAFT, $meta->state);
    }

    /**
     * Course image URL: false without an image, versioned pluginfile URL with one.
     */
    public function test_course_image_url(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $this->assertFalse(catalogue::course_image_url($context));

        get_file_storage()->create_file_from_pathname([
            'contextid' => $context->id, 'component' => 'course', 'filearea' => 'overviewfiles',
            'itemid' => 0, 'filepath' => '/', 'filename' => 'cover.jpg', 'timemodified' => 1234567890,
        ], __DIR__ . '/../cli/demo-images/DEMO-SGI.jpg');
        $url = catalogue::course_image_url($context);
        $this->assertStringContainsString("/pluginfile.php/{$context->id}/course/overviewfiles/cover.jpg", $url);
        $this->assertStringEndsWith('?rev=1234567890', $url);
    }
}
