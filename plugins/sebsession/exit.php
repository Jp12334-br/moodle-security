<?php
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../../../config.php');
require_login(); require_sesskey();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$attemptid = required_param('attempt', PARAM_INT);
$lease = required_param('lease', PARAM_ALPHANUM);
\quizaccess_sebsession\guard::leave_page($attemptid, (int)$USER->id, $lease);
header('Content-Type: application/json');
echo json_encode(['ok' => true]);
