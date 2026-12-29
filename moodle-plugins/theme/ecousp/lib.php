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
 * Theme functions.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/theme/boost/lib.php');

/**
 * Boost's layout definitions, read from its config so they stay in step on upgrades.
 *
 * @return array
 */
function theme_ecousp_boost_layouts(): array {
    global $CFG;
    $THEME = new stdClass();
    require($CFG->dirroot . '/theme/boost/config.php'); // phpcs:ignore moodle.Files.RequireLogin.Missing
    return $THEME->layouts;
}

/**
 * Variables set before Bootstrap and Boost: COUSP colours and fonts, so that Moodle's own
 * pages (administration, editor, quiz, dialogues), which keep Bootstrap, use the same blue.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_ecousp_get_pre_scss($theme): string {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/ecousp/scss/pre.scss');
}

/**
 * Boost's default preset. The e-COUSP styles are written with Tailwind CSS (tailwind/) and
 * compiled into style/ecousp.css, loaded after Boost by $THEME->sheets (config.php).
 *
 * @param theme_config $theme
 * @return string
 */
function theme_ecousp_get_main_scss_content($theme): string {
    global $CFG;
    return file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
}

/**
 * Serves the files of the theme settings (hero photo).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_ecousp_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && $filearea === 'heroimage') {
        $theme = theme_config::load('ecousp');
        return $theme->setting_file_serve('heroimage', $args, $forcedownload, $options);
    }
    send_file_not_found();
}
