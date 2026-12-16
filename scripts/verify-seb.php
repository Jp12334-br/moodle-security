<?php
// Integration checks use temporary records and remove them before exiting.
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
use local_exam_seb\validation_service as validation;
use local_exam_seb\verification_config as verification;
use quizaccess_sebsession\guard;

function ensure_seb(bool $result, string $label): void {
    if (!$result) { throw new RuntimeException($label); }
    mtrace('OK: ' . $label);
}
$generator = new testing_data_generator();
$course = null; $user = null;
try {
    \core\session\manager::set_user(get_admin());
    $suffix = bin2hex(random_bytes(5));
    $course = $generator->create_course(['shortname' => 'seb-check-' . $suffix, 'fullname' => 'Temporary SEB integration check']);
    $user = $generator->create_user(['username' => 'sebcheck' . $suffix,
        'firstname' => 'Integration', 'lastname' => 'Check', 'email' => 'check@example.invalid']);
    $generator->enrol_user($user->id, $course->id, 'student');
    $quiz = $generator->create_module('quiz', ['course' => $course->id, 'name' => 'SEB check',
        'seb_requiresafeexambrowser' => \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE,
        'seb_templateid' => get_config('local_exam_seb', 'canonicaltemplateid'),
        'proctoringrequired' => 1, 'documentcapture' => 1]);
    $plain = $generator->create_module('quiz', ['course' => $course->id, 'name' => 'Standard quiz']);
    \local_exam_seb\policy::apply_to_cmid($quiz->cmid);
    ensure_seb(\local_exam_seb\course_service::has_seb_quiz($course->id), 'SEB course detection');
    $templateid = (int)get_config('local_exam_seb', 'canonicaltemplateid');
    $settings = \quizaccess_seb\seb_quiz_settings::get_record(['cmid' => $quiz->cmid]);
    $plist = new \quizaccess_seb\property_list($settings->get_config());
    ensure_seb($plist->get_element_value('allowVideoCapture') === true, 'SEB camera enabled for proctoring');
    ensure_seb($plist->get_element_value('allowQuit') === true
        && $plist->get_element_value('hashedQuitPassword') === hash('sha256', '12334'),
        'SEB quit control requires password 12334');
    ensure_seb($plist->get_element_value('startURL') === $CFG->wwwroot . '/mod/quiz/view.php?id=' . $quiz->cmid,
        'SEB configuration targets the exact quiz');
    ensure_seb($plist->get_element_value('quitURL') === $CFG->wwwroot . '/local/exam_seb/quit.php', 'Exact HTTPS quit URL present in native configuration');
    ensure_seb($plist->get_element_value('quitURLRestart') === false, 'SEB closes instead of restarting after submission');
    $token = validation::create_token($user->id);
    ensure_seb(validation::create_token($user->id) === $token, 'Refreshing a tab preserves the pending token');
    ensure_seb(verification::user_for_token($token, $course->id)->id == $user->id, 'Token bound to active enrolled user');
    $xml = verification::build($course->id, $token);
    ensure_seb(\quizaccess_seb\helper::is_valid_seb_config($xml), 'Generated verification XML is valid');
    $key = \quizaccess_seb\config_key::generate($xml)->get_hash();
    $header = hash('sha256', verification::start_url($course->id, $token) . $key);
    ensure_seb(verification::valid_request($course->id, $token, $header), 'Config Key handshake accepted');
    ensure_seb(!verification::valid_request($course->id, $token, str_repeat('0', 64)), 'Fake Config Key rejected');
    validation::consume_token($token);
    ensure_seb(validation::get_user_by_token($token) === null, 'Consumed token cannot be reused');
    $token = validation::create_token($user->id);
    set_user_preference('local_exam_seb_verify_token_exp', time() - 1, $user->id);
    ensure_seb(validation::get_user_by_token($token) === null, 'Expired token rejected');
    validation::record($user->id);
    ensure_seb(validation::is_valid($user->id), '30-day preparation pass recorded');
    set_user_preference('local_exam_seb_valid_until', time() + 3 * DAYSECS, $user->id);
    ensure_seb(validation::is_expiring_soon($user->id), 'Renewal warning');
    validation::invalidate($user->id);
    ensure_seb(!validation::is_valid($user->id), 'Pass revocation');

    \core\session\manager::set_user($user);
    require_once($CFG->dirroot . '/mod/quiz/accessrule/proctoring/rule.php');
    $quizobj = \mod_quiz\quiz_settings::create($quiz->id, $user->id);
    $rule = quizaccess_proctoring::make($quizobj, time(), false);
    ensure_seb($rule !== null, 'Proctoring attached to SEB quiz');
    ensure_seb($rule->is_preflight_check_required(null), 'A new attempt always validates preflight, including direct POST');
    ensure_seb(!$rule->is_preflight_check_required(123), 'An existing attempt does not repeat preflight');
    $errors = $rule->validate_preflight_check(['proctoring' => 1], [], [], null);
    ensure_seb(!empty($errors), 'Missing document blocks a new attempt');
    $captureid = $DB->insert_record('quizaccess_proctoring_document_captures', (object)[
        'courseid' => $course->id, 'quizid' => $plain->cmid, 'userid' => $user->id,
        'attemptid' => 0, 'documentpicture' => 'integration-check', 'timemodified' => time(),
    ]);
    ensure_seb(!empty($rule->validate_preflight_check(['proctoring' => 1], [], [], null)),
        'Document from another quiz cannot satisfy preflight');
    $DB->set_field('quizaccess_proctoring_document_captures', 'quizid', $quiz->cmid, ['id' => $captureid]);
    ensure_seb(empty($rule->validate_preflight_check(['proctoring' => 1], [], [], null)),
        'Pending capture accepted when attempt ID is still null');
    $DB->delete_records('quizaccess_proctoring_document_captures', ['id' => $captureid]);
    $attempts = [];
    foreach ([$plain, $quiz, $quiz] as $index => $activity) {
        $context = context_module::instance($activity->cmid);
        $usage = question_engine::make_questions_usage_by_activity('mod_quiz', $context);
        $usage->set_preferred_behaviour('deferredfeedback');
        question_engine::save_questions_usage_by_activity($usage);
        $attempts[] = $DB->insert_record('quiz_attempts', (object)[
            'quiz' => $activity->id, 'userid' => $user->id, 'uniqueid' => $usage->get_id(),
            'attempt' => $index + 1, 'layout' => '', 'state' => 'inprogress', 'preview' => 0,
            'timestart' => time(), 'timemodified' => time(), 'timefinish' => 0,
        ]);
    }
    ensure_seb(guard::check_attempt($attempts[0], $user->id) === false, 'Standard quiz is never blocked by SEB guard');
    guard::register_attempt($attempts[1]);
    ensure_seb(guard::open_page($attempts[1], $user->id, 'attempt.php'), 'Initial page entry accepted once');
    ensure_seb(guard::check_attempt($attempts[1], $user->id, true) === false, 'Original session and heartbeat accepted');
    $DB->set_field('quizaccess_sebsession', 'lastheartbeat', time() - 31, ['attemptid' => $attempts[1]]);
    ensure_seb(guard::check_attempt($attempts[1], $user->id) !== false, 'Interrupted attempt closed');
    ensure_seb($DB->get_field('quiz_attempts', 'state', ['id' => $attempts[1]]) === 'finished',
        'Interrupted attempt is submitted and graded');
    guard::register_attempt($attempts[2]);
    $DB->set_field('quizaccess_sebsession', 'sessionhash', 'other-session', ['attemptid' => $attempts[2]]);
    ensure_seb(guard::check_attempt($attempts[2], $user->id) !== false, 'Different session locked');
    $DB->set_field('quiz', 'attempts', 1, ['id' => $quiz->id]);
    ensure_seb(\local_exam_seb\attempt_limit::reached($quiz->cmid, $user->id),
        'Attempt limit is detected before an SEB launch or automatic start');
    guard::remove_attempt($attempts[2]);
    ensure_seb(!guard::is_active($attempts[2], $user->id), 'Attempt reset clears guard state');
    $DB->set_field('quizaccess_seb_quizsettings', 'requiresafeexambrowser', 1, ['quizid' => $quiz->id]);
    $DB->set_field('quizaccess_seb_quizsettings', 'templateid', 0, ['quizid' => $quiz->id]);
    \local_exam_seb\policy::apply_to_cmid($quiz->cmid);
    ensure_seb((int)$DB->get_field('quizaccess_seb_quizsettings', 'requiresafeexambrowser', ['quizid' => $quiz->id]) === 1,
        'Existing real attempts preserve their SEB configuration');
    $DB->set_field('quiz_attempts', 'preview', 1, ['quiz' => $quiz->id]);
    \local_exam_seb\policy::apply_to_cmid($quiz->cmid);
    ensure_seb((int)$DB->get_field('quizaccess_seb_quizsettings', 'templateid', ['quizid' => $quiz->id]) === $templateid,
        'Preview-only quizzes adopt the integrated template');
    $cached = \quizaccess_seb\seb_quiz_settings::get_by_quiz_id($quiz->id);
    ensure_seb((int)$cached->get('templateid') === $templateid, 'Native SEB settings cache follows template migration');
    $direct = new \quizaccess_seb\seb_quiz_settings($cached->get('id'));
    ensure_seb(\quizaccess_seb\seb_quiz_settings::get_config_key_by_quiz_id($quiz->id) === $direct->get_config_key(),
        'Cached Config Key matches the generated configuration');
    mtrace('SEB integration checks completed.');
} finally {
    \core\session\manager::set_user(get_admin());
    if ($course) { delete_course($course, false); }
    if ($user) { delete_user($user); }
}
