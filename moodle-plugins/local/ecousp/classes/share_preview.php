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
 * Link preview (Open Graph and Twitter cards) shown when a link to the platform is shared
 * in WhatsApp, Facebook, LinkedIn, X, Teams, Slack, Telegram, mail clients...
 *
 * Every page gets the platform card (title, short description, theme_ecousp/pix/share.jpg).
 * A public course page replaces it with the course title, summary and image.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class share_preview {
    /** @var int Width of the default share image, in pixels. */
    public const IMAGE_WIDTH = 1200;

    /** @var int Height of the default share image, in pixels. */
    public const IMAGE_HEIGHT = 630;

    /** @var int Bump when theme_ecousp/pix/share.jpg changes, so apps fetch the new image. */
    public const IMAGE_REVISION = 1;

    /** @var int Longest description, in characters (Facebook and LinkedIn cut around 200). */
    public const DESCRIPTION_LENGTH = 200;

    /** @var array|null Values set by the current page, see set_page(). */
    protected static $page = null;

    /**
     * Lets the current page describe itself (for instance a course page).
     *
     * @param string $title Plain text title.
     * @param string $description Description, HTML allowed (it is turned into plain text).
     * @param string|null $imageurl Absolute image URL, null for the platform image.
     */
    public static function set_page(string $title, string $description = '', ?string $imageurl = null): void {
        $title = trim(html_entity_decode(strip_tags($title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        self::$page = ['title' => $title, 'description' => $description, 'image' => $imageurl];
    }

    /**
     * Forgets the values of set_page() (used by unit tests).
     */
    public static function reset(): void {
        self::$page = null;
    }

    /**
     * Turns HTML into a short single-line description.
     *
     * @param string $text
     * @return string
     */
    public static function plain(string $text): string {
        // Block tags and line breaks become spaces, so paragraphs don't stick together.
        $text = preg_replace('~<(br|/p|/div|/li|/h[1-6]|/tr)\b[^>]*>~i', ' ', $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        return shorten_text($text, self::DESCRIPTION_LENGTH, false, '…');
    }

    /**
     * URL of the platform share image, always absolute.
     *
     * @return string
     */
    public static function default_image_url(): string {
        global $CFG;
        return $CFG->wwwroot . '/theme/ecousp/pix/share.jpg?v=' . self::IMAGE_REVISION;
    }

    /**
     * Values of the card for the current page.
     *
     * @param \moodle_page $page
     * @return array title, description, image, imagewidth, imageheight, url, sitename, locale, altlocale
     */
    public static function get_data(\moodle_page $page): array {
        global $SITE;
        $sitename = format_string($SITE->fullname, true, ['context' => \context_system::instance(), 'escape' => false]);
        $sitename = trim($sitename) !== '' ? $sitename : 'e-COUSP';
        $default = get_string('share_description', 'local_ecousp');

        $own = self::$page;
        if ($own) {
            $title = $own['title'];
            $description = self::plain($own['description']) ?: $default;
            $image = $own['image'] ?: null;
        } else {
            $title = self::is_home($page) ? '' : self::page_title($page);
            $description = $default;
            $image = null;
        }
        if ($title === '' || $title === $sitename) {
            $title = get_string('share_title', 'local_ecousp', $sitename);
        } else if (!$own) {
            $title .= \moodle_page::TITLE_SEPARATOR . $sitename;
        }

        $lang = current_language();
        return [
            'title' => $title,
            'description' => $description,
            'image' => $image ?? self::default_image_url(),
            'imagewidth' => $image ? null : self::IMAGE_WIDTH,
            'imageheight' => $image ? null : self::IMAGE_HEIGHT,
            'imagealt' => $image ? $title : get_string('share_imagealt', 'local_ecousp'),
            'url' => $page->has_set_url() ? $page->url->out(false) : (new \moodle_url('/'))->out(false),
            'sitename' => $sitename,
            'locale' => strpos($lang, 'en') === 0 ? 'en_GB' : 'fr_FR',
            'altlocale' => strpos($lang, 'en') === 0 ? 'fr_FR' : 'en_GB',
        ];
    }

    /**
     * The <meta> tags for the current page.
     *
     * @param \moodle_page $page
     * @return string
     */
    public static function html(\moodle_page $page): string {
        $d = self::get_data($page);
        $tags = [
            ['name', 'description', $d['description']],
            ['property', 'og:type', 'website'],
            ['property', 'og:site_name', $d['sitename']],
            ['property', 'og:locale', $d['locale']],
            ['property', 'og:locale:alternate', $d['altlocale']],
            ['property', 'og:title', $d['title']],
            ['property', 'og:description', $d['description']],
            ['property', 'og:url', $d['url']],
            ['property', 'og:image', $d['image']],
        ];
        if (strpos($d['image'], 'https://') === 0) {
            $tags[] = ['property', 'og:image:secure_url', $d['image']];
        }
        if ($d['imagewidth']) {
            $tags[] = ['property', 'og:image:type', 'image/jpeg'];
            $tags[] = ['property', 'og:image:width', (string) $d['imagewidth']];
            $tags[] = ['property', 'og:image:height', (string) $d['imageheight']];
        }
        $tags[] = ['property', 'og:image:alt', $d['imagealt']];
        $tags[] = ['name', 'twitter:card', 'summary_large_image'];
        $tags[] = ['name', 'twitter:title', $d['title']];
        $tags[] = ['name', 'twitter:description', $d['description']];
        $tags[] = ['name', 'twitter:image', $d['image']];
        $tags[] = ['name', 'twitter:image:alt', $d['imagealt']];

        $html = '';
        foreach ($tags as [$attr, $key, $value]) {
            $html .= \html_writer::empty_tag('meta', [$attr => $key, 'content' => $value]) . "\n";
        }
        return $html;
    }

    /**
     * Title of the page without the site name that Moodle adds at the end.
     *
     * @param \moodle_page $page
     * @return string
     */
    protected static function page_title(\moodle_page $page): string {
        global $SITE;
        $title = trim(html_entity_decode(strip_tags((string) $page->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        foreach ([$SITE->shortname, $SITE->fullname, 'Moodle'] as $name) {
            $name = format_string($name, true, ['context' => \context_system::instance(), 'escape' => false]);
            $suffix = \moodle_page::TITLE_SEPARATOR . $name;
            $long = \core_text::strlen($title) > \core_text::strlen($suffix);
            if ($name !== '' && $long && substr($title, -strlen($suffix)) === $suffix) {
                return trim(substr($title, 0, -strlen($suffix)));
            }
        }
        return $title;
    }

    /**
     * Whether the page is the home page (its title is the site name, so the card uses the slogan).
     *
     * @param \moodle_page $page
     * @return bool
     */
    protected static function is_home(\moodle_page $page): bool {
        return $page->pagetype === 'site-index' || $page->pagelayout === 'frontpage';
    }
}
