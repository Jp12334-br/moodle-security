<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\\core\\event\\course_module_created',
        'callback' => '\\local_exam_seb\\observer::course_module_changed',
    ],
    [
        'eventname' => '\\core\\event\\course_module_updated',
        'callback' => '\\local_exam_seb\\observer::course_module_changed',
    ],
    [
        'eventname' => '\\mod_quiz\\event\\attempt_deleted',
        'callback' => '\\local_exam_seb\\observer::attempt_deleted',
    ],
];
