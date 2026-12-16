<?php
require_once(__DIR__ . '/../../config.php');
$attemptid = required_param('attempt', PARAM_INT);
$attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);
if ((int)$attempt->userid !== (int)$USER->id) { http_response_code(403); exit; }
$state = $DB->get_field('quizaccess_sebsession', 'state', ['attemptid' => $attemptid]);
$finished = $attempt->state === 'finished' && $state === 'finished';
if (!$finished && $state !== 'locked' && $attempt->state !== 'finished') { http_response_code(409); exit; }
$courseurl = \local_exam_seb\completion::course_url($cm->course);
$quiz = \mod_quiz\quiz_settings::create($cm->instance);
if (!\local_exam_seb\hook\strict_access::valid_client($quiz)) { redirect($courseurl); }
$SESSION->local_exam_seb_return_course = (int)$cm->course;
$PAGE->set_context(context_module::instance($cm->id));
$PAGE->set_url(\local_exam_seb\completion::result_url($attemptid));
$PAGE->set_title(get_string($finished ? 'submittedtitle' : 'closedtitle', 'local_exam_seb'));
$PAGE->set_heading($PAGE->title);
header('Cache-Control: no-store, private');
echo $OUTPUT->header();
echo $OUTPUT->heading($PAGE->title);
echo html_writer::tag('p', get_string($finished ? 'submittedmessage' : 'closedmessage', 'local_exam_seb'));
if ($finished) {
    $quiturl = \local_exam_seb\completion::quit_url();
    echo html_writer::link($quiturl, get_string('quitseb', 'local_exam_seb'), ['class' => 'btn btn-primary', 'id' => 'seb-quit']);
    echo '<script>setTimeout(function(){location.replace(' . json_encode($quiturl) . ');},800);</script>';
}
echo $OUTPUT->footer();
