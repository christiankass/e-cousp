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

/**
 * Catalogue of published courses with search and filters.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// Public page: the catalogue is open to visitors unless the site forces login (checked below).
require_once(__DIR__ . '/../../config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing

use local_ecousp\catalogue;

$filters = [
    'q' => optional_param('q', '', PARAM_TEXT),
    'category' => optional_param('category', 0, PARAM_INT),
    'language' => optional_param('language', '', PARAM_ALPHA),
    'difficulty' => optional_param('difficulty', '', PARAM_ALPHA),
    'accesstype' => optional_param('accesstype', '', PARAM_ALPHA),
    'modality' => optional_param('modality', '', PARAM_ALPHA),
];

$url = new moodle_url('/local/ecousp/catalogue.php', array_filter($filters));
$PAGE->set_url($url);
$PAGE->set_context(context_system::instance());
$PAGE->set_pagelayout('standard');
$PAGE->set_primary_active_tab('local_ecousp_catalogue');
$PAGE->add_body_class('mediumwidth');
$PAGE->add_body_class('ecousp-wide');
$PAGE->set_title(get_string('catalogue', 'local_ecousp'));
$PAGE->set_heading(get_string('catalogue', 'local_ecousp'));

if (!empty($CFG->forcelogin)) {
    require_login();
}

$any = get_string('any', 'local_ecousp');
$select = function (string $name, string $label, array $options) use ($filters, $any): array {
    $items = [['value' => '', 'label' => $any, 'selected' => $filters[$name] === '' || $filters[$name] === 0]];
    foreach ($options as $value => $text) {
        $items[] = ['value' => $value, 'label' => $text, 'selected' => (string) $filters[$name] === (string) $value];
    }
    return ['name' => $name, 'label' => $label, 'options' => $items];
};
$fromstrings = function (string $field, array $values): array {
    $out = [];
    foreach ($values as $value) {
        $out[$value] = get_string($field . '_' . $value, 'local_ecousp');
    }
    return $out;
};

$themes = [];
foreach (catalogue::get_themes() as $theme) {
    $themes[$theme['id']] = $theme['name'] . ' (' . $theme['count'] . ')';
}

$courses = array_map([catalogue::class, 'export_card'], catalogue::search($filters));
$context = [
    'actionurl' => (new moodle_url('/local/ecousp/catalogue.php'))->out(false),
    'q' => $filters['q'],
    'filters' => [
        $select('category', get_string('theme', 'local_ecousp'), $themes),
        $select('language', get_string('language'), $fromstrings('languages', ['fr', 'en'])),
        $select(
            'difficulty',
            get_string('difficulty', 'local_ecousp'),
            $fromstrings('difficulty', catalogue::OPTIONS['difficulty'])
        ),
        $select('modality', get_string('modality', 'local_ecousp'), $fromstrings('modality', catalogue::OPTIONS['modality'])),
        $select(
            'accesstype',
            get_string('accesstype', 'local_ecousp'),
            $fromstrings('accesstype', catalogue::PUBLIC_ACCESS)
        ),
    ],
    'courses' => $courses,
    'count' => count($courses),
    'hascourses' => !empty($courses),
    'hasfilters' => (bool) array_filter($filters),
    'reseturl' => (new moodle_url('/local/ecousp/catalogue.php'))->out(false),
];

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_ecousp/catalogue', $context);
echo $OUTPUT->footer();
