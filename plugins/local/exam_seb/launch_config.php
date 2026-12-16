<?php
require_once(__DIR__ . '/../../config.php');
$cmid = required_param('cmid', PARAM_INT);
$token = required_param('token', PARAM_ALPHANUM);
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
if (!\local_exam_seb\launch_service::resolve($token, $cmid)) {
    http_response_code(403); exit(get_string('handoffdenied', 'local_exam_seb'));
}
$xml = \local_exam_seb\launch_service::config($cmid, $token);
\core\session\manager::write_close();
header('Content-Type: application/seb');
header('Content-Disposition: attachment; filename="exam-login.seb"');
echo $xml;
