<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Manual-review report for document captures made before quiz attempts.
 *
 * @package    quizaccess_proctoring
 * @copyright  2026
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$cmid = required_param('cmid', PARAM_INT);

list($course, $cm) = get_course_and_cm_from_cmid($cmid, 'quiz');
require_login($course, true, $cm);

$context = context_module::instance($cmid, MUST_EXIST);
require_capability('quizaccess/proctoring:viewreport', $context);

$url = new moodle_url('/mod/quiz/accessrule/proctoring/documentreport.php', [
    'courseid' => $courseid,
    'cmid' => $cmid,
]);
$backurl = new moodle_url('/mod/quiz/accessrule/proctoring/report.php', [
    'courseid' => $courseid,
    'cmid' => $cmid,
]);

$PAGE->set_url($url);
$PAGE->set_pagelayout('course');
$PAGE->set_title(get_string('documentcapturesreport', 'quizaccess_proctoring'));
$PAGE->set_heading($course->fullname . ': ' . get_string('documentcapturesreport', 'quizaccess_proctoring'));
$PAGE->navbar->add(get_string('quizaccess_proctoring', 'quizaccess_proctoring'), $backurl);
$PAGE->navbar->add(get_string('documentcapturesreport', 'quizaccess_proctoring'), $url);

$sql = "SELECT dc.id, dc.userid, dc.attemptid, dc.documentpicture, dc.timemodified,
               u.firstname, u.lastname, u.email
          FROM {quizaccess_proctoring_document_captures} dc
          JOIN {user} u ON u.id = dc.userid
         WHERE dc.courseid = :courseid
           AND dc.quizid = :cmid
      ORDER BY dc.timemodified DESC";
$captures = $DB->get_records_sql($sql, ['courseid' => $courseid, 'cmid' => $cmid]);

echo $OUTPUT->header();
echo $OUTPUT->single_button($backurl, get_string('back', 'quizaccess_proctoring'), 'get');

if (!$captures) {
    echo $OUTPUT->notification(get_string('nodocumentcaptures', 'quizaccess_proctoring'), 'notifymessage');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('user', 'quizaccess_proctoring'),
    get_string('email', 'quizaccess_proctoring'),
    get_string('attemptnumber', 'quizaccess_proctoring'),
    get_string('dateverified', 'quizaccess_proctoring'),
    get_string('documentcapturephoto', 'quizaccess_proctoring'),
];
$table->attributes['class'] = 'generaltable';

foreach ($captures as $capture) {
    $userurl = new moodle_url('/user/view.php', ['id' => $capture->userid, 'course' => $courseid]);
    $imageurl = new moodle_url($capture->documentpicture);
    $image = html_writer::link($imageurl, html_writer::empty_tag('img', [
        'src' => $imageurl,
        'alt' => get_string('documentcapturephoto', 'quizaccess_proctoring'),
        'width' => 160,
        'loading' => 'lazy',
    ]));
    $table->data[] = [
        html_writer::link($userurl, fullname($capture)),
        s($capture->email),
        (int)$capture->attemptid,
        userdate($capture->timemodified),
        $image,
    ];
}

echo html_writer::tag('p', get_string('documentcapturesreportdesc', 'quizaccess_proctoring'));
echo html_writer::table($table);
echo $OUTPUT->footer();
