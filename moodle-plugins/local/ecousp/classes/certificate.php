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

use moodle_url;

/**
 * Completion certificates: issue, lookup, revocation.
 *
 * A certificate is issued once per learner and course, when Moodle marks the course
 * completed. Its number (e.g. 7KQ2M-XH4PD) and QR code lead to the public page
 * local/ecousp/verify.php, where anyone can check that it is genuine. The learner's
 * name and the course title are copied at issue time, so that the register keeps
 * what was printed on the PDF.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class certificate {
    /** @var string Table of the register. */
    public const TABLE = 'local_ecousp_certificate';

    /** @var string Characters of a number: no 0/O, 1/I/L, so that it can be read aloud and typed. */
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /** @var int Characters per half of a number (two halves joined by a hyphen). */
    public const HALF = 5;

    /** @var int Maximum certificates issued by one run of the catch-up task. */
    public const BATCH = 500;

    /** @var string Valid certificate. */
    public const STATUS_VALID = 'valid';

    /** @var string Revoked certificate. */
    public const STATUS_REVOKED = 'revoked';

    /** @var string Unknown number. */
    public const STATUS_UNKNOWN = 'unknown';

    /**
     * A new unique number, e.g. 7KQ2M-XH4PD (about 49 bits of randomness).
     *
     * @return string
     */
    public static function generate_code(): string {
        global $DB;
        $max = strlen(self::ALPHABET) - 1;
        do {
            $chars = '';
            for ($i = 0; $i < self::HALF * 2; $i++) {
                $chars .= self::ALPHABET[random_int(0, $max)];
            }
            $code = substr($chars, 0, self::HALF) . '-' . substr($chars, self::HALF);
        } while ($DB->record_exists(self::TABLE, ['code' => $code]));
        return $code;
    }

    /**
     * Number typed by a visitor, in the stored form: upper case, spaces and hyphens ignored.
     *
     * @param string $input
     * @return string Empty when the input cannot be a number.
     */
    public static function normalise_code(string $input): string {
        $chars = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));
        if (strlen($chars) !== self::HALF * 2) {
            return '';
        }
        return substr($chars, 0, self::HALF) . '-' . substr($chars, self::HALF);
    }

    /**
     * Issue the certificate of a learner for a completed course, unless it exists.
     *
     * @param int $userid
     * @param int $courseid
     * @param bool $notify Send the "certificate issued" notification.
     * @return \stdClass|null The certificate, or null when the course is not completed.
     */
    public static function issue(int $userid, int $courseid, bool $notify = true): ?\stdClass {
        global $DB;
        $existing = $DB->get_record(self::TABLE, ['userid' => $userid, 'courseid' => $courseid]);
        if ($existing) {
            return $existing;
        }
        $timecompleted = (int) $DB->get_field_select(
            'course_completions',
            'MAX(timecompleted)',
            'userid = :userid AND course = :courseid AND timecompleted > 0',
            ['userid' => $userid, 'courseid' => $courseid]
        );
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0]);
        $course = $DB->get_record('course', ['id' => $courseid]);
        if (!$timecompleted || !$user || !$course || $courseid == SITEID) {
            return null;
        }
        $record = (object) [
            'code' => self::generate_code(),
            'userid' => $userid,
            'courseid' => $courseid,
            'fullname' => fullname($user, true),
            'coursename' => format_string($course->fullname, true, ['context' => \context_course::instance($courseid),
                'escape' => false]),
            'durationminutes' => (int) $DB->get_field('local_ecousp_course_meta', 'durationminutes', ['courseid' => $courseid]),
            'timecompleted' => $timecompleted,
            'timecreated' => time(),
            'timerevoked' => 0,
            'revokedby' => 0,
            'revokedreason' => null,
        ];
        $record->id = $DB->insert_record(self::TABLE, $record);
        audit::log('certificate', 'issue', (int) $record->id, $record->code);
        if ($notify) {
            self::notify($record, $user);
        }
        return $record;
    }

    /**
     * Issue the certificates missing for completions recorded before (or without) the observer.
     *
     * @param bool $notify
     * @param int $limit
     * @return int Number of certificates issued.
     */
    public static function issue_missing(bool $notify = true, int $limit = self::BATCH): int {
        global $DB;
        $sql = "SELECT DISTINCT cc.userid, cc.course
                  FROM {course_completions} cc
                  JOIN {user} u ON u.id = cc.userid AND u.deleted = 0
                  JOIN {course} c ON c.id = cc.course
             LEFT JOIN {" . self::TABLE . "} cert ON cert.userid = cc.userid AND cert.courseid = cc.course
                 WHERE cc.timecompleted > 0 AND cert.id IS NULL AND c.id <> :siteid";
        $count = 0;
        foreach ($DB->get_records_sql($sql, ['siteid' => SITEID], 0, $limit) as $row) {
            if (self::issue((int) $row->userid, (int) $row->course, $notify)) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * Certificate by its number, as typed or scanned.
     *
     * @param string $code
     * @return \stdClass|null
     */
    public static function get_by_code(string $code): ?\stdClass {
        global $DB;
        $code = self::normalise_code($code);
        if ($code === '') {
            return null;
        }
        return $DB->get_record(self::TABLE, ['code' => $code]) ?: null;
    }

    /**
     * Certificates of a learner, most recent first.
     *
     * @param int $userid
     * @param bool $includerevoked
     * @return \stdClass[]
     */
    public static function for_user(int $userid, bool $includerevoked = false): array {
        global $DB;
        $where = 'userid = :userid' . ($includerevoked ? '' : ' AND timerevoked = 0');
        return $DB->get_records_select(self::TABLE, $where, ['userid' => $userid], 'timecompleted DESC, id DESC');
    }

    /**
     * Status of a certificate (or of a number with no certificate).
     *
     * @param \stdClass|null $certificate
     * @return string One of the STATUS_ constants.
     */
    public static function status(?\stdClass $certificate): string {
        if (!$certificate) {
            return self::STATUS_UNKNOWN;
        }
        return empty($certificate->timerevoked) ? self::STATUS_VALID : self::STATUS_REVOKED;
    }

    /**
     * Revoke a certificate (issued by mistake, fraud): the public page then says so.
     *
     * @param int $id
     * @param string $reason Internal note, never shown on the public page.
     */
    public static function revoke(int $id, string $reason): void {
        global $DB, $USER;
        $DB->update_record(self::TABLE, (object) [
            'id' => $id,
            'timerevoked' => time(),
            'revokedby' => (int) $USER->id,
            'revokedreason' => $reason,
        ]);
        audit::log('certificate', 'revoke', $id, $reason);
    }

    /**
     * Make a revoked certificate valid again.
     *
     * @param int $id
     */
    public static function restore(int $id): void {
        global $DB;
        $DB->update_record(self::TABLE, (object) [
            'id' => $id,
            'timerevoked' => 0,
            'revokedby' => 0,
            'revokedreason' => null,
        ]);
        audit::log('certificate', 'restore', $id);
    }

    /**
     * Public verification address of a certificate (the QR code points here).
     *
     * @param string|null $code Null for the page with an empty form.
     * @return moodle_url
     */
    public static function verify_url(?string $code = null): moodle_url {
        return new moodle_url('/local/ecousp/verify.php', $code ? ['code' => $code] : []);
    }

    /**
     * Address of the PDF of a certificate.
     *
     * @param string $code
     * @return moodle_url
     */
    public static function download_url(string $code): moodle_url {
        return new moodle_url('/local/ecousp/certificate.php', ['code' => $code]);
    }

    /**
     * Whether the current user may download a certificate: its holder, or a certificate manager.
     *
     * @param \stdClass $certificate
     * @return bool
     */
    public static function can_download(\stdClass $certificate): bool {
        global $USER;
        if (has_capability('local/ecousp:managecertificates', \context_system::instance())) {
            return true;
        }
        return (int) $certificate->userid === (int) $USER->id && empty($certificate->timerevoked);
    }

    /**
     * "Add to profile" link of LinkedIn, so that international learners can show the certificate.
     *
     * @param \stdClass $certificate
     * @return string
     */
    public static function linkedin_url(\stdClass $certificate): string {
        $url = new moodle_url('https://www.linkedin.com/profile/add', [
            'startTask' => 'CERTIFICATION_NAME',
            'name' => $certificate->coursename,
            'organizationName' => get_config('local_ecousp', 'certissuer') ?: 'COUSP RDC',
            'issueYear' => userdate($certificate->timecompleted, '%Y', 99, false),
            'issueMonth' => (int) userdate($certificate->timecompleted, '%m', 99, false),
            'certUrl' => self::verify_url($certificate->code)->out(false),
            'certId' => $certificate->code,
        ]);
        return $url->out(false);
    }

    /**
     * Duration printed on the certificate, e.g. "6 h" or "45 min".
     *
     * @param int $minutes
     * @return string Empty when unknown.
     */
    public static function format_duration(int $minutes): string {
        if ($minutes <= 0) {
            return '';
        }
        if ($minutes < 60) {
            return get_string('certificate_minutes', 'local_ecousp', $minutes);
        }
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        return $rest ? get_string('certificate_hoursminutes', 'local_ecousp', ['h' => $hours, 'm' => $rest])
            : get_string('certificate_hours', 'local_ecousp', $hours);
    }

    /**
     * Tell the learner that the certificate is ready, in their own language.
     *
     * @param \stdClass $certificate
     * @param \stdClass $user
     */
    protected static function notify(\stdClass $certificate, \stdClass $user): void {
        $strings = get_string_manager();
        $lang = $user->lang ?: null;
        $a = (object) [
            'firstname' => $user->firstname,
            'course' => $certificate->coursename,
            'code' => $certificate->code,
            'downloadurl' => self::download_url($certificate->code)->out(false),
            'verifyurl' => self::verify_url($certificate->code)->out(false),
        ];
        $message = new \core\message\message();
        $message->component = 'local_ecousp';
        $message->name = 'certificateissued';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $user;
        $message->subject = $strings->get_string('certificate_message_subject', 'local_ecousp', $a, $lang);
        $message->fullmessage = $strings->get_string('certificate_message_body', 'local_ecousp', $a, $lang);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html($message->fullmessage, false, false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $a->downloadurl;
        $message->contexturlname = $strings->get_string('certificate_download', 'local_ecousp', null, $lang);
        $message->courseid = $certificate->courseid;
        try {
            message_send($message);
        } catch (\Throwable $e) {
            // A mail failure must never prevent the certificate from existing.
            debugging('Certificate notification failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
