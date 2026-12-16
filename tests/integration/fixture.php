<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
\core\session\manager::set_user(get_admin());
if (($argv[1] ?? '') === 'cleanup') {
    if (!file_exists('/tmp/seb-http-fixture.json')) { exit(0); }
    $data = json_decode(file_get_contents('/tmp/seb-http-fixture.json'), true);
    $c = get_course($data['courseid']);
    if (!str_starts_with($c->shortname, 'seb-http-')) { throw new RuntimeException('Not a test course'); }
    delete_course($data['courseid'], false);
    delete_user($DB->get_record('user', ['id' => $data['userid']], '*', MUST_EXIST));
    unlink('/tmp/seb-http-fixture.json');
    echo "Temporary HTTP fixture removed.\n";
    exit;
}
$g = new testing_data_generator();
$suffix = bin2hex(random_bytes(5));
$password = 'Aa1!' . bin2hex(random_bytes(12));
$course = $g->create_course(['shortname' => 'seb-http-' . $suffix, 'fullname' => 'Temporary browser integration check']);
$user = $g->create_user(['username' => 'sebhttp' . $suffix, 'password' => $password,
    'firstname' => 'Integration', 'lastname' => 'Check', 'email' => 'check@example.invalid']);
file_put_contents('/tmp/seb-http-fixture.json', json_encode(['courseid'=>$course->id, 'userid'=>$user->id]));
$g->enrol_user($user->id, $course->id, 'student');
$quiz = $g->create_module('quiz', ['course' => $course->id, 'name' => 'Protected assessment',
    'seb_requiresafeexambrowser' => \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE,
    'seb_templateid' => get_config('local_exam_seb', 'canonicaltemplateid'),
    'proctoringrequired' => 1, 'documentcapture' => 1]);
$context = context_course::instance($course->id);
$categoryid = $DB->insert_record('question_categories', (object)[
    'name' => 'Integration questions', 'contextid' => $context->id, 'info' => '',
    'infoformat' => FORMAT_HTML, 'stamp' => make_unique_id_code(), 'parent' => 0, 'sortorder' => 999,
]);
$feedback = ['text' => '', 'format' => FORMAT_HTML, 'itemid' => 0];
$form = (object)['category' => $categoryid . ',' . $context->id, 'name' => 'Integration question',
    'questiontext' => ['text' => 'Two plus two equals four.', 'format' => FORMAT_HTML, 'itemid' => 0],
    'generalfeedback' => $feedback, 'defaultmark' => 1, 'penalty' => 1,
    'correctanswer' => 1, 'feedbacktrue' => $feedback, 'feedbackfalse' => $feedback];
$question = question_bank::get_qtype('truefalse')->save_question((object)['qtype' => 'truefalse'], $form);
quiz_add_quiz_question($question->id, $quiz);
$DB->set_field('quiz', 'sumgrades', 1, ['id' => $quiz->id]);
\local_exam_seb\policy::apply_to_cmid($quiz->cmid);
$plain = $g->create_module('quiz', ['course' => $course->id, 'name' => 'Unprotected assessment']);
$close = $g->create_module('quiz', ['course' => $course->id, 'name' => 'No resume check',
    'seb_requiresafeexambrowser' => \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE,
    'seb_templateid' => get_config('local_exam_seb', 'canonicaltemplateid')]);
quiz_add_quiz_question($question->id, $close); $DB->set_field('quiz', 'sumgrades', 1, ['id'=>$close->id]);
\local_exam_seb\policy::apply_to_cmid($close->cmid);
$exit = $g->create_module('quiz', ['course' => $course->id, 'name' => 'Exit beacon check',
    'seb_requiresafeexambrowser' => \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE,
    'seb_templateid' => get_config('local_exam_seb', 'canonicaltemplateid')]);
quiz_add_quiz_question($question->id, $exit); $DB->set_field('quiz', 'sumgrades', 1, ['id'=>$exit->id]);
\local_exam_seb\policy::apply_to_cmid($exit->cmid);
$token = \local_exam_seb\validation_service::create_token($user->id);
$xml = \local_exam_seb\verification_config::build($course->id, $token);
$key = \quizaccess_seb\config_key::generate($xml)->get_hash();
$starturl = \local_exam_seb\verification_config::start_url($course->id, $token);
$data = ['courseid' => $course->id, 'userid' => $user->id, 'username' => $user->username,
    'closecmid'=>$close->cmid, 'exitcmid'=>$exit->cmid, 'plaincmid' => $plain->cmid, 'password' => $password, 'cmid' => $quiz->cmid, 'quizid' => $quiz->id,
    'quizkey' => \quizaccess_seb\seb_quiz_settings::get_config_key_by_quiz_id($quiz->id),
    'starturl' => $starturl, 'hash' => hash('sha256', $starturl . $key)];
file_put_contents('/tmp/seb-http-fixture.json', json_encode($data));
echo "Temporary HTTP fixture created.\n";
