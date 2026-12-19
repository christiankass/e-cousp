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
$string['cataloguesheet_accesslocked'] = 'This course has been submitted for validation: its access type, confidentiality and price can only be changed by the platform team.';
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
$string['dashboard_noprovince'] = 'No province is assigned to your coordinator account yet. An administrator sets it in your profile (COUSP province field): ask them to do so.';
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
$string['myspace_editcourse'] = 'Manage course';
$string['myspace_editprofile'] = 'Complete my profile';
$string['myspace_empty_learn'] = 'You are not following any course yet. Pick one in the catalogue: enrolment in free courses is immediate.';
$string['myspace_empty_teach'] = 'You have no course yet. Click “Create a course” to start: you build it module by module, then submit it for validation.';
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
$string['privacy:metadata:preference:coordinatorprovince'] = 'Province whose dashboard a provincial coordinator may see, assigned by an administrator.';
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
$string['share_description'] = 'Certified courses in French and English for health workers and outbreak response teams, in the DRC and beyond. Learn online, at your own pace, and get a verifiable certificate.';
$string['share_imagealt'] = 'e-COUSP, the public health emergency training platform of the National Institute of Public Health (INSP), DRC.';
$string['share_title'] = '{$a}: public health emergency training';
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

// Trainer space without site administration (0.9.0).
$string['award_notenrolled'] = 'This person is not enrolled in the course.';
$string['builder_activity_intro'] = 'Short description (optional)';
$string['builder_activity_name'] = 'Title';
$string['builder_activitycount'] = '{$a} activity(ies)';
$string['builder_add'] = 'Add:';
$string['builder_add_assign'] = 'Add the assignment';
$string['builder_add_file'] = 'Add the document';
$string['builder_add_lesson'] = 'Add the lesson';
$string['builder_add_link'] = 'Add the link';
$string['builder_add_quiz'] = 'Create the quiz';
$string['builder_add_video'] = 'Add the video';
$string['builder_addsection'] = 'Add a module';
$string['builder_assign_duedate'] = 'Due date';
$string['builder_assign_grade'] = 'Graded out of';
$string['builder_assign_gradeerror'] = 'Enter a maximum grade between 1 and 100.';
$string['builder_assign_instructions'] = 'Instructions';
$string['builder_badurl'] = 'Enter a full address starting with https://';
$string['builder_certmode'] = 'Issuing';
$string['builder_certmode_auto'] = 'Automatic when the learner has completed everything';
$string['builder_certmode_help'] = 'Issued by the trainer: you grade the learners on the "Learners and grades" page and issue the document yourself to those who passed.

