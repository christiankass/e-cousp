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
 * COUSP user profile fields: province, organisation and service.
 *
 * They are standard Moodle custom profile fields, so they show on the sign-up
 * and profile forms, in bulk user upload and in the user privacy export.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class profile {
    /** @var string Short name of the province field. */
    public const FIELD_PROVINCE = 'ecouspprovince';

    /** @var string First choice of the province menu: outside the DRC or not given. */
    public const PROVINCE_NONE = '—';

    /** @var string Short name of the organisation field. */
    public const FIELD_ORGANISATION = 'ecousporganisation';

    /** @var string Short name of the service field. */
    public const FIELD_SERVICE = 'ecouspservice';

    /** @var string User preference: province of a provincial coordinator, set on behalf of an administrator. */
    public const PREF_COORDINATOR_PROVINCE = 'local_ecousp_coordinatorprovince';

    /**
     * Create the "COUSP" profile category and its fields if missing.
     */
    public static function create_fields(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        require_once($CFG->dirroot . '/user/profile/definelib.php');

        $categoryname = get_string('profilecategory', 'local_ecousp');
        $category = $DB->get_record('user_info_category', ['name' => $categoryname]);
        if (!$category) {
            $category = (object) ['name' => $categoryname];
            profile_save_category($category);
        }

        $fields = [
            self::FIELD_PROVINCE => [
                'datatype' => 'menu',
                // Optional: the platform also serves learners outside the DRC.
                'required' => 0,
                'param1' => self::province_options(),
            ],
            self::FIELD_ORGANISATION => [
                'datatype' => 'text',
                'required' => 0,
                // Asked in the profile, not at sign-up: the sign-up form stays short.
                'signup' => 0,
                'param1' => 30,
                'param2' => 255,
            ],
            self::FIELD_SERVICE => [
                'datatype' => 'text',
                'required' => 0,
                'signup' => 0,
                'param1' => 30,
                'param2' => 255,
            ],
        ];
        foreach ($fields as $shortname => $settings) {
            if ($DB->record_exists('user_info_field', ['shortname' => $shortname])) {
                continue;
            }
            $field = (object) array_merge([
                'shortname' => $shortname,
                'name' => get_string('field_' . $shortname, 'local_ecousp'),
                'description' => ['text' => get_string('field_' . $shortname . '_desc', 'local_ecousp'), 'format' => FORMAT_HTML],
                'categoryid' => $category->id,
                'locked' => 0,
                'visible' => PROFILE_VISIBLE_ALL,
                'forceunique' => 0,
                'signup' => 0,
                'defaultdata' => '',
                'defaultdataformat' => FORMAT_HTML,
                'param3' => 0,
                'param4' => '',
                'param5' => '',
            ], $settings);
            profile_save_field($field, []);
        }
    }

    /**
     * Options of the province menu: a "none" choice first, then the 26 provinces.
     *
     * Moodle selects the first option of an optional menu by default: without the
     * "none" choice, every account created without touching the menu was put in Kinshasa.
     *
     * @return string
     */
    public static function province_options(): string {
        return implode("\n", array_merge([self::PROVINCE_NONE], array_values(setup::PROVINCES)));
    }

    /**
     * Keep the COUSP fields off the sign-up form: they are asked in the profile.
     */
    public static function shorten_signup(): void {
        global $DB;
        foreach ([self::FIELD_ORGANISATION, self::FIELD_SERVICE, self::FIELD_PROVINCE] as $shortname) {
            $DB->set_field('user_info_field', 'signup', 0, ['shortname' => $shortname]);
        }
    }

    /**
     * Add the "none" choice at the top of the province menu of existing sites.
     */
    public static function add_province_none_option(): void {
        global $DB;
        $DB->set_field('user_info_field', 'param1', self::province_options(), ['shortname' => self::FIELD_PROVINCE]);
    }

    /**
     * Make the province optional on sites that installed 0.5.0 when it was required.
     */
    public static function make_province_optional(): void {
        global $DB;
        $DB->set_field('user_info_field', 'required', 0, ['shortname' => self::FIELD_PROVINCE]);
        $DB->set_field(
            'user_info_field',
            'description',
            get_string('field_ecouspprovince_desc', 'local_ecousp'),
            ['shortname' => self::FIELD_PROVINCE]
        );
    }

    /**
     * Id of the province profile field, or 0 when it does not exist.
     *
     * @return int
     */
    public static function province_fieldid(): int {
        global $DB;
        return (int) $DB->get_field('user_info_field', 'id', ['shortname' => self::FIELD_PROVINCE]);
    }

    /**
     * Province code of a user, read from the profile field.
     *
     * @param int $userid
     * @return string|null Province code such as KIN, null when not set or unknown.
     */
    public static function get_user_province(int $userid): ?string {
        global $DB;
        $fieldid = self::province_fieldid();
        if (!$fieldid) {
            return null;
        }
        $value = $DB->get_field('user_info_data', 'data', ['userid' => $userid, 'fieldid' => $fieldid]);
        return $value === false ? null : self::province_code((string) $value);
    }

    /**
     * Province whose dashboard a provincial coordinator may see.
     *
     * Never read from the profile directly: everyone may edit their own profile, so a
     * coordinator could otherwise pick another province and see its learners. The
     * assignment is a copy of the profile province taken only when an administrator
     * acts (creates or edits the account, assigns a role), see {@see assign_coordinator_province()}.
     *
     * @param int $userid
     * @return string|null Province code, null when no province was assigned.
     */
    public static function get_coordinator_province(int $userid): ?string {
        $code = get_user_preferences(self::PREF_COORDINATOR_PROVINCE, null, $userid);
        return $code !== null && isset(setup::PROVINCES[$code]) ? $code : null;
    }

    /**
     * Copy the profile province of a user into their coordinator assignment.
     *
     * Only called for actions of an administrator, never when users edit their own profile.
     *
     * @param int $userid
     */
    public static function assign_coordinator_province(int $userid): void {
        $code = self::get_user_province($userid);
        if ($code === self::get_coordinator_province($userid)) {
            return;
        }
        set_user_preference(self::PREF_COORDINATOR_PROVINCE, $code, $userid);
    }

    /**
     * Province code from the value stored in the profile field.
     *
     * Accepts the province name (what the menu stores) or its code, ignoring
     * case and accents so that bulk uploads with "Equateur" still match.
     *
     * @param string $value
     * @return string|null
     */
    public static function province_code(string $value): ?string {
        $wanted = self::normalise($value);
        if ($wanted === '') {
            return null;
        }
        foreach (setup::PROVINCES as $code => $name) {
            if ($wanted === self::normalise($code) || $wanted === self::normalise($name)) {
                return $code;
            }
        }
        return null;
    }

    /**
     * Lower case, without accents nor surrounding spaces.
     *
     * @param string $value
     * @return string
     */
    private static function normalise(string $value): string {
        $value = \core_text::strtolower(trim($value));
        return \core_text::specialtoascii($value);
    }
}
