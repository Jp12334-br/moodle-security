<?php
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_login(); require_sesskey();
$token = required_param('token', PARAM_ALPHANUM);
if (!preg_match('/^[a-f0-9]{64}$/', $token)) { http_response_code(403); exit; }
$run = $DB->get_record('local_exam_seb_launch', ['tokenhash' => hash('sha256', $token), 'userid' => $USER->id]);
$source = \core\session\manager::get_session_by_sid(session_id());
if (!$run || (int)$run->originsessionid !== (int)$source->id) { http_response_code(403); exit; }
if ($run->attemptid && $run->state === 'active') {
    \quizaccess_sebsession\guard::expire_stale((int)$run->attemptid);
    $run = $DB->get_record('local_exam_seb_launch', ['id' => $run->id], '*', MUST_EXIST);
}
$cm = get_coursemodule_from_id('quiz', $run->cmid, 0, false, MUST_EXIST);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
echo json_encode(['state' => $run->state, 'courseurl' => \local_exam_seb\completion::course_url($cm->course)]);
