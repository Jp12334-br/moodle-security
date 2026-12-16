<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Creates synthetic fixtures on a disposable Moodle site. */
define('CLI_SCRIPT', true);
require('/var/www/html/config.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/questionlib.php');
require_once($CFG->dirroot . '/user/lib.php');
$CFG->noemailever = true;

$admin = get_admin();
\core\session\manager::set_user($admin);
if (($argv[1] ?? '') === 'assert') {
    $courseid = (int)$argv[2];
    $quiz = $DB->get_record('quiz', ['course' => $courseid, 'name' => 'Assessment smoke'], '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('quiz', $quiz->id, $courseid, false, MUST_EXIST);
    $marks = array_column($DB->get_records('quiz_slots', ['quizid' => $quiz->id], 'slot ASC'), 'maxmark');
    $expected = [3.5, 0.0, 2.0, 1.0];
    if ((int)$cm->visible !== 0 || array_map('floatval', $marks) !== $expected || (float)$quiz->sumgrades !== 6.5) {
        throw new RuntimeException('Unexpected quiz visibility or slot weights');
    }
    $context = \context_module::instance((int)$argv[3]);
    $questions = $DB->get_records_sql(
        "SELECT q.id, q.qtype, q.questiontext
           FROM {question} q
           JOIN {question_versions} v ON q.id = v.questionid
           JOIN {question_bank_entries} e ON v.questionbankentryid = e.id
           JOIN {question_categories} c ON c.id = e.questioncategoryid
          WHERE c.contextid = ?
       ORDER BY q.id",
        [$context->id],
    );
    $types = array_values(array_column($questions, 'qtype'));
    if ($types !== ['multichoice', 'essay', 'truefalse', 'multichoice', 'multichoice', 'essay']) {
        throw new RuntimeException('Unexpected question type sequence: ' . implode(',', $types));
    }
    $essay = array_values($questions)[1];
    if (!str_contains($essay->questiontext, '&lt;script&gt;')) {
        throw new RuntimeException('Escaped source text did not survive the XML import');
    }
    $pdfq = array_values($questions)[4];
    $files = get_file_storage()->get_area_files($context->id, 'question', 'questiontext', $pdfq->id, 'id', false);
    $answers = $DB->get_records('question_answers', ['question' => $pdfq->id], 'id');
    $answerid = reset($answers)->id;
    $answerfiles = get_file_storage()->get_area_files($context->id, 'question', 'answer', $answerid, 'id', false);
    if (count($files) !== 1 || count($answerfiles) !== 1) {
        throw new RuntimeException('Moodle lost a statement or alternative image');
    }
    echo "Verified Moodle question bank, quiz weights, hidden quiz and images\n";
    exit;
}

$course = create_course((object)[
    'category' => 1, 'fullname' => 'Assessment smoke ' . bin2hex(random_bytes(3)),
    'shortname' => 'assessment-smoke-' . bin2hex(random_bytes(3)), 'visible' => 1,
]);
$PAGE->set_context(\context_course::instance($course->id));
$module = $DB->get_record('modules', ['name' => 'qbank'], '*', MUST_EXIST);
$bank = add_moduleinfo((object)[
    'module' => $module->id, 'modulename' => 'qbank', 'section' => 0,
    'visible' => 1, 'name' => 'Assessment smoke bank', 'intro' => '', 'introformat' => FORMAT_HTML,
], $course);
$context = \context_module::instance($bank->coursemodule);
question_get_default_category($context->id, true);
$manual = enrol_get_plugin('manual');
$instances = array_filter(enrol_get_instances($course->id, true), static fn($instance) => $instance->enrol === 'manual');
$instance = reset($instances);
if (!$instance) {
    throw new RuntimeException('The disposable course needs manual enrolment');
}
$newuser = static function (string $role) use ($manual, $instance, $DB, $CFG): \stdClass {
    $username = 'smoke-' . $role . '-' . bin2hex(random_bytes(4));
    $userid = user_create_user((object)[
        'username' => $username, 'password' => getenv('MOODLE_ADMIN_PASSWORD'),
        'firstname' => 'Assessment', 'lastname' => ucfirst($role),
        'email' => "$username@example.invalid", 'confirmed' => 1, 'auth' => 'manual',
        'mnethostid' => $CFG->mnet_localhost_id,
    ]);
    $roleid = $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
    $manual->enrol_user($instance, $userid, $roleid);
    return $DB->get_record('user', ['id' => $userid], '*', MUST_EXIST);
};
$teacher = $newuser('editingteacher');
$student = $newuser('student');
\core\session\manager::set_user($teacher);
$pdfitem = file_get_unused_draft_itemid();
get_file_storage()->create_file_from_pathname([
    'contextid' => \context_user::instance($teacher->id)->id, 'component' => 'user', 'filearea' => 'draft',
    'itemid' => $pdfitem, 'filepath' => '/', 'filename' => 'assessment.pdf',
], '/tmp/assessment-fixture.pdf');
echo json_encode([
    'course' => $course->id, 'cmid' => $bank->coursemodule, 'pdfitem' => $pdfitem,
    'teacher' => $teacher->username, 'student' => $student->username,
], JSON_THROW_ON_ERROR);
