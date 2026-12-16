<?php
// This file is part of Moodle - http://moodle.org/

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);

require_login($course);

$file = \local_exam_seb\installer_repository::get_file();
if (!$file) {
    throw new moodle_exception('installerunavailable', 'local_exam_seb');
}

\core\session\manager::write_close();
send_stored_file($file, 0, 0, true, ['filename' => $file->get_filename()]);
