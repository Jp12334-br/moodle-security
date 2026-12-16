<?php
require_once(__DIR__ . '/../../config.php');
use local_exam_seb\validation_service;
use local_exam_seb\verification_config;
$courseid = optional_param('courseid', 0, PARAM_INT);
$token = optional_param('token', '', PARAM_ALPHANUM);
$quit = optional_param('quit', 0, PARAM_INT);
$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/exam_seb/verify_client.php'));
$PAGE->set_title(get_string('verifypagetitle', 'local_exam_seb'));
$PAGE->set_heading(get_string('verifypagetitle', 'local_exam_seb'));
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
if ($quit === 1) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('verifyclosing', 'local_exam_seb'), 'info');
    echo $OUTPUT->footer();
    exit;
}
$user = verification_config::user_for_token($token, $courseid);
$header = trim($_SERVER['HTTP_X_SAFEEXAMBROWSER_CONFIGKEYHASH'] ?? '');
if (!$user || !verification_config::valid_request($courseid, $token, $header)) {
    http_response_code(403);
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('verifynotfromseb', 'local_exam_seb'), 'error');
    echo $OUTPUT->footer();
    exit;
}
$lock = \core\lock\lock_config::get_lock_factory('local_exam_seb')->get_lock('verify_' . $user->id, 10);
if (!$lock) { throw new moodle_exception('locktimeout'); }
try {
    if (!verification_config::user_for_token($token, $courseid)) { throw new moodle_exception('invalidtoken'); }
    validation_service::consume_token($token);
    validation_service::record((int)$user->id);
} finally { $lock->release(); }
// A preparation token never authenticates the user into Moodle.
$quiturl = (new moodle_url('/local/exam_seb/verify_client.php', ['courseid' => $courseid, 'quit' => 1]))->out(false);
echo $OUTPUT->header();
echo $OUTPUT->notification(get_string('verifysuccess', 'local_exam_seb'), 'success');
echo html_writer::tag('p', get_string('verifyvaliduntil', 'local_exam_seb', userdate(validation_service::get_expiry((int)$user->id))));
echo html_writer::link($quiturl, get_string('verifyclosing', 'local_exam_seb'), ['class' => 'btn btn-primary']);
echo '<script>setTimeout(function(){location.href=' . json_encode($quiturl) . ';},2000);</script>';
echo $OUTPUT->footer();
