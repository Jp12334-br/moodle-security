<?php
require_once(__DIR__ . '/../../config.php');
use local_exam_seb\verification_config;
$courseid = required_param('courseid', PARAM_INT);
$token = required_param('token', PARAM_ALPHANUM);
if (!verification_config::user_for_token($token, $courseid)) {
    http_response_code(403);
    exit('Invalid or expired verification link. Return to the course and reload the page.');
}
$content = verification_config::build($courseid, $token);
\core\session\manager::write_close();
header('Content-Type: application/seb');
header('Content-Disposition: attachment; filename="exam-verify.seb"');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('Content-Length: ' . strlen($content));
echo $content;
