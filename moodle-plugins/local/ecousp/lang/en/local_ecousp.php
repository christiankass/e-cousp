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
 * English strings for local_ecousp.
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['action'] = 'Action';
$string['action_acceptreview'] = 'Accept the scientific review';
$string['action_approve'] = 'Approve institutionally';
$string['action_archive'] = 'Archive';
$string['action_publish'] = 'Publish';
$string['action_rejectapproval'] = 'Reject at institutional approval';
$string['action_rejectreview'] = 'Reject at scientific review';
$string['action_rejectvalidation'] = 'Reject at pedagogical validation';
$string['action_restore'] = 'Restore as draft';
$string['action_revise'] = 'Start a revision';
$string['action_submit'] = 'Submit for validation';
$string['action_validate'] = 'Validate pedagogically';
$string['actionapplied'] = 'Done. The course is now: {$a}.';
$string['applyaction'] = 'Apply';
$string['availableactions'] = 'Available actions';
$string['commentrequired'] = 'A comment is required for this action.';
$string['currencies'] = 'Allowed currencies';
$string['currencies_desc'] = 'Comma-separated ISO 4217 codes accepted for paid courses.';
$string['currentstate'] = 'Current state:';
$string['ecousp:approve'] = 'Approve, publish and archive courses';
$string['ecousp:managepayments'] = 'Manage orders, refunds and discount codes';
$string['ecousp:managereferencedata'] = 'Manage provinces and organisations';
$string['ecousp:review'] = 'Carry out the technical or scientific review of courses';
$string['ecousp:submitforreview'] = 'Submit a course for institutional validation';
$string['ecousp:validate'] = 'Carry out the pedagogical validation of courses';
$string['ecousp:viewnationalreports'] = 'View national reports';
$string['ecousp:viewprovincereports'] = 'View provincial reports';
$string['enablerealpayments'] = 'Enable real payments';
$string['enablerealpayments_desc'] = 'Leave disabled until the institution has completed its administrative, financial, fiscal and legal validation. While disabled, only manual payments and gateways in test mode are available.';
$string['history'] = 'Validation history';
$string['invalidtransition'] = 'The action "{$a->action}" is not allowed when the course is in state "{$a->state}".';
$string['newstate'] = 'New state';
$string['noactionavailable'] = 'No validation action is available to you at this stage.';
$string['nohistory'] = 'This course has not been submitted for validation yet.';
$string['pluginname'] = 'e-COUSP RDC';
$string['privacy:metadata:audit'] = 'Log of sensitive workflow and financial actions.';
$string['privacy:metadata:audit:action'] = 'The action performed.';
$string['privacy:metadata:audit:timecreated'] = 'When the action was performed.';
$string['privacy:metadata:audit:userid'] = 'The user who performed the action.';
$string['privacy:metadata:order'] = 'Course purchase orders. No card data is stored.';
$string['privacy:metadata:order:amount'] = 'The amount paid.';
$string['privacy:metadata:order:courseid'] = 'The purchased course.';
$string['privacy:metadata:order:currency'] = 'The payment currency.';
$string['privacy:metadata:order:gatewayref'] = 'The transaction reference given by the payment provider.';
$string['privacy:metadata:order:status'] = 'The payment status.';
$string['privacy:metadata:order:timecreated'] = 'When the order was created.';
$string['privacy:metadata:order:userid'] = 'The buyer.';
$string['privacy:metadata:review'] = 'History of the validation workflow of courses.';
$string['privacy:metadata:review:courseid'] = 'The reviewed course.';
$string['privacy:metadata:review:reviewcomment'] = 'The reviewer\'s comment.';
$string['privacy:metadata:review:timecreated'] = 'When the step was recorded.';
$string['privacy:metadata:review:userid'] = 'The user who performed the step.';
$string['queue'] = 'Courses awaiting my validation';
$string['queueempty'] = 'No course is waiting for you.';
$string['reviewcomment'] = 'Comment';
$string['reviewcomment_help'] = 'Explain your decision. A comment is required to reject, revise, archive or restore a course.';
$string['role_ecousp_pedagogicallead'] = 'COUSP pedagogical lead';
$string['role_ecousp_pedagogicallead_desc'] = 'Validates and approves courses, manages programmes and certification rules, views national and provincial statistics.';
$string['role_ecousp_provcoordinator'] = 'Provincial training coordinator';
$string['role_ecousp_provcoordinator_desc'] = 'Manages learner groups of a province, assigns courses and follows participation and completion. Assign it on the province course category.';
$string['role_ecousp_reviewer'] = 'Scientific reviewer';
$string['role_ecousp_reviewer_desc'] = 'Carries out the technical or scientific review of courses submitted for validation.';
$string['settings_payments'] = 'Payments';
$string['settings_payments_desc'] = 'Payments only apply to courses open to the public or to external professionals. Internal staff and authorised partners are enrolled free of charge.';
$string['state'] = 'State';
$string['state_approved'] = 'Approved, ready to publish';
$string['state_archived'] = 'Archived';
$string['state_draft'] = 'Draft';
$string['state_published'] = 'Published';
$string['state_reviewed'] = 'Awaiting pedagogical validation';
$string['state_submitted'] = 'Awaiting scientific review';
$string['state_validated'] = 'Awaiting institutional approval';
$string['statehelp_approved'] = 'The course can be published in the catalogue.';
$string['statehelp_archived'] = 'The course is hidden from learners. Its history is kept.';
$string['statehelp_draft'] = 'The trainer is preparing the content. Submit it when it is ready for review.';
$string['statehelp_published'] = 'Learners can see the course. Start a revision to update it; it stays visible meanwhile.';
$string['statehelp_reviewed'] = 'The pedagogical lead checks the learning design and harmonisation.';
$string['statehelp_submitted'] = 'A scientific reviewer checks the technical and scientific accuracy.';
$string['statehelp_validated'] = 'The institution gives its final approval.';
$string['validation'] = 'Institutional validation';
$string['waitingsince'] = 'Waiting since';