Automatic: the document is issued as soon as the learner has read every required lesson and passed every required quiz. You can also issue it by hand.';
$string['builder_certmode_trainer'] = 'Issued by the trainer, after grading';
$string['builder_certrule_auto'] = '{$a}: automatic';
$string['builder_certrule_trainer'] = '{$a} issued by the trainer';
$string['builder_confirm_activity'] = 'Delete "{$a}"? The learners\' answers and grades for this activity will be lost.';
$string['builder_confirm_section'] = 'Delete the module "{$a}" and all its activities?';
$string['builder_course_catalogue'] = 'Catalogue presentation';
$string['builder_course_category'] = 'Theme';
$string['builder_course_certificate'] = 'Certificate or diploma';
$string['builder_course_create'] = 'Create the course';
$string['builder_course_created'] = 'The course is created. Now add your modules and contents.';
$string['builder_course_edit'] = 'Course sheet';
$string['builder_course_fullname'] = 'Course title';
$string['builder_course_general'] = 'The course';
$string['builder_course_hours'] = 'Estimated duration (hours)';
$string['builder_course_image'] = 'Cover photo';
$string['builder_course_image_help'] = 'JPG or PNG picture, ideally 960 × 600 pixels. Without a photo, a coloured cover is used.';
$string['builder_course_intro'] = 'Fill in the sheet of your course. It stays invisible to learners until the COUSP validates and publishes it.';
$string['builder_course_new'] = 'New course';
$string['builder_course_summary'] = 'Summary';
$string['builder_course_summary_help'] = 'Two to four sentences: what the course is for and what the learner will be able to do. Shown in the catalogue.';
$string['builder_deleted'] = '"{$a}" is deleted.';
$string['builder_doctype'] = 'Document issued';
$string['builder_edit_lesson'] = 'Edit the lesson';
$string['builder_edit_link'] = 'Edit the link';
$string['builder_edit_video'] = 'Edit the video';
$string['builder_file_file'] = 'File';
$string['builder_file_file_help'] = 'PDF, Word, PowerPoint, Excel, picture, audio or video, 50 MB at most. Prefer PDF: it opens on every phone.';
$string['builder_grade_assign'] = 'Grade';
$string['builder_help_assign'] = 'An assignment asks the learner to hand in work (text or file). You grade it from "Grade".';
$string['builder_help_file'] = 'Upload a reference document: course handout, protocol, technical sheet.';
$string['builder_help_lesson'] = 'Write the lesson here. You can use headings, lists, tables and pictures.';
$string['builder_help_link'] = 'Link to an external resource: WHO website, online guide, article.';
$string['builder_help_quiz'] = 'Write your multiple choice questions: the question, two to four answers and the right one. Marking is automatic.';
$string['builder_help_video'] = 'Paste the address of a YouTube or Vimeo video: it plays right in the lesson.';
$string['builder_kind_assign'] = 'Assignment';
$string['builder_kind_file'] = 'Document';
$string['builder_kind_lesson'] = 'Lesson';
$string['builder_kind_link'] = 'Link';
$string['builder_kind_quiz'] = 'Quiz';
$string['builder_kind_video'] = 'Video';
$string['builder_lastreject'] = 'Latest feedback from the reviewers:';
$string['builder_lesson_content'] = 'Lesson content';
$string['builder_lesson_content_help'] = 'Tip: 700 to 1,200 words per lesson, short paragraphs, readable on a phone. Cite your sources. No patient data.';
$string['builder_link_url'] = 'Address (URL)';
$string['builder_locked'] = 'This course is under validation or published: its content can no longer be changed. Ask for a revision from the Validation page.';
$string['builder_nosection'] = 'Your course is empty. Start by adding a module, then its lessons and quiz.';
$string['builder_notsimple'] = 'This activity is edited in the Moodle editor.';
$string['builder_preview'] = 'View as a learner';
$string['builder_questions'] = 'Questions';
$string['builder_quiz_addquestions'] = 'Add 2 questions';
$string['builder_quiz_answer'] = 'Answer {$a}';
$string['builder_quiz_attempts'] = 'Attempts allowed';
$string['builder_quiz_correct'] = 'Right answer';
$string['builder_quiz_emptycorrect'] = 'The chosen right answer is empty.';
$string['builder_quiz_feedback'] = 'Explanation shown after answering (optional)';
$string['builder_quiz_noquestion'] = 'Write at least one question.';
$string['builder_quiz_notext'] = 'Write the question.';
$string['builder_quiz_pass'] = 'Pass mark (%)';
$string['builder_quiz_passerror'] = 'Enter a percentage between 0 and 100.';
$string['builder_quiz_qtext'] = 'Question';
$string['builder_quiz_question'] = 'Question {$a}';
$string['builder_quiz_timelimit'] = 'Time limit (minutes)';
$string['builder_quiz_timelimit_help'] = '0 for no time limit.';
$string['builder_quiz_twoanswers'] = 'Give at least two answers.';
$string['builder_required'] = 'Required';
$string['builder_required_assign'] = 'The assignment must be handed in to complete the course';
$string['builder_required_file'] = 'The document must be opened to complete the course';
$string['builder_required_lesson'] = 'The lesson must be read to complete the course';
$string['builder_required_link'] = 'The link must be opened to complete the course';
$string['builder_required_quiz'] = 'The quiz must be passed to complete the course';
$string['builder_required_tag'] = 'Required';
$string['builder_required_video'] = 'The video must be opened to complete the course';
$string['builder_section_default'] = 'Module {$a}';
$string['builder_section_edit'] = 'Edit the module';
$string['builder_section_empty'] = 'This module is still empty.';
$string['builder_section_general'] = 'Introduction';
$string['builder_section_name'] = 'Module title';
$string['builder_section_summary'] = 'Module introduction (optional)';
$string['builder_sheet'] = 'Course sheet';
$string['builder_statehelp_approved'] = 'Approved: it will be published shortly.';
$string['builder_statehelp_archived'] = 'Archived: it is no longer offered to learners.';
$string['builder_statehelp_draft'] = 'Draft: build your modules and contents, then submit the course for validation. It stays invisible to learners until it is published.';
$string['builder_statehelp_published'] = 'Published: learners can enrol. To change the content, ask for a revision from the Validation page.';
$string['builder_statehelp_reviewed'] = 'Under pedagogical validation: the content cannot be changed during validation.';
$string['builder_statehelp_submitted'] = 'Submitted: the reviewers are checking your course. The content cannot be changed during validation.';
$string['builder_statehelp_validated'] = 'Under institutional approval: the content cannot be changed during validation.';
$string['builder_submit'] = 'Submit for validation';
$string['builder_submit_comment'] = 'Message to the reviewers (optional)';
$string['builder_submit_empty'] = 'Add at least one activity before submitting the course.';
$string['builder_submitted'] = 'The course is submitted. You will be told of the reviewers\' decision.';
$string['builder_title'] = 'Course workshop';
$string['builder_video_notes'] = 'Notes below the video (optional)';
$string['builder_video_url'] = 'Video address';
$string['builder_video_url_help'] = 'YouTube (https://www.youtube.com/watch?v=…) or Vimeo address. The video plays inside the platform.';
$string['certificate_grade'] = 'Grade';
$string['certificate_trainer'] = 'Trainer';
$string['diploma_title'] = 'Diploma';
$string['ecousp:issuecertificates'] = 'Issue the certificates and diplomas of a course';
$string['ecousp:managetrainers'] = 'Accept or refuse requests to become a trainer';
$string['learners_award'] = 'Issue';
$string['learners_awarded'] = '{$a->title} issued to {$a->name} (no. {$a->code}).';
$string['learners_correct'] = 'Grade';
$string['learners_gradeerror'] = 'A grade was not saved: enter a number between 0 and {$a}.';
$string['learners_gradehelp'] = 'The grade printed on the document is yours; without a grade from you, it is the final grade of the course.';
$string['learners_learner'] = 'Learner';
$string['learners_menu'] = 'Learners and grades';
$string['learners_none'] = 'No learner enrolled yet. Learners enrol from the catalogue once the course is published; you can also enrol them from Participants.';
$string['learners_printed'] = 'Printed grade: {$a}';
$string['learners_progress'] = 'Progress';
$string['learners_results'] = 'Results';
$string['learners_revoke_help'] = 'Document no. {$a} will show as revoked on the public verification page. You can issue a new one.';
$string['learners_revoke_title'] = 'Revoke the document of {$a}';
$string['learners_rule_auto'] = '{$a} issued automatically when the learner has completed everything. You can also issue it yourself.';
$string['learners_rule_trainer'] = 'Grade your learners, then issue the "{$a}" to those who passed.';
$string['learners_savegrades'] = 'Save the grades';
$string['learners_stat_complete'] = 'Completed everything';
$string['learners_stat_issued'] = 'Issued ({$a})';
$string['learners_tests'] = 'Tests and assignments';
$string['learners_title'] = 'Learners';
$string['learners_total'] = 'Final grade';
$string['learners_trainergrade'] = 'Trainer\'s grade';
$string['messageprovider:trainerdecision'] = 'Decision on my trainer request';
$string['messageprovider:trainerrequest'] = 'New trainer request';
$string['myspace_certificate_grade'] = 'Grade: {$a}';
$string['privacy:metadata:trainerreq'] = 'Requests to become a trainer.';
$string['privacy:metadata:trainerreq:courseidea'] = 'The course the person plans to create.';
$string['privacy:metadata:trainerreq:expertise'] = 'The fields of expertise given.';
$string['privacy:metadata:trainerreq:motivation'] = 'The motivation given.';
$string['privacy:metadata:trainerreq:organisation'] = 'The organisation given.';
$string['privacy:metadata:trainerreq:position'] = 'The job title given.';
$string['privacy:metadata:trainerreq:reviewcomment'] = 'The message attached to the decision.';
$string['privacy:metadata:trainerreq:status'] = 'The state of the request.';
$string['privacy:metadata:trainerreq:timecreated'] = 'The date of the request.';
$string['privacy:metadata:trainerreq:userid'] = 'The person asking to become a trainer.';
$string['role_ecousp_trainer'] = 'e-COUSP trainer';
$string['role_ecousp_trainer_desc'] = 'Trainer accepted by the COUSP: creates courses from My space, becomes their teacher, grades the learners and issues certificates or diplomas. Has no access to the site administration. Courses are visible only after validation.';
$string['trainer_alreadydecided'] = 'This request has already been decided.';
$string['trainer_become'] = 'Become a trainer';
$string['trainer_cannotrequest'] = 'You are already a trainer, or a request is already waiting.';
$string['trainer_courseidea'] = 'Course you would like to create';
$string['trainer_courseidea_help'] = 'A working title is enough, for example "Investigating a cholera outbreak".';
$string['trainer_expertise'] = 'Fields of expertise and experience';
$string['trainer_expertise_help'] = 'Your fields (surveillance, laboratory, IPC, logistics…), degrees and training experience.';
$string['trainer_intro'] = 'Trainers design and run the e-COUSP courses from their own space, without access to the platform administration.';
$string['trainer_invite_follow'] = 'See my request';
$string['trainer_invite_pending'] = 'Your request to become a trainer is being reviewed.';
$string['trainer_invite_text'] = 'Are you a public health expert? Offer your courses on e-COUSP.';
$string['trainer_invite_title'] = 'Teach on e-COUSP';
$string['trainer_motivation'] = 'Why do you want to teach on e-COUSP?';
$string['trainer_msg_approved_body'] = 'Hello {$a->firstname},

