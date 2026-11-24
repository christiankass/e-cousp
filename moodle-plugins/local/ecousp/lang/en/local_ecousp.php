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
$string['allcountries'] = 'All countries';
$string['any'] = 'Any';
$string['applyaction'] = 'Apply';
$string['applyfilters'] = 'Apply filters';
$string['availableactions'] = 'Available actions';
$string['backtonational'] = 'Back to the global view';
$string['browsethemes'] = 'Browse by theme';
$string['bycountry'] = 'By country';
$string['bycourse'] = 'By course';
$string['byprovince'] = 'By province (DRC)';
$string['catalogue'] = 'Course catalogue';
$string['catalogue_intro'] = 'Courses validated by the COUSP. Sign in to see the courses assigned to you.';
$string['catalogue_menu'] = 'Catalogue';
$string['cataloguesheet'] = 'Catalogue sheet';
$string['cataloguesheet_help'] = 'This information is shown in the catalogue once the course is published.';
$string['certificate_awardedto'] = 'Awarded to';
$string['certificate_date'] = 'Date of completion';
$string['certificate_download'] = 'Download PDF';
$string['certificate_duration'] = 'Duration';
$string['certificate_forcourse'] = 'for successfully completing the course';
$string['certificate_hours'] = '{$a} h';
$string['certificate_hoursminutes'] = '{$a->h} h {$a->m} min';
$string['certificate_message_body'] = 'Hello {$a->firstname},

Congratulations: you have completed the course "{$a->course}". Your certificate of completion is ready.

Download the certificate (PDF): {$a->downloadurl}

Certificate number: {$a->code}
Anyone can check that it is genuine here: {$a->verifyurl}

