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

namespace local_ecousp\output;

use local_ecousp\catalogue;
use local_ecousp\certificate;
use renderable;
use renderer_base;
use templatable;

/**
 * Public certificate verification page: the form and, after a search, the result.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class verify_page implements renderable, templatable {
    /** @var string Number as typed or scanned. */
    protected $input;

    /**
     * Constructor.
     *
     * @param string $input
     */
    public function __construct(string $input) {
        $this->input = trim($input);
    }

    /**
     * Data for local_ecousp/verify.
     *
     * @param renderer_base $output
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $issuer = preg_split('/\R/', trim(get_config('local_ecousp', 'certissuer')
            ?: get_string('certissuer_default', 'local_ecousp')));
        $data = [
            'formaction' => certificate::verify_url()->out(false),
            'code' => s($this->input),
            'searched' => $this->input !== '',
            'issuer' => format_string(trim($issuer[0])),
        ];
        if ($this->input === '') {
            return $data;
        }
        $cert = certificate::get_by_code($this->input);
        $status = certificate::status($cert);
        $data['isvalid'] = $status === certificate::STATUS_VALID;
        $data['isrevoked'] = $status === certificate::STATUS_REVOKED;
        $data['isunknown'] = $status === certificate::STATUS_UNKNOWN;
        $data['checkedat'] = userdate(time(), get_string('strftimedatetime', 'langconfig'));
        if (!$cert) {
            return $data;
        }
        $data['code'] = $cert->code;
        $listed = catalogue::get_listed((int) $cert->courseid);
        $facts = [
            ['label' => get_string('verify_holder', 'local_ecousp'), 'value' => s($cert->fullname), 'strong' => true],
            ['label' => get_string('verify_course', 'local_ecousp'), 'value' => s($cert->coursename),
                'url' => $listed ? (new \moodle_url('/local/ecousp/course.php', ['id' => $cert->courseid]))->out(false) : false],
            ['label' => get_string('verify_date', 'local_ecousp'),
                'value' => userdate($cert->timecompleted, get_string('strftimedate', 'langconfig'))],
        ];
        $facts[] = ['label' => get_string('verify_doctype', 'local_ecousp'), 'value' => certificate::title($cert)];
        if (!empty($cert->grade)) {
            $facts[] = ['label' => get_string('certificate_grade', 'local_ecousp'), 'value' => s($cert->grade)];
        }
        if (!empty($cert->issuername)) {
            $facts[] = ['label' => get_string('certificate_trainer', 'local_ecousp'), 'value' => s($cert->issuername)];
        }
        $duration = certificate::format_duration((int) $cert->durationminutes);
        if ($duration !== '') {
            $facts[] = ['label' => get_string('verify_duration', 'local_ecousp'), 'value' => $duration];
        }
        $facts[] = ['label' => get_string('verify_issuer', 'local_ecousp'), 'value' => s(trim($issuer[0]))];
        $facts[] = ['label' => get_string('verify_number', 'local_ecousp'), 'value' => $cert->code, 'mono' => true];
        // Every key on every fact: Mustache would otherwise read a missing one from the enclosing context.
        $data['facts'] = array_map(fn($fact) => $fact + ['strong' => false, 'mono' => false, 'url' => false], $facts);
        $data['hasfacts'] = true;
        $data['revokeddate'] = $cert->timerevoked ? userdate($cert->timerevoked, get_string('strftimedate', 'langconfig')) : '';
        return $data;
    }
}
