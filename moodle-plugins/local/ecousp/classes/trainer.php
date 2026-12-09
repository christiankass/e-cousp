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
 * Becoming a trainer without site administration access.
 *
 * Anyone with an account fills in the "Become a trainer" form. People allowed to manage
 * trainers (capability local/ecousp:managetrainers: managers, pedagogical leads) accept or
 * refuse the request. An accepted trainer gets the "e-COUSP trainer" role in the system
 * context: they create courses from their space and are enrolled as teacher in them.
 * Those courses stay hidden until the validation workflow publishes them.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class trainer {
    /** @var string Short name of the role given to accepted trainers. */
    public const ROLE = 'ecousp_trainer';

    /** @var string Request waiting for a decision. */
    public const STATUS_PENDING = 'pending';
    /** @var string Request accepted, role given. */
    public const STATUS_APPROVED = 'approved';
    /** @var string Request refused, with a reason. */
    public const STATUS_REJECTED = 'rejected';
    /** @var string Trainer right withdrawn after acceptance. */
    public const STATUS_REVOKED = 'revoked';

    /** @var string Capability of the people who decide on requests. */
    public const CAPABILITY = 'local/ecousp:managetrainers';

    /**
     * Id of the trainer role, null if it does not exist (plugin not upgraded yet).
     *
     * @return int|null
     */
    public static function role_id(): ?int {
        global $DB;
        $id = $DB->get_field('role', 'id', ['shortname' => self::ROLE]);
        return $id ? (int) $id : null;
    }

    /**
     * Whether a user may create courses: accepted trainer, or course creator given by an administrator.
     *
     * @param int $userid
     * @return bool
     */
    public static function can_create(int $userid): bool {
        return !empty(self::creation_categories($userid));
    }

    /**
     * Categories where the user may create a course, id => name.
     *
     * @param int $userid
     * @return string[]
     */
    public static function creation_categories(int $userid): array {
        // Not make_categories_list('moodle/course:create'): its list is kept ten minutes in the
        // session, so a trainer just accepted would wait before seeing the "Create" button.
        $list = [];
        foreach (\core_course_category::make_categories_list() as $id => $name) {
            if (has_capability('moodle/course:create', \context_coursecat::instance($id), $userid)) {
                $list[$id] = $name;
            }
        }
        return $list;
    }

    /**
     * Whether the user holds the trainer role given by an accepted request.
     *
     * @param int $userid
     * @return bool
     */
    public static function has_role(int $userid): bool {
        $roleid = self::role_id();
        return $roleid && user_has_role_assignment($userid, $roleid, \context_system::instance()->id);
    }

    /**
     * Latest request of a user, false if none.
     *
     * @param int $userid
     * @return \stdClass|false
     */
    public static function get_request(int $userid) {
        global $DB;
        $requests = $DB->get_records('local_ecousp_trainer_req', ['userid' => $userid], 'timecreated DESC, id DESC', '*', 0, 1);
        return reset($requests);
    }

    /**
     * Whether the user may send a request now.
     *
     * Not when already a trainer or when a request is waiting. After a refusal or a
     * withdrawal a new request is possible.
     *
     * @param int $userid
     * @return bool
     */
    public static function can_request(int $userid): bool {
        if (isguestuser($userid) || self::can_create($userid)) {
            return false;
        }
        $request = self::get_request($userid);
        return !$request || in_array($request->status, [self::STATUS_REJECTED, self::STATUS_REVOKED], true);
    }

    /**
     * Record a request of the current user and tell the trainer managers.
     *
     * @param array|\stdClass $data organisation, position, expertise, courseidea, motivation.
     * @return int Request id.
     */
    public static function submit($data): int {
        global $DB, $USER;
        $data = (array) $data;
        if (!self::can_request((int) $USER->id)) {
            throw new \moodle_exception('trainer_cannotrequest', 'local_ecousp');
        }
        $request = (object) [
            'userid' => $USER->id,
            'status' => self::STATUS_PENDING,
            'reviewerid' => 0,
            'reviewcomment' => '',
            'timecreated' => time(),
            'timereviewed' => 0,
        ];
        foreach (['organisation', 'position', 'courseidea'] as $field) {
            $request->$field = \core_text::substr(trim((string) ($data[$field] ?? '')), 0, 255);
        }
        foreach (['expertise', 'motivation'] as $field) {
            $request->$field = trim((string) ($data[$field] ?? ''));
        }
        $request->id = $DB->insert_record('local_ecousp_trainer_req', $request);
        audit::log('trainer', 'request', (int) $request->id, fullname($USER));
        self::notify_managers($request);
        return (int) $request->id;
    }

    /**
     * Accept a request: give the trainer role and tell the applicant.
     *
     * @param int $requestid
     * @param string $comment Optional word for the applicant.
     */
    public static function approve(int $requestid, string $comment = ''): void {
        $request = self::decide($requestid, self::STATUS_APPROVED, $comment);
        $roleid = self::role_id();
        if (!$roleid) {
            throw new \moodle_exception('trainer_norole', 'local_ecousp');
        }
        role_assign($roleid, $request->userid, \context_system::instance()->id, 'local_ecousp');
        \cache_helper::purge_by_event('changesincoursecat');
        self::notify_applicant($request);
    }

    /**
     * Make someone a trainer without waiting for a request (the administrator creates the trainer account).
     *
     * A pending request of that person is accepted; otherwise an accepted request is recorded,
     * so that the list of trainers keeps its history.
     *
     * @param int $userid
     * @param string $comment Optional word for the trainer.
     */
    public static function grant(int $userid, string $comment = ''): void {
        global $DB, $USER;
        require_capability(self::CAPABILITY, \context_system::instance());
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        if (isguestuser($user) || !empty($user->deleted)) {
            throw new \moodle_exception('invaliduser', 'error');
        }
        $request = self::get_request($userid);
        if ($request && $request->status === self::STATUS_PENDING) {
            self::approve((int) $request->id, $comment);
            return;
        }
        $roleid = self::role_id();
        if (!$roleid) {
            throw new \moodle_exception('trainer_norole', 'local_ecousp');
        }
        $now = time();
        $request = (object) [
            'userid' => $userid,
            'organisation' => \core_text::substr((string) $user->institution, 0, 255),
            'position' => '',
            'expertise' => '',
            'courseidea' => '',
            'motivation' => '',
            'status' => self::STATUS_APPROVED,
            'reviewerid' => $USER->id,
            'reviewcomment' => trim($comment),
            'timecreated' => $now,
            'timereviewed' => $now,
        ];
        $request->id = $DB->insert_record('local_ecousp_trainer_req', $request);
        role_assign($roleid, $userid, \context_system::instance()->id, 'local_ecousp');
        \cache_helper::purge_by_event('changesincoursecat');
        audit::log('trainer', 'grant', $userid, trim($comment));
        self::notify_applicant($request);
    }

    /**
     * Refuse a request, with the reason shown to the applicant.
     *
     * @param int $requestid
     * @param string $comment Mandatory.
     */
    public static function reject(int $requestid, string $comment): void {
        if (trim($comment) === '') {
            throw new \moodle_exception('commentrequired', 'local_ecousp');
        }
        $request = self::decide($requestid, self::STATUS_REJECTED, $comment);
        self::notify_applicant($request);
    }

    /**
     * Withdraw the trainer role. Courses already created stay as they are.
     *
     * @param int $userid
     * @param string $comment Mandatory, shown to the trainer.
     */
    public static function revoke(int $userid, string $comment): void {
        global $DB, $USER;
        require_capability(self::CAPABILITY, \context_system::instance());
        if (trim($comment) === '') {
            throw new \moodle_exception('commentrequired', 'local_ecousp');
        }
        $roleid = self::role_id();
        if ($roleid) {
            role_unassign($roleid, $userid, \context_system::instance()->id, 'local_ecousp');
            \cache_helper::purge_by_event('changesincoursecat');
        }
        $request = self::get_request($userid);
        if ($request && $request->status === self::STATUS_APPROVED) {
            $request->status = self::STATUS_REVOKED;
            $request->reviewerid = $USER->id;
            $request->reviewcomment = trim($comment);
            $request->timereviewed = time();
            $DB->update_record('local_ecousp_trainer_req', $request);
            self::notify_applicant($request);
        }
        audit::log('trainer', 'revoke', $userid, trim($comment));
    }

    /**
     * Record the decision on a pending request.
     *
     * @param int $requestid
     * @param string $status
     * @param string $comment
     * @return \stdClass The updated request.
     */
    protected static function decide(int $requestid, string $status, string $comment): \stdClass {
        global $DB, $USER;
        require_capability(self::CAPABILITY, \context_system::instance());
        $request = $DB->get_record('local_ecousp_trainer_req', ['id' => $requestid], '*', MUST_EXIST);
        if ($request->status !== self::STATUS_PENDING) {
            throw new \moodle_exception('trainer_alreadydecided', 'local_ecousp');
        }
        $request->status = $status;
        $request->reviewerid = $USER->id;
        $request->reviewcomment = trim($comment);
        $request->timereviewed = time();
        $DB->update_record('local_ecousp_trainer_req', $request);
        audit::log('trainer', $status, $requestid, trim($comment));
        return $request;
    }

    /**
     * Requests in a status, oldest first for pending ones, newest first otherwise.
     *
     * @param string $status
     * @param int $limit 0 for all.
     * @return \stdClass[] Requests with the applicant's user fields (prefixed u_).
     */
    public static function list_requests(string $status, int $limit = 0): array {
        global $DB;
        $userfields = \core_user\fields::for_name()->including('email')->get_sql('u', false, 'u_', '', false)->selects;
        $order = $status === self::STATUS_PENDING ? 'r.timecreated ASC, r.id ASC' : 'r.timereviewed DESC, r.id DESC';
        $sql = "SELECT r.*, u.id AS u_id, $userfields
                  FROM {local_ecousp_trainer_req} r
                  JOIN {user} u ON u.id = r.userid AND u.deleted = 0
                 WHERE r.status = :status
              ORDER BY $order";
        return array_values($DB->get_records_sql($sql, ['status' => $status], 0, $limit));
    }

    /**
     * Applicant of a request read by {@see list_requests()}.
     *
     * @param \stdClass $row
     * @return \stdClass User fields.
     */
    public static function applicant(\stdClass $row): \stdClass {
        $user = new \stdClass();
        foreach ((array) $row as $key => $value) {
            if (str_starts_with($key, 'u_')) {
                $user->{substr($key, 2)} = $value;
            }
        }
        return $user;
    }

    /**
     * Number of requests waiting for a decision.
     *
     * @return int
     */
    public static function count_pending(): int {
        global $DB;
        return $DB->count_records('local_ecousp_trainer_req', ['status' => self::STATUS_PENDING]);
    }

    /**
     * People who decide on requests.
     *
     * @return \stdClass[]
     */
    public static function managers(): array {
        $users = get_users_by_capability(\context_system::instance(), self::CAPABILITY, 'u.*', 'u.id ASC');
        return array_filter($users, fn($user) => empty($user->suspended));
    }

    /**
     * Tell the trainer managers that a request is waiting.
     *
     * @param \stdClass $request
     */
    protected static function notify_managers(\stdClass $request): void {
        global $DB;
        $applicant = $DB->get_record('user', ['id' => $request->userid], '*', MUST_EXIST);
        $url = new \moodle_url('/local/ecousp/formateurs.php');
        foreach (self::managers() as $manager) {
            $a = (object) [
                'name' => fullname($applicant),
                'organisation' => $request->organisation,
                'courseidea' => $request->courseidea,
                'url' => $url->out(false),
            ];
            self::send('trainerrequest', $manager, 'trainer_msg_request', $a, $url);
        }
    }

    /**
     * Tell the applicant about the decision.
     *
     * @param \stdClass $request
     */
    protected static function notify_applicant(\stdClass $request): void {
        global $DB;
        $user = $DB->get_record('user', ['id' => $request->userid], '*', MUST_EXIST);
        $url = $request->status === self::STATUS_APPROVED
            ? new \moodle_url('/local/ecousp/espace.php', ['view' => 'teach'])
            : new \moodle_url('/local/ecousp/formateur.php');
        $a = (object) [
            'firstname' => $user->firstname,
            'comment' => $request->reviewcomment,
            'url' => $url->out(false),
        ];
        self::send('trainerdecision', $user, 'trainer_msg_' . $request->status, $a, $url);
    }

    /**
     * Send a notification in the recipient's language.
     *
     * @param string $provider
     * @param \stdClass $to
     * @param string $key Strings {$key}_subject and {$key}_body.
     * @param \stdClass $a
     * @param \moodle_url $url
     */
    protected static function send(string $provider, \stdClass $to, string $key, \stdClass $a, \moodle_url $url): void {
        $strings = get_string_manager();
        $lang = $to->lang ?: null;
        $message = new \core\message\message();
        $message->component = 'local_ecousp';
        $message->name = $provider;
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $to;
        $message->subject = $strings->get_string($key . '_subject', 'local_ecousp', $a, $lang);
        $message->fullmessage = $strings->get_string($key . '_body', 'local_ecousp', $a, $lang);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = text_to_html($message->fullmessage, false, false, true);
        $message->smallmessage = $message->subject;
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $strings->get_string('trainer_space', 'local_ecousp', null, $lang);
        try {
            message_send($message);
        } catch (\Throwable $e) {
            // A mail failure must never block the decision.
            debugging('Trainer notification failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }
}
