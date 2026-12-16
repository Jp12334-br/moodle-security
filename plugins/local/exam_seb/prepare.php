<?php
require_once(__DIR__ . '/../../config.php');
$cmid = required_param('cmid', PARAM_INT);
$cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
$course = get_course($cm->course);
require_login($course, false, $cm);
require_capability('mod/quiz:view', context_module::instance($cmid));
if (!\local_exam_seb\course_service::cm_requires_seb($cmid)) {
    redirect(new moodle_url('/mod/quiz/view.php', ['id' => $cmid]));
}
$PAGE->set_context(context_module::instance($cmid));
$PAGE->set_cm($cm, $course);
$PAGE->set_url(new moodle_url('/local/exam_seb/prepare.php', ['cmid' => $cmid]));
$PAGE->set_title(get_string('prepareexam', 'local_exam_seb'));
$PAGE->set_heading($course->fullname);
echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('prepareexam', 'local_exam_seb'));
echo html_writer::tag('p', get_string('strictrequired', 'local_exam_seb'));
echo $OUTPUT->footer();
