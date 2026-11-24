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
 * Public catalogue of published courses (cahier des charges, section 5).
 *
 * A course appears once the validation workflow has published it. Free, paid
 * and mixed courses are listed for everyone; private courses only for the
 * users enrolled in them.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalogue {
    /** @var string[] Access types listed for every visitor. */
    public const PUBLIC_ACCESS = ['free', 'paid', 'mixed'];

    /** @var string[] Allowed values of each catalogue field, in display order. */
    public const OPTIONS = [
        'modality' => ['online', 'virtualclass', 'blended', 'inperson'],
        'difficulty' => ['beginner', 'intermediate', 'advanced'],
        'languages' => ['fr', 'en', 'fr,en'],
        'accesstype' => ['free', 'paid', 'private', 'mixed'],
        'confidentiality' => ['public', 'internal', 'restricted'],
    ];

    /**
     * Published courses the user may see in the catalogue, matching the filters.
     *
     * @param array $filters Keys: q (text), courseid (int), category (int), language (fr|en), difficulty, accesstype, modality.
     * @param int|null $userid Defaults to the current user.
     * @param int $limit 0 means no limit.
     * @return \stdClass[] Course records joined with their catalogue metadata.
     */
    public static function search(array $filters = [], ?int $userid = null, int $limit = 0): array {
        global $DB, $USER;
        $userid = $userid ?? (int) $USER->id;

        [$publicsql, $params] = $DB->get_in_or_equal(self::PUBLIC_ACCESS, SQL_PARAMS_NAMED, 'acc');
        $visibility = "m.accesstype $publicsql";
        $enrolled = $userid && !isguestuser($userid) ? array_keys(enrol_get_all_users_courses($userid, true, 'id')) : [];
        if ($enrolled) {
            [$enrolsql, $enrolparams] = $DB->get_in_or_equal($enrolled, SQL_PARAMS_NAMED, 'enr');
            $visibility = "($visibility OR c.id $enrolsql)";
            $params += $enrolparams;
        }

        $where = ["m.state = :published", 'c.visible = 1', $visibility];
        $params['published'] = workflow::STATE_PUBLISHED;

        $q = trim($filters['q'] ?? '');
        if ($q !== '') {
            $where[] = '(' . $DB->sql_like('c.fullname', ':q1', false, false) . ' OR '
                . $DB->sql_like('c.summary', ':q2', false, false) . ')';
            $params['q1'] = $params['q2'] = '%' . $DB->sql_like_escape($q) . '%';
        }
        if (!empty($filters['courseid'])) {
            $where[] = 'c.id = :courseid';
            $params['courseid'] = (int) $filters['courseid'];
        }
        if (!empty($filters['category'])) {
            $where[] = 'c.category = :category';
            $params['category'] = (int) $filters['category'];
        }
        if (!empty($filters['language']) && in_array($filters['language'], ['fr', 'en'], true)) {
            $where[] = $DB->sql_like('m.languages', ':language');
            $params['language'] = '%' . $filters['language'] . '%';
        }
        foreach (['difficulty', 'accesstype', 'modality'] as $field) {
            if (!empty($filters[$field]) && in_array($filters[$field], self::OPTIONS[$field], true)) {
                $where[] = "m.$field = :$field";
                $params[$field] = $filters[$field];
            }
        }

        $sql = "SELECT c.id, c.fullname, c.shortname, c.summary, c.summaryformat, c.category,
                       m.modality, m.difficulty, m.durationminutes, m.languages, m.accesstype, m.targetaudience,
                       m.timemodified
                  FROM {course} c
                  JOIN {local_ecousp_course_meta} m ON m.courseid = c.id
                 WHERE " . implode(' AND ', $where) . "
              ORDER BY m.timemodified DESC, c.id DESC";
        return array_values($DB->get_records_sql($sql, $params, 0, $limit));
    }

    /**
     * A course as listed in the catalogue for this user, or null when it is not listed.
     *
     * @param int $courseid
     * @param int|null $userid Defaults to the current user.
     * @return \stdClass|null
     */
    public static function get_listed(int $courseid, ?int $userid = null): ?\stdClass {
        return self::search(['courseid' => $courseid], $userid)[0] ?? null;
    }

    /**
     * Course categories used as catalogue themes, with their number of listed courses.
     *
     * @param int|null $userid Defaults to the current user.
     * @return array[] Each with id, name and count, categories without listed courses left out.
     */
    public static function get_themes(?int $userid = null): array {
        $counts = [];
        foreach (self::search([], $userid) as $course) {
            $counts[$course->category] = ($counts[$course->category] ?? 0) + 1;
        }
        $themes = [];
        foreach (\core_course_category::get_all() as $category) {
            if (!empty($counts[$category->id]) && $category->is_uservisible()) {
                $themes[] = [
                    'id' => $category->id,
                    'name' => $category->get_formatted_name(),
                    'count' => $counts[$category->id],
                ];
            }
        }
        return $themes;
    }

    /**
     * Template data of a course card.
     *
     * @param \stdClass $course A record returned by {@see search()}.
     * @return array
     */
    public static function export_card(\stdClass $course): array {
        $context = \context_course::instance($course->id);
        $image = self::course_image_url($context);
        $summary = content_to_text(format_text($course->summary, $course->summaryformat, ['context' => $context]), FORMAT_HTML);
        $badges = [
            ['text' => get_string('accesstype_' . $course->accesstype, 'local_ecousp'), 'kind' => $course->accesstype],
        ];
        $price = in_array($course->accesstype, pricing::PAID_ACCESS, true) ? pricing::get_price_label((int) $course->id) : null;
        if ($price !== null && $course->accesstype === 'paid') {
            // The price says more than the word "Paid".
            $badges[0]['text'] = $price;
        } else if ($price !== null) {
            $badges[] = ['text' => $price, 'kind' => 'paid'];
        }
        if ($course->languages) {
            $badges[] = ['text' => get_string('languages_' . str_replace(',', '', $course->languages), 'local_ecousp'),
                'kind' => 'neutral'];
        }
        if ($course->modality) {
            $badges[] = ['text' => get_string('modality_' . $course->modality, 'local_ecousp'), 'kind' => 'neutral'];
        }
        $meta = [];
        if ($course->difficulty) {
            $meta[] = get_string('difficulty_' . $course->difficulty, 'local_ecousp');
        }
        if ($course->durationminutes) {
            $meta[] = format_time($course->durationminutes * MINSECS);
        }
        $category = \core_course_category::get($course->category, IGNORE_MISSING, true);
        $title = format_string($course->fullname, true, ['context' => $context]);
        return [
            'id' => $course->id,
            'title' => $title,
            'theme' => $category ? $category->get_formatted_name() : '',
            'summary' => \core_text::strlen($summary) > 160 ? \core_text::substr($summary, 0, 157) . '…' : $summary,
            'url' => (new \moodle_url('/local/ecousp/course.php', ['id' => $course->id]))->out(false),
            'image' => $image ?: false,
            'cover' => self::cover_style((int) $course->category),
            'isnew' => !empty($course->timemodified) && $course->timemodified > time() - 30 * DAYSECS,
            'badges' => $badges,
            'meta' => implode(' · ', $meta),
            'price' => $price ?? false,
        ];
    }

    /**
     * URL of the course image, or false when the course has none.
     *
     * The URL carries the file's modification time, so a new or replaced image
     * is never hidden by a copy (or an error) kept in the browser cache.
     *
     * @param \context_course $context Course context.
     * @return string|false
     */
    public static function course_image_url(\context_course $context) {
        $files = get_file_storage()->get_area_files($context->id, 'course', 'overviewfiles', 0, 'filename', false);
        foreach ($files as $file) {
            if (file_mimetype_in_typegroup($file->get_mimetype(), 'web_image')) {
                $url = \moodle_url::make_pluginfile_url(
                    $context->id,
                    'course',
                    'overviewfiles',
                    null,
                    $file->get_filepath(),
                    $file->get_filename()
                );
                $url->param('rev', $file->get_timemodified());
                return $url->out(false);
            }
        }
        return false;
    }

    /** @var int Number of generated cover styles, see theme_ecousp scss. */
    public const COVER_STYLES = 6;

    /**
     * Generated cover used when a course has no image: one colour per theme.
     *
     * @param int $categoryid
     * @return int Style number, from 1 to COVER_STYLES.
     */
    public static function cover_style(int $categoryid): int {
        return ($categoryid % self::COVER_STYLES) + 1;
    }
}
