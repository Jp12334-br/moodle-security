<?php
// This file is part of Moodle - http://moodle.org/

define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../../../config.php');

$attemptid = required_param('attempt', PARAM_INT);
require_sesskey();

$attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], '*', MUST_EXIST);
$quiz = $DB->get_record('quiz', ['id' => $attempt->quiz], '*', MUST_EXIST);
$cm = get_coursemodule_from_instance('quiz', $quiz->id, $quiz->course, false, MUST_EXIST);
$course = get_course($quiz->course);

require_login($course, false, $cm);
if ((int) $attempt->userid !== (int) $USER->id) {
    throw new required_capability_exception(context_module::instance($cm->id), 'mod/quiz:attempt', 'nopermissions', '');
}

$lease = optional_param('lease', '', PARAM_ALPHANUM);
$record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid]);
if (!$record || $lease === '' || !hash_equals((string)$record->pagelease, $lease)) {
    http_response_code(409); echo json_encode(['ok' => false]); exit;
}
$message = \quizaccess_sebsession\guard::check_attempt($attemptid, (int) $USER->id, true);
$result = ['ok' => $message === false];
if ($message !== false) {
    http_response_code(409);
    $result['message'] = $message;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($result);
die;
