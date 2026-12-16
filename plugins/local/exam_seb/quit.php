<?php
require_once(__DIR__ . '/../../config.php');
// SEB normally intercepts this configured URL and quits before making an HTTP request.
require_login();
$courseid = (int)($SESSION->local_exam_seb_return_course ?? SITEID);
unset($SESSION->local_exam_seb_return_course);
redirect(\local_exam_seb\completion::course_url($courseid));
