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

namespace local_ecousp\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use local_ecousp\course_builder;

/**
 * One form per kind of activity a trainer adds: lesson, video, document, link, quiz, assignment.
 *
 * Custom data: kind, editing (true when changing an existing lesson, video or link),
 * editoroptions (lesson text editor).
 *
 * @package    local_ecousp
 * @copyright  2026 COUSP RDC
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class activity_form extends \moodleform {
    /** @var int Questions shown when the quiz form opens. */
    public const QUESTIONS = 3;

    /**
     * Form definition.
     */
    protected function definition(): void {
        $mform = $this->_form;
        $kind = $this->_customdata['kind'];
        $editing = !empty($this->_customdata['editing']);

        foreach (['id' => 0, 'section' => 0, 'cmid' => 0] as $name => $default) {
            $mform->addElement('hidden', $name, $default);
            $mform->setType($name, PARAM_INT);
        }
        $mform->addElement('hidden', 'kind', $kind);
        $mform->setType('kind', PARAM_ALPHA);

        $mform->addElement('text', 'name', get_string('builder_activity_name', 'local_ecousp'), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        switch ($kind) {
            case 'lesson':
                $mform->addElement(
                    'editor',
                    'content_editor',
                    get_string('builder_lesson_content', 'local_ecousp'),
                    ['rows' => 18],
                    $this->_customdata['editoroptions']
                );
                $mform->setType('content_editor', PARAM_RAW);
                $mform->addRule('content_editor', null, 'required', null, 'client');
                $mform->addHelpButton('content_editor', 'builder_lesson_content', 'local_ecousp');
                break;
            case 'video':
                $mform->addElement(
                    'url',
                    'url',
                    get_string('builder_video_url', 'local_ecousp'),
                    ['size' => 60],
                    ['usefilepicker' => false]
                );
                $mform->setType('url', PARAM_RAW_TRIMMED);
                $mform->addRule('url', null, 'required', null, 'client');
                $mform->addHelpButton('url', 'builder_video_url', 'local_ecousp');
                $mform->addElement(
                    'editor',
                    'content_editor',
                    get_string('builder_video_notes', 'local_ecousp'),
                    ['rows' => 6],
                    ['maxfiles' => 0, 'autosave' => false]
                );
                $mform->setType('content_editor', PARAM_RAW);
                break;
            case 'link':
                $mform->addElement(
                    'url',
                    'url',
                    get_string('builder_link_url', 'local_ecousp'),
                    ['size' => 60],
                    ['usefilepicker' => false]
                );
                $mform->setType('url', PARAM_RAW_TRIMMED);
                $mform->addRule('url', null, 'required', null, 'client');
                break;
            case 'file':
                $mform->addElement('filemanager', 'files', get_string('builder_file_file', 'local_ecousp'), null, [
                    'maxfiles' => 1,
                    'subdirs' => 0,
                    'maxbytes' => 50 * 1024 * 1024,
                    'accepted_types' => ['document', 'presentation', 'spreadsheet', '.pdf', 'image', 'audio', 'video'],
                ]);
                $mform->addRule('files', null, 'required', null, 'client');
                $mform->addHelpButton('files', 'builder_file_file', 'local_ecousp');
                break;
            case 'assign':
                $mform->addElement(
                    'date_time_selector',
                    'duedate',
                    get_string('builder_assign_duedate', 'local_ecousp'),
                    ['optional' => true]
                );
                $mform->addElement('text', 'grade', get_string('builder_assign_grade', 'local_ecousp'), ['size' => 4]);
                $mform->setType('grade', PARAM_INT);
                $mform->setDefault('grade', 20);
                break;
            case 'quiz':
                $this->quiz_fields();
                break;
        }

        if ($kind !== 'lesson') {
            $label = $kind === 'assign' ? 'builder_assign_instructions' : 'builder_activity_intro';
            $mform->addElement('textarea', 'intro', get_string($label, 'local_ecousp'), ['rows' => $kind === 'assign' ? 6 : 3,
                'cols' => 60]);
            $mform->setType('intro', PARAM_TEXT);
            if ($kind === 'assign') {
                $mform->addRule('intro', null, 'required', null, 'client');
            }
        }

        $mform->addElement(
            'advcheckbox',
            'required',
            get_string('builder_required', 'local_ecousp'),
            get_string('builder_required_' . $kind, 'local_ecousp')
        );
        $mform->setDefault('required', $kind === 'link' ? 0 : 1);

        $this->add_action_buttons(true, get_string(
            $editing ? 'savechanges' : 'builder_add_' . $kind,
            $editing ? 'moodle' : 'local_ecousp'
        ));
    }

    /**
     * Quiz settings and multiple choice questions, typed one by one.
     */
    protected function quiz_fields(): void {
        $mform = $this->_form;
        $mform->addElement('text', 'passpercent', get_string('builder_quiz_pass', 'local_ecousp'), ['size' => 4]);
        $mform->setType('passpercent', PARAM_INT);
        $mform->setDefault('passpercent', 70);
        $mform->addElement(
            'select',
            'attempts',
            get_string('builder_quiz_attempts', 'local_ecousp'),
            [0 => get_string('unlimited')] + array_combine(range(1, 5), range(1, 5))
        );
        $mform->setType('attempts', PARAM_INT);
        $mform->addElement('text', 'timelimit', get_string('builder_quiz_timelimit', 'local_ecousp'), ['size' => 4]);
        $mform->setType('timelimit', PARAM_INT);
        $mform->setDefault('timelimit', 0);
        $mform->addHelpButton('timelimit', 'builder_quiz_timelimit', 'local_ecousp');

        $letters = range('A', 'Z');
        $group = [];
        $group[] = $mform->createElement('header', 'qhdr', get_string('builder_quiz_question', 'local_ecousp', '{no}'));
        $group[] = $mform->createElement(
            'textarea',
            'qtext',
            get_string('builder_quiz_qtext', 'local_ecousp'),
            ['rows' => 2, 'cols' => 60]
        );
        $choices = [];
        for ($i = 0; $i < course_builder::ANSWERS; $i++) {
            $group[] = $mform->createElement('text', 'qanswer' . $i, get_string(
                'builder_quiz_answer',
                'local_ecousp',
                $letters[$i]
            ), ['size' => 50]);
            $choices[$i] = $letters[$i];
        }
        $group[] = $mform->createElement('select', 'qcorrect', get_string('builder_quiz_correct', 'local_ecousp'), $choices);
        $group[] = $mform->createElement(
            'textarea',
            'qfeedback',
            get_string('builder_quiz_feedback', 'local_ecousp'),
            ['rows' => 2, 'cols' => 60]
        );
        $options = ['qtext' => ['type' => PARAM_TEXT], 'qcorrect' => ['type' => PARAM_INT],
            'qfeedback' => ['type' => PARAM_TEXT], 'qhdr' => ['expanded' => true]];
        for ($i = 0; $i < course_builder::ANSWERS; $i++) {
            $options['qanswer' . $i] = ['type' => PARAM_TEXT];
        }
        $this->repeat_elements(
            $group,
            self::QUESTIONS,
            $options,
            'qcount',
            'qadd',
            2,
            get_string('builder_quiz_addquestions', 'local_ecousp'),
            true
        );
    }

    /**
     * Questions typed in the quiz form, in the shape {@see course_builder::to_gift()} reads.
     *
     * @param \stdClass $data
     * @return array
     */
    public static function questions(\stdClass $data): array {
        $questions = [];
        foreach ((array) ($data->qtext ?? []) as $i => $text) {
            $answers = [];
            for ($a = 0; $a < course_builder::ANSWERS; $a++) {
                $answers[] = $data->{'qanswer' . $a}[$i] ?? '';
            }
            $questions[] = [
                'text' => $text,
                'answers' => $answers,
                'correct' => (int) ($data->qcorrect[$i] ?? 0),
                'feedback' => $data->qfeedback[$i] ?? '',
            ];
        }
        return $questions;
    }

    /**
     * Check the values.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files): array {
        $errors = parent::validation($data, $files);
        $kind = $this->_customdata['kind'];
        if (trim((string) ($data['name'] ?? '')) === '') {
            $errors['name'] = get_string('required');
        }
        if (in_array($kind, ['video', 'link'], true)) {
            $url = trim((string) ($data['url'] ?? ''));
            if (!preg_match('#^https?://#i', $url) || clean_param($url, PARAM_URL) === '') {
                $errors['url'] = get_string('builder_badurl', 'local_ecousp');
            }
        }
        if ($kind === 'assign') {
            $grade = (int) ($data['grade'] ?? 0);
            if ($grade < 1 || $grade > 100) {
                $errors['grade'] = get_string('builder_assign_gradeerror', 'local_ecousp');
            }
        }
        if ($kind === 'quiz') {
            $pass = (int) ($data['passpercent'] ?? 0);
            if ($pass < 0 || $pass > 100) {
                $errors['passpercent'] = get_string('builder_quiz_passerror', 'local_ecousp');
            }
            $valid = 0;
            foreach ((array) ($data['qtext'] ?? []) as $i => $text) {
                $answers = 0;
                for ($a = 0; $a < course_builder::ANSWERS; $a++) {
                    $answers += trim((string) ($data['qanswer' . $a][$i] ?? '')) === '' ? 0 : 1;
                }
                $correct = (int) ($data['qcorrect'][$i] ?? 0);
                if (trim((string) $text) === '') {
                    if ($answers) {
                        $errors['qtext[' . $i . ']'] = get_string('builder_quiz_notext', 'local_ecousp');
                    }
                    continue;
                }
                if ($answers < 2) {
                    $errors['qanswer0[' . $i . ']'] = get_string('builder_quiz_twoanswers', 'local_ecousp');
                } else if (trim((string) ($data['qanswer' . $correct][$i] ?? '')) === '') {
                    $errors['qcorrect[' . $i . ']'] = get_string('builder_quiz_emptycorrect', 'local_ecousp');
                } else {
                    $valid++;
                }
            }
            if (!$valid && empty($errors)) {
                $errors['qtext[0]'] = get_string('builder_quiz_noquestion', 'local_ecousp');
            }
        }
        return $errors;
    }
}
