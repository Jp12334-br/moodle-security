<?php
define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../../../config.php');
require_login(); require_sesskey();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); exit; }
$attemptid = required_param('attempt', PARAM_INT);
$lease = required_param('lease', PARAM_ALPHANUM);
$page = required_param('page', PARAM_ALPHA);
if (!in_array($page, ['attempt', 'summary'], true)) { http_response_code(400); exit; }
$nonce = \quizaccess_sebsession\guard::transition($attemptid, (int)$USER->id, $lease, $page . '.php', true);
if ($nonce === false) { http_response_code(409); exit; }
header('Content-Type: application/json');
echo json_encode(['nonce' => $nonce]);
