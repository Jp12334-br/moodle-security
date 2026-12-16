<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Downloads the fixed question slots of a quiz as Moodle XML. @package qbank_assessmentimporter */
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

use core_question\local\bank\helper;
use core_question\local\bank\question_version_status;
use mod_quiz\question\bank\qbank_helper;

$component = 'qbank_assessmentimporter';
$cmid = required_param('cmid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'quiz');
require_login($course, false, $cm);
helper::require_plugin_enabled($component);
$context = context_module::instance($cmid);
require_capability('mod/quiz:manage', $context);

$quizurl = new moodle_url('/mod/quiz/edit.php', ['cmid' => $cmid]);
$slots = qbank_helper::get_question_structure($cm->instance, $context);
if (!$slots) {
    redirect($quizurl, get_string('exportquizempty', $component), null, \core\output\notification::NOTIFY_WARNING);
}
usort($slots, static fn($left, $right) => $left->slot <=> $right->slot);
$questions = [];
foreach ($slots as $slot) {
    if (!empty($slot->random) || empty($slot->questionid)) {
        redirect($quizurl, get_string('exportquizrandom', $component), null, \core\output\notification::NOTIFY_WARNING);
    }
    $question = question_bank::load_question_data($slot->questionid);
    if ($slot->status === question_version_status::QUESTION_STATUS_HIDDEN || !question_has_capability_on($question, 'view')) {
        redirect($quizurl, get_string('exportquizrestricted', $component), null, \core\output\notification::NOTIFY_WARNING);
    }
    $question->status = $slot->status;
    $question->defaultmark = $slot->maxmark;
    $questions[] = $question;
}

$format = new qformat_xml();
$format->setCourse($course);
$format->setQuestions($questions);
$xml = $format->exportprocess();
send_file($xml, clean_filename($cm->name) . '.xml', 0, 0, true, true, 'application/xml');
