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
 * Reference data and roles created when the plugin is installed.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setup {
    /** @var string[] The 26 provinces of the DRC, code => name. */
    public const PROVINCES = [
        'KIN' => 'Kinshasa',
        'KGC' => 'Kongo-Central',
        'KWA' => 'Kwango',
        'KWI' => 'Kwilu',
        'MND' => 'Mai-Ndombe',
        'EQU' => 'Équateur',
        'SUB' => 'Sud-Ubangi',
        'NUB' => 'Nord-Ubangi',
        'MON' => 'Mongala',
        'TSH' => 'Tshuapa',
        'TSO' => 'Tshopo',
        'BUE' => 'Bas-Uele',
        'HUE' => 'Haut-Uele',
        'ITU' => 'Ituri',
        'NKV' => 'Nord-Kivu',
        'SKV' => 'Sud-Kivu',
        'MAN' => 'Maniema',
        'HLO' => 'Haut-Lomami',
        'LUA' => 'Lualaba',
        'HKA' => 'Haut-Katanga',
        'TAN' => 'Tanganyika',
        'LOM' => 'Lomami',
        'SAN' => 'Sankuru',
        'KAS' => 'Kasaï',
        'KCE' => 'Kasaï-Central',
        'KOR' => 'Kasaï-Oriental',
    ];

    /**
     * Insert the provinces that are not there yet.
     */
    public static function create_provinces(): void {
        global $DB;
        $sortorder = 0;
        foreach (self::PROVINCES as $code => $name) {
            $sortorder++;
            if (!$DB->record_exists('local_ecousp_province', ['code' => $code])) {
                $DB->insert_record('local_ecousp_province', (object) [
                    'code' => $code,
                    'name' => $name,
                    'sortorder' => $sortorder,
                ]);
            }
        }
    }

    /**
     * Create the COUSP-specific roles (cahier des charges, section 4) if missing.
     *
     * Learner, trainer, functional and technical administrators map to the core
     * student, editingteacher, manager and site administrator roles.
     */
    public static function create_roles(): void {
        $syscontext = \context_system::instance();

        self::ensure_role('ecousp_reviewer', [CONTEXT_COURSECAT, CONTEXT_COURSE], [
            'moodle/course:view',
            'moodle/course:viewhiddencourses',
            'moodle/category:viewcourselist',
            'local/ecousp:review',
        ], $syscontext);

        self::ensure_role('ecousp_provcoordinator', [CONTEXT_SYSTEM, CONTEXT_COURSECAT], [
            'moodle/category:viewcourselist',
            'moodle/course:viewhiddencourses',
            'moodle/course:viewparticipants',
            'moodle/cohort:view',
            'moodle/cohort:assign',
            'report/progress:view',
            'report/completion:view',
            'local/ecousp:viewprovincereports',
        ], $syscontext);

        $leadid = self::ensure_role('ecousp_pedagogicallead', [CONTEXT_SYSTEM, CONTEXT_COURSECAT], [
            'moodle/category:viewcourselist',
            'moodle/course:view',
            'moodle/course:viewhiddencourses',
            'moodle/course:update',
            'report/progress:view',
            'report/completion:view',
            'local/ecousp:review',
            'local/ecousp:validate',
            'local/ecousp:approve',
            'local/ecousp:viewprovincereports',
            'local/ecousp:viewnationalreports',
            'local/ecousp:managetrainers',
        ], $syscontext);
        // Roles created before the trainer requests existed: add the right, unless an
        // administrator already set it.
        assign_capability('local/ecousp:managetrainers', CAP_ALLOW, $leadid, $syscontext->id, false);

        // Trainers accepted through the "Become a trainer" form: they create courses in
        // every category and are enrolled as teacher in the courses they create. They
        // never see the site administration; their courses stay hidden until published
        // by the validation workflow.
        self::ensure_role(trainer::ROLE, [CONTEXT_SYSTEM, CONTEXT_COURSECAT], [
            'moodle/category:viewcourselist',
            'moodle/course:create',
        ], $syscontext);
    }

    /**
     * Create a role with its context levels and capabilities, once.
     *
     * @param string $shortname
     * @param int[] $contextlevels
     * @param string[] $capabilities
     * @param \context_system $syscontext
     * @return int Role id.
     */
    private static function ensure_role(
        string $shortname,
        array $contextlevels,
        array $capabilities,
        \context_system $syscontext
    ): int {
        global $DB;
        $roleid = $DB->get_field('role', 'id', ['shortname' => $shortname]);
        if ($roleid) {
            return (int) $roleid;
        }
        $roleid = create_role(
            get_string('role_' . $shortname, 'local_ecousp'),
            $shortname,
            get_string('role_' . $shortname . '_desc', 'local_ecousp')
        );
        set_role_contextlevels($roleid, $contextlevels);
        foreach ($capabilities as $capability) {
            if (get_capability_info($capability)) {
                assign_capability($capability, CAP_ALLOW, $roleid, $syscontext->id, true);
            }
        }
        return $roleid;
    }

    /**
     * Stop a demonstration script unless the site runs on this computer.
     *
     * The demonstration scripts create fictitious learners and staff accounts (one with
     * the national dashboard) whose passwords are in the code: on a public site anyone
     * could sign in with them. A site counts as local when its address is localhost,
     * 127.0.0.1 or ends with .local, .test or .localhost.
     *
     * @param bool $force Run anyway (--allow-public-site).
     */
    public static function require_local_site(bool $force = false): void {
        global $CFG;
        if ($force || self::is_local_site($CFG->wwwroot)) {
            return;
        }
        cli_error("Refused: {$CFG->wwwroot} is not a local test site. Demonstration accounts have known passwords "
            . "and must never exist on a public platform. Add --allow-public-site only on a private test server.");
    }

    /**
     * Whether a site address points to this computer or a private test name.
     *
     * @param string $wwwroot
     * @return bool
     */
    public static function is_local_site(string $wwwroot): bool {
        $host = strtolower((string) parse_url($wwwroot, PHP_URL_HOST));
        return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true)
            || (bool) preg_match('/\.(local|test|localhost)$/', $host);
    }
}
