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
 * Tests for the link preview tags.
 *
 * @package    local_ecousp
 * @category   test
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_ecousp\share_preview
 */
final class share_preview_test extends \advanced_testcase {
    #[\Override]
    protected function tearDown(): void {
        share_preview::reset();
        parent::tearDown();
    }

    /**
     * Home page: platform title, slogan and the 1200 x 630 image, with absolute URLs.
     */
    public function test_home_page(): void {
        global $CFG, $SITE;
        $this->resetAfterTest();
        $SITE->fullname = 'e-COUSP';
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url(new \moodle_url('/'));
        $page->set_pagetype('site-index');
        $page->set_title('e-COUSP');

        $html = share_preview::html($page);
        $this->assertStringContainsString('property="og:title" content="' .
            s(get_string('share_title', 'local_ecousp', 'e-COUSP')) . '"', $html);
        $this->assertStringContainsString('property="og:image" content="' . $CFG->wwwroot .
            '/theme/ecousp/pix/share.jpg?v=' . share_preview::IMAGE_REVISION . '"', $html);
        $this->assertStringContainsString('property="og:image:width" content="1200"', $html);
        $this->assertStringContainsString('property="og:image:height" content="630"', $html);
        $this->assertStringContainsString('name="twitter:card" content="summary_large_image"', $html);
        $this->assertStringContainsString('property="og:url" content="' . $CFG->wwwroot . '/"', $html);
        $this->assertStringContainsString('name="description" content="' .
            s(get_string('share_description', 'local_ecousp')) . '"', $html);
        // The image ships with theme_ecousp, which the CI job of this plugin does not install.
        if (is_dir($CFG->dirroot . '/theme/ecousp')) {
            [$width, $height] = getimagesize($CFG->dirroot . '/theme/ecousp/pix/share.jpg');
            $this->assertSame([share_preview::IMAGE_WIDTH, share_preview::IMAGE_HEIGHT], [$width, $height]);
        }
    }

    /**
     * Other pages keep their own title, followed by the site name (once).
     */
    public function test_other_page(): void {
        global $SITE;
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url(new \moodle_url('/local/ecousp/catalogue.php'));
        $page->set_title('Catalogue des formations');

        $data = share_preview::get_data($page);
        $this->assertSame('Catalogue des formations | ' . $SITE->fullname, $data['title']);
        $this->assertStringEndsWith('/local/ecousp/catalogue.php', $data['url']);
    }

    /**
     * A course page gives its title, a short plain text summary and its own image.
     */
    public function test_course_page(): void {
        $this->resetAfterTest();
        $page = new \moodle_page();
        $page->set_context(\context_system::instance());
        $page->set_url(new \moodle_url('/local/ecousp/course.php', ['id' => 5]));
        share_preview::set_page(
            'SIMR &amp; riposte',
            '<p>Surveillance <strong>intégrée</strong> des maladies.</p><p>' . str_repeat('Module. ', 60) . '</p>',
            'https://example.com/pluginfile.php/1/course/overviewfiles/simr.jpg'
        );

        $data = share_preview::get_data($page);
        $this->assertSame('SIMR & riposte', $data['title']);
        $this->assertStringStartsWith('Surveillance intégrée des maladies. Module.', $data['description']);
        $this->assertLessThanOrEqual(share_preview::DESCRIPTION_LENGTH, \core_text::strlen($data['description']));
        $this->assertSame('https://example.com/pluginfile.php/1/course/overviewfiles/simr.jpg', $data['image']);
        $this->assertNull($data['imagewidth']);

        $html = share_preview::html($page);
        $this->assertStringContainsString('content="SIMR &amp; riposte"', $html);
        $this->assertStringContainsString('property="og:image:secure_url"', $html);
        $this->assertStringNotContainsString('og:image:width', $html);
    }
}
