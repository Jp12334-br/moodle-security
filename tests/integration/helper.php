<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
$action = $argv[1] ?? '';
if ($action === 'key') {
    echo \quizaccess_seb\config_key::generate(stream_get_contents(STDIN))->get_hash();
    exit;
}
$data = json_decode(stream_get_contents(STDIN), true);
$fixture = json_decode(file_get_contents('/tmp/seb-http-fixture.json'), true);
$user = $DB->get_record('user', ['id' => $fixture['userid']], '*', MUST_EXIST);
if (!str_starts_with($user->username, 'sebhttp')) { throw new RuntimeException('Invalid fixture'); }
if ($action === 'inspect') {
    $a = $DB->get_record('quiz_attempts', ['id' => $data['attempt'], 'userid' => $user->id], '*', MUST_EXIST);
    echo json_encode(['state' => $a->state, 'guard' => $DB->get_field('quizaccess_sebsession', 'state', ['attemptid'=>$a->id])]);
    exit;
}
if ($action === 'expire') {
    $DB->set_field('local_exam_seb_launch', 'expires', time() - 1,
        ['tokenhash' => hash('sha256', $data['token']), 'userid' => $user->id]);
} elseif ($action === 'suspend') {
    $DB->set_field('user', 'suspended', (int)$data['value'], ['id' => $user->id]);
}
echo 'OK';
