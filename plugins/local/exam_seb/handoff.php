<?php
require_once(__DIR__ . '/../../config.php');
$cmid = required_param('cmid', PARAM_INT);
$token = required_param('token', PARAM_ALPHANUM);
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
$user = \local_exam_seb\launch_service::consume($token, $cmid);
if (!$user) {
    http_response_code(403); exit(get_string('handoffdenied', 'local_exam_seb'));
}
// Never copy the original browser cookie. Moodle creates a fresh, rotated session.
$SESSION = new stdClass();
complete_user_login($user);
unset($SESSION->wantsurl);
\local_exam_seb\launch_service::activate($token, $cmid);
redirect(\local_exam_seb\launch_service::native_config_url($cmid));