Your request is accepted: you are now a trainer on e-COUSP.
{$a->comment}

Create your first course from your trainer space:
{$a->url}';
$string['trainer_msg_approved_subject'] = 'You are a trainer on e-COUSP';
$string['trainer_msg_rejected_body'] = 'Hello {$a->firstname},

Your request to become a trainer was not accepted for now.

Reason: {$a->comment}

You can complete your request and send it again:
{$a->url}';
$string['trainer_msg_rejected_subject'] = 'Your trainer request on e-COUSP';
$string['trainer_msg_request_body'] = '{$a->name} ({$a->organisation}) asks to become a trainer.
Planned course: {$a->courseidea}

Review the request:
{$a->url}';
$string['trainer_msg_request_subject'] = 'Trainer request: {$a->name}';
$string['trainer_msg_revoked_body'] = 'Hello {$a->firstname},

Your right to create courses on e-COUSP has been withdrawn.

Reason: {$a->comment}

The courses you teach remain available. Contact the COUSP for any question.';
$string['trainer_msg_revoked_subject'] = 'Your trainer role on e-COUSP';
$string['trainer_norole'] = 'The "e-COUSP trainer" role does not exist: run the platform upgrade.';
$string['trainer_organisation'] = 'Organisation';
$string['trainer_pending_text'] = 'Request sent on {$a}. You will get a message as soon as the COUSP reviews it.';
$string['trainer_pending_title'] = 'Your request is being reviewed';
$string['trainer_position'] = 'Job title';
$string['trainer_rejected_notice'] = 'Your previous request was not accepted. Reason: {$a}. You can complete it and send it again.';
$string['trainer_revoked_notice'] = 'Your trainer role was withdrawn. Reason: {$a}. You can make a new request.';
$string['trainer_send'] = 'Send my request';
$string['trainer_sent'] = 'Your request is sent. The COUSP will answer by message.';
$string['trainer_space'] = 'Trainer space';
$string['trainer_step1'] = 'You send this request.';
$string['trainer_step2'] = 'The COUSP reviews it and answers by message.';
$string['trainer_step3'] = 'Once accepted, you create your courses from My space > Trainer space.';
$string['trainers_approve'] = 'Accept';
$string['trainers_approved'] = 'Request accepted: the person is now a trainer.';
$string['trainers_comment'] = 'Message to the person (required to refuse)';
$string['trainers_courses'] = '{$a} course(s)';
$string['trainers_decided'] = 'Recent refusals and withdrawals';
$string['trainers_intro'] = 'Accepted people become "e-COUSP trainer": they create their courses from My space, without administration access. Their courses go through the validation workflow before publication.';
$string['trainers_list'] = 'Trainers';
$string['trainers_none'] = 'No accepted trainer yet.';
$string['trainers_nopending'] = 'No request waiting.';
$string['trainers_pending'] = 'Waiting requests';
$string['trainers_reject'] = 'Refuse';
$string['trainers_rejected'] = 'Request refused. The person is told the reason.';
$string['trainers_revoke'] = 'Withdraw the role';
$string['trainers_revoked'] = 'The trainer role is withdrawn.';
$string['trainers_revokereason'] = 'Reason (sent to the person)';
$string['trainers_status_rejected'] = 'Refused';
$string['trainers_status_revoked'] = 'Role withdrawn';
$string['trainers_title'] = 'Trainer requests';
$string['verify_doctype'] = 'Document';
$string['trainers_grant'] = 'Make trainer';
$string['trainers_grant_help'] = 'The person must already have an e-COUSP account. They get a message and find their trainer space in My space.';
$string['trainers_grant_label'] = 'Make someone a trainer directly, by e-mail address';
$string['trainers_grant_notfound'] = 'No single account found with the address {$a}. The person must create an account first.';
$string['trainers_granted'] = 'The person is now a trainer.';
$string['diploma_number'] = 'Diploma no.';
$string['settings_signup'] = 'Sign-up';
$string['signupconfirmemail'] = 'Confirm the e-mail address of new accounts';
$string['signupconfirmemail_desc'] = 'When ticked, a new account must click the link in the confirmation e-mail before signing in. Untick it while the platform cannot send e-mails yet: accounts are then created and signed in straight away.';
