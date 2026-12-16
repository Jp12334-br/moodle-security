<?php
require_once(__DIR__ . '/../../config.php');
$cmid = required_param('cmid', PARAM_INT);
$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
require_login($cm->course, false, $cm);
require_sesskey();
if (\local_exam_seb\attempt_limit::reached($cmid, (int)$USER->id)) {
    redirect(\local_exam_seb\completion::course_url((int)$cm->course),
        get_string('attemptlimitreached', 'local_exam_seb'), null, \core\output\notification::NOTIFY_WARNING);
}
$token = \local_exam_seb\launch_service::issue($cmid);
$url = new moodle_url('/local/exam_seb/launch_config.php', ['cmid' => $cmid, 'token' => $token]);
$url->set_scheme(is_https() ? 'sebs' : 'seb');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=utf-8');
echo '<!doctype html><html><meta charset="utf-8"><title>Safe Exam Browser</title><body><a id="open-seb" href="'
    . $url->out() . '">' . get_string('launchquizbutton', 'local_exam_seb') . '</a>';
echo html_writer::tag('p', get_string('keepopen', 'local_exam_seb'));
$statusurl = (new moodle_url('/local/exam_seb/run_status.php', ['token' => $token, 'sesskey' => sesskey()]))->out(false);
echo '<script>(function(){let busy=false;async function check(){if(busy)return;busy=true;try{const r=await fetch('
    . json_encode($statusurl) . ',{credentials:"same-origin",cache:"no-store"});if(r.ok){const s=await r.json();if(s.state==="finished"){location.replace(s.courseurl);}}}catch(e){}finally{busy=false;}}'
    . 'setInterval(check,2000);addEventListener("focus",check);document.addEventListener("visibilitychange",check);'
    . 'location.href=' . json_encode($url->out(false)) . ';})();</script></body></html>';