The e-COUSP RDC team';
$string['certificate_message_subject'] = 'Your certificate: {$a->course}';
$string['certificate_minutes'] = '{$a} min';
$string['certificate_notavailable'] = 'This certificate is not available. Your certificates are in My space.';
$string['certificate_number'] = 'Certificate no.';
$string['certificate_platform'] = 'Platform';
$string['certificate_title'] = 'Certificate of completion';
$string['certificate_verifyhint'] = 'Verify authenticity';
$string['certificates_count'] = '{$a} certificate(s)';
$string['certificates_intro'] = 'Every certificate issued. A revoked certificate shows as revoked on the public verification page: {$a}';
$string['certificates_none'] = 'No certificate yet.';
$string['certificates_reason'] = 'Reason for revocation';
$string['certificates_reasonrequired'] = 'Give the reason for the revocation.';
$string['certificates_register'] = 'Certificate register';
$string['certificates_restore'] = 'Restore';
$string['certificates_restored'] = 'The certificate is valid again.';
$string['certificates_revoke'] = 'Revoke';
$string['certificates_revoked'] = 'The certificate is revoked.';
$string['certificates_search'] = 'Name, course or number';
$string['certificates_status_revoked'] = 'Revoked';
$string['certificates_status_valid'] = 'Valid';
$string['certissuer'] = 'Issuing body';
$string['certissuer_default'] = 'Institut national de santé publique (INSP)
Centre des opérations d\'urgence de santé publique, RDC';
$string['certissuer_desc'] = 'Printed at the top of the certificate, next to the logo. First line in bold, the others below it.';
$string['certsignatoryname'] = 'Signatory name';
$string['certsignatoryname_default'] = 'Christian Ngandu';
$string['certsignatoryname_desc'] = 'Printed under the signature line. Leave empty to print only the position.';
$string['certsignatorytitle'] = 'Signatory position';
$string['certsignatorytitle_default'] = 'Coordonnateur du COUSP, INSP';
$string['certsignatorytitle_desc'] = 'Printed under the signature line.';
$string['cohortdescription'] = 'Learners whose profile province is {$a}. Filled automatically by e-COUSP from the user profile: change the province in the profile, not here.';
$string['cohortname'] = 'Province: {$a}';
$string['commentrequired'] = 'A comment is required for this action.';
$string['confidentiality'] = 'Confidentiality';
$string['confidentiality_help'] = 'Classification of the content. Restricted content must only be shared with authorised people.';
$string['confidentiality_internal'] = 'Internal';
$string['confidentiality_public'] = 'Public';
$string['confidentiality_restricted'] = 'Restricted';
$string['continuecourse'] = 'Continue the course';
$string['countries'] = 'Countries';
$string['coursecount'] = '{$a} course(s)';
$string['courseincludes'] = 'This course includes';
$string['currencies'] = 'Allowed currencies';
$string['currencies_desc'] = 'Comma-separated ISO 4217 codes accepted for paid courses.';
$string['currentstate'] = 'Current state:';
$string['dashboard_country'] = 'Country dashboard';
$string['dashboard_global'] = 'Global dashboard';
$string['dashboard_nodata'] = 'No learner enrolment yet.';
$string['dashboard_noprovince'] = 'Your profile has no province yet. Fill in the province of your profile to see the dashboard of your province.';
$string['dashboard_provincial'] = 'Provincial dashboard';
$string['dashboards'] = 'Dashboards';
$string['dashboards_menu'] = 'Learner tracking';
$string['description'] = 'About this course';
$string['difficulty'] = 'Level';
$string['difficulty_advanced'] = 'Advanced';
$string['difficulty_beginner'] = 'Beginner';
$string['difficulty_intermediate'] = 'Intermediate';
$string['drcprovinces'] = 'Provinces of the DRC';
$string['duedate'] = 'Due date';
$string['duration'] = 'Estimated duration';
$string['ecousp:approve'] = 'Approve, publish and archive courses';
$string['ecousp:managecertificates'] = 'Manage the certificate register';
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
$string['field_ecousporganisation'] = 'Organisation';
$string['field_ecousporganisation_desc'] = 'Ministry, provincial health division, health zone, international organisation, partner or other organisation you work for.';
$string['field_ecouspprovince'] = 'Province';
$string['field_ecouspprovince_desc'] = 'For people working in the Democratic Republic of the Congo: the province where you work. It places you in the cohort of your province and in its dashboard. Leave empty if you work in another country.';
$string['field_ecouspservice'] = 'Service';
$string['field_ecouspservice_desc'] = 'Service, unit or programme within your organisation.';
$string['filters'] = 'Filters';
$string['followup'] = 'Learners to follow up';
$string['followup_download'] = 'Download the full list';
$string['followup_intro'] = 'Enrolled learners who have not completed the course and either have not opened it for {$a} days or are past the end or due date.';
$string['followup_none'] = 'No learner to follow up.';
$string['followup_truncated'] = 'The {$a->shown} longest silences are shown out of {$a->total}. Download the list to see all of them.';
$string['history'] = 'Validation history';
$string['idleprovinces'] = 'No learner yet: {$a}.';
$string['inactivitydays'] = 'Inactivity threshold (days)';
$string['inactivitydays_desc'] = 'A learner who has not opened a course they have not completed for this many days is listed as inactive in the dashboards.';
$string['includes_certificate'] = 'Certificate on completion';
$string['includes_mobile'] = 'Access on mobile and low bandwidth';
$string['invalidtransition'] = 'The action "{$a->action}" is not allowed when the course is in state "{$a->state}".';
$string['kpi_completed'] = 'Completion rate';
$string['kpi_enrolments'] = 'Enrolments';
$string['kpi_enrolments_hint'] = 'learner enrolments in courses';
$string['kpi_inactive'] = 'Inactive';
$string['kpi_inactive_hint'] = 'no access for {$a} days';
$string['kpi_late'] = 'Late';
$string['kpi_late_hint'] = 'past the end or due date';
$string['kpi_learners'] = 'Learners';
$string['kpi_learners_hint'] = 'enrolled in at least one course';
$string['kpi_ofenrolments'] = '{$a} enrolment(s)';
$string['kpi_started'] = 'Started';
$string['languages'] = 'Language';
$string['languages_en'] = 'English';
$string['languages_fr'] = 'French';
$string['languages_fren'] = 'French and English';
$string['lastupdated'] = 'Updated {$a}';
$string['learner'] = 'Learner';
$string['learnercount'] = '{$a} learners';
$string['learnercount_one'] = '1 learner';
$string['location'] = 'Country or province';
$string['messageprovider:certificateissued'] = 'Certificate of completion available';
$string['modality'] = 'Format';
$string['modality_blended'] = 'Blended';
$string['modality_inperson'] = 'In-person complement';
$string['modality_online'] = 'Online';
$string['modality_virtualclass'] = 'Virtual class';
$string['modulecount'] = '{$a} modules';
$string['myspace'] = 'My space';
$string['myspace_certificate_date'] = 'Earned on {$a}';
$string['myspace_certificate_linkedin'] = 'Add to LinkedIn';
$string['myspace_certificate_number'] = 'No. {$a}';
$string['myspace_certificate_verify'] = 'Verification link';
$string['myspace_certificates'] = 'My certificates';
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
$string['myspace_stat_certificates'] = 'Certificates';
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
$string['nocountry'] = 'Country not set';
$string['nocourses'] = 'No course matches these criteria.';
$string['nohistory'] = 'This course has not been submitted for validation yet.';
$string['noprovince'] = 'Province not set';
$string['passwordhint'] = '{$a->length} characters minimum, with {$a->rules}.';
$string['passwordhint_and'] = 'and';
$string['passwordhint_digit'] = 'a digit';
$string['passwordhint_length'] = '{$a} characters minimum.';
$string['passwordhint_lower'] = 'a lowercase letter';
$string['passwordhint_symbol'] = 'a symbol (* - #)';
$string['passwordhint_upper'] = 'a capital letter';
$string['pluginname'] = 'e-COUSP RDC';
$string['privacy:metadata:audit'] = 'Log of sensitive workflow and financial actions.';
$string['privacy:metadata:audit:action'] = 'The action performed.';
$string['privacy:metadata:audit:timecreated'] = 'When the action was performed.';
$string['privacy:metadata:audit:userid'] = 'The user who performed the action.';
$string['privacy:metadata:certificate'] = 'Certificates of completion issued to the learner.';
$string['privacy:metadata:certificate:code'] = 'The public number of the certificate.';
$string['privacy:metadata:certificate:courseid'] = 'The completed course.';
$string['privacy:metadata:certificate:fullname'] = 'The holder\'s name printed on the certificate.';
$string['privacy:metadata:certificate:timecompleted'] = 'Date the course was completed.';
$string['privacy:metadata:certificate:userid'] = 'The holder of the certificate.';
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
$string['profilecategory'] = 'COUSP';
$string['programme'] = 'Course programme';
$string['progresspercent'] = '{$a}% complete';
$string['queue'] = 'Courses awaiting my validation';
$string['queueempty'] = 'No course is waiting for you.';
$string['reason'] = 'Reason';
$string['reason_inactive'] = 'Inactive';
$string['reason_late'] = 'Late';
$string['reason_notstarted'] = 'Not started';
$string['resetfilters'] = 'Clear filters';
$string['results'] = 'Results';
$string['reviewcomment'] = 'Comment';
$string['reviewcomment_help'] = 'Explain your decision. A comment is required to reject, revise, archive or restore a course.';
$string['role_ecousp_pedagogicallead'] = 'COUSP pedagogical lead';
$string['role_ecousp_pedagogicallead_desc'] = 'Validates and approves courses, manages programmes and certification rules, views national and provincial statistics.';
$string['role_ecousp_provcoordinator'] = 'Provincial training coordinator';
$string['role_ecousp_provcoordinator_desc'] = 'Follows the learners of their province: participation, completion and learners to follow up. Assign it at system level; the province is the one of their profile.';
$string['role_ecousp_reviewer'] = 'Scientific reviewer';
$string['role_ecousp_reviewer_desc'] = 'Carries out the technical or scientific review of courses submitted for validation.';
$string['searchcatalogue'] = 'Search the catalogue';
$string['searchplaceholder'] = 'Search by title or keyword';
$string['settings_certificates'] = 'Certificates';
$string['settings_certificates_desc'] = 'A certificate is issued automatically when Moodle marks a course as completed. Its QR code leads to the public verification page.';
$string['settings_dashboards'] = 'Dashboards';
$string['settings_dashboards_desc'] = 'Figures shown to the pedagogical lead (national) and to provincial coordinators (their province).';
$string['settings_payments'] = 'Payments';
$string['settings_payments_desc'] = 'Payments only apply to courses open to the public or to external professionals. Internal staff and authorised partners are enrolled free of charge.';
$string['show'] = 'Show';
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
$string['task_issuecertificates'] = 'Issue missing certificates of completion';
$string['task_syncprovincecohorts'] = 'Synchronise the provincial cohorts';
$string['theme'] = 'Theme';
$string['trainers'] = 'Trainers';
$string['validation'] = 'Institutional validation';
$string['verify_another'] = 'Check another number';
$string['verify_checkedat'] = 'Checked in the e-COUSP register on {$a}.';
$string['verify_codehelp'] = 'Ten letters and digits, at the bottom right of the certificate, next to the QR code.';
$string['verify_codelabel'] = 'Certificate number';
$string['verify_course'] = 'Course';
$string['verify_date'] = 'Date of completion';
$string['verify_duration'] = 'Duration';
$string['verify_holder'] = 'Holder';
$string['verify_how'] = 'How to check';
$string['verify_how1'] = 'Scan the QR code of the certificate with a phone: this page opens with the result.';
$string['verify_how2'] = 'Or enter the number printed next to the QR code.';
$string['verify_how3'] = 'Compare the name and course shown with those on the document presented to you.';
$string['verify_issuedby'] = 'Certificates are issued by {$a} on the e-COUSP RDC platform when a learner completes a course.';
$string['verify_issuer'] = 'Issued by';
$string['verify_number'] = 'Number';
$string['verify_revoked'] = 'Certificate revoked';
$string['verify_revoked_desc'] = 'This certificate was issued, then revoked on {$a}. It is no longer valid.';
$string['verify_submit'] = 'Check';
$string['verify_title'] = 'Verify a certificate';
$string['verify_unknown'] = 'No certificate has this number';
$string['verify_unknown_desc'] = 'Check what you typed: ten characters, for example 7KQ2M-XH4PD. Numbers never use 0, 1, I, L or O.';
$string['verify_valid'] = 'Genuine certificate';
$string['verify_valid_desc'] = 'This certificate was issued on e-COUSP RDC and is valid.';
$string['view'] = 'View';
$string['waitingsince'] = 'Waiting since';
$string['enrolpaid'] = 'Pay and enrol';
$string['enrolpaid_note'] = 'M-Pesa, Orange Money, Airtel Money or bank card. Access opens as soon as the payment is confirmed.';
$string['myspace_payment_follow'] = 'Follow the payment';
$string['myspace_payment_receipt'] = 'Receipt';
$string['myspace_payment_test'] = 'Test';
$string['myspace_payments'] = 'My payments';
$string['price'] = 'Price';
$string['price_help'] = 'Price of the course for paid or mixed access. It is applied to the "Enrolment on payment" method of the course, which uses the COUSP payment account. A course with paid access can no longer be joined for free (self enrolment is turned off).';
$string['price_noaccount'] = 'No payment account exists yet. Create one in Site administration > General > Payments > Payment accounts.';
$string['price_required'] = 'Enter a price greater than zero for a paid course.';
