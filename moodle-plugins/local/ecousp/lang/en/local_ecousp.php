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

$string['accesstype'] = 'Access';
$string['accesstype_free'] = 'Free';
$string['accesstype_help'] = 'Free and paid courses are listed for everyone. Private courses are only visible to enrolled users. Mixed: free for internal staff, paid for external learners.';
$string['accesstype_mixed'] = 'Mixed';
$string['accesstype_paid'] = 'Paid';
$string['accesstype_private'] = 'Restricted';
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
$string['activitycount'] = '{$a} activities';
$string['any'] = 'Any';
$string['applyaction'] = 'Apply';
$string['applyfilters'] = 'Apply filters';
$string['availableactions'] = 'Available actions';
$string['browsethemes'] = 'Browse by theme';
$string['catalogue'] = 'Course catalogue';
$string['catalogue_intro'] = 'Courses validated by the COUSP. Sign in to see the courses assigned to you.';
$string['catalogue_menu'] = 'Catalogue';
$string['cataloguesheet'] = 'Catalogue sheet';
$string['cataloguesheet_help'] = 'This information is shown in the catalogue once the course is published.';
$string['commentrequired'] = 'A comment is required for this action.';
$string['confidentiality'] = 'Confidentiality';
$string['confidentiality_help'] = 'Classification of the content. Restricted content must only be shared with authorised people.';
$string['confidentiality_internal'] = 'Internal';
$string['confidentiality_public'] = 'Public';
$string['confidentiality_restricted'] = 'Restricted';
$string['continuecourse'] = 'Continue the course';
$string['coursecount'] = '{$a} course(s)';
$string['courseincludes'] = 'This course includes';
$string['currencies'] = 'Allowed currencies';
$string['currencies_desc'] = 'Comma-separated ISO 4217 codes accepted for paid courses.';
$string['currentstate'] = 'Current state:';
$string['description'] = 'About this course';
$string['difficulty'] = 'Level';
$string['difficulty_advanced'] = 'Advanced';
$string['difficulty_beginner'] = 'Beginner';
$string['difficulty_intermediate'] = 'Intermediate';
$string['duration'] = 'Estimated duration';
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
$string['enrolfree'] = 'Enrol for free';
$string['enrolnow'] = 'Enrol';
$string['filters'] = 'Filters';
$string['history'] = 'Validation history';
$string['includes_certificate'] = 'Certificate on completion';
$string['includes_mobile'] = 'Access on mobile and low bandwidth';
$string['invalidtransition'] = 'The action "{$a->action}" is not allowed when the course is in state "{$a->state}".';
$string['languages'] = 'Language';
$string['languages_en'] = 'English';
$string['languages_fr'] = 'French';
$string['languages_fren'] = 'French and English';
$string['lastupdated'] = 'Updated {$a}';
$string['learnercount'] = '{$a} learners';
$string['modality'] = 'Format';
$string['modality_blended'] = 'Blended';
$string['modality_inperson'] = 'In-person complement';
$string['modality_online'] = 'Online';
$string['modality_virtualclass'] = 'Virtual class';
$string['modulecount'] = '{$a} modules';
$string['myspace'] = 'My space';
$string['myspace_completed'] = 'Completed courses';
$string['myspace_completedbadge'] = 'Completed';
$string['myspace_continue'] = 'Continue';
$string['myspace_create'] = 'Create a course';
$string['myspace_editcourse'] = 'Edit content';
$string['myspace_editprofile'] = 'Complete my profile';
$string['myspace_empty_learn'] = 'You are not following any course yet. Pick one in the catalogue: enrolment in free courses is immediate.';
$string['myspace_empty_teach'] = 'No course has been entrusted to you yet. An administrator adds you as a trainer in a course, or allows you to create courses.';
$string['myspace_explore'] = 'Explore the catalogue';
$string['myspace_hello'] = 'Hello {$a}';
$string['myspace_hidden'] = 'Hidden from learners';
$string['myspace_inprogress'] = 'Courses in progress';
$string['myspace_intro_learn'] = 'Pick up your courses where you left them.';
$string['myspace_intro_teach'] = 'Your courses, their learners and their validation workflow.';
$string['myspace_learners'] = '{$a} learner(s)';
$string['myspace_progress'] = 'Completion tracking';
$string['myspace_queue'] = 'Courses to validate';
$string['myspace_stat_completed'] = 'Completed';
$string['myspace_stat_inprogress'] = 'In progress';
$string['myspace_stat_learners'] = 'Learners';
$string['myspace_stat_pending'] = 'In validation';
$string['myspace_stat_taught'] = 'Courses taught';
$string['myspace_suggestions'] = 'To get started';
$string['myspace_tab_learn'] = 'My learning';
$string['myspace_tab_teach'] = 'Trainer space';
$string['myspace_teaching'] = 'My courses';
$string['new'] = 'New';
$string['newstate'] = 'New state';
$string['noactionavailable'] = 'No validation action is available to you at this stage.';
$string['nocourses'] = 'No course matches these criteria.';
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
$string['privatecourse'] = 'This course is reserved for authorised teams. Contact your training coordinator to get access.';
$string['programme'] = 'Course programme';
$string['progresspercent'] = '{$a}% complete';
$string['queue'] = 'Courses awaiting my validation';
$string['queueempty'] = 'No course is waiting for you.';
$string['resetfilters'] = 'Clear filters';
$string['results'] = 'Results';
$string['reviewcomment'] = 'Comment';
$string['reviewcomment_help'] = 'Explain your decision. A comment is required to reject, revise, archive or restore a course.';
$string['role_ecousp_pedagogicallead'] = 'COUSP pedagogical lead';
$string['role_ecousp_pedagogicallead_desc'] = 'Validates and approves courses, manages programmes and certification rules, views national and provincial statistics.';
$string['role_ecousp_provcoordinator'] = 'Provincial training coordinator';
$string['role_ecousp_provcoordinator_desc'] = 'Manages learner groups of a province, assigns courses and follows participation and completion. Assign it on the province course category.';
$string['role_ecousp_reviewer'] = 'Scientific reviewer';
$string['role_ecousp_reviewer_desc'] = 'Carries out the technical or scientific review of courses submitted for validation.';
$string['searchcatalogue'] = 'Search the catalogue';
$string['searchplaceholder'] = 'Search by title or keyword';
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
$string['targetaudience'] = 'Target audience';
$string['theme'] = 'Theme';
$string['trainers'] = 'Trainers';
$string['validation'] = 'Institutional validation';
$string['waitingsince'] = 'Waiting since';
