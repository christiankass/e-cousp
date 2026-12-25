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
 * Theme configuration: a Boost child with the COUSP identity and home page.
 *
 * @package    theme_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'ecousp';
$THEME->parents = ['boost'];
// e-COUSP styles: style/ecousp.css, compiled with Tailwind CSS from tailwind/ (npm run build:css
// at the repository root). Loaded after Boost, so they win over Bootstrap at equal specificity.
$THEME->sheets = ['ecousp'];
$THEME->editor_sheets = [];
$THEME->usefallback = true;
$THEME->scss = function ($theme) {
    return theme_ecousp_get_main_scss_content($theme);
};
$THEME->prescsscallback = 'theme_ecousp_get_pre_scss';
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->haseditswitch = true;
$THEME->usescourseindex = true;
$THEME->activityheaderconfig = ['notitle' => true];
// The "Mon espace" page of local_ecousp replaces the dashboard and "My courses" in the main menu.
$THEME->removedprimarynavitems = ['myhome', 'courses'];

// Same layouts as Boost, with our own site home.
$THEME->layouts = theme_ecousp_boost_layouts();
$THEME->layouts['frontpage']['file'] = 'frontpage.php';
