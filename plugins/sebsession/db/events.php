<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\\mod_quiz\\event\\attempt_started',
        'callback' => '\\quizaccess_sebsession\\observer::attempt_started',
    ],
    [
        'eventname' => '\\mod_quiz\\event\\attempt_submitted',
        'callback' => '\\quizaccess_sebsession\\observer::attempt_finished',
    ],
    [
        'eventname' => '\\mod_quiz\\event\\attempt_deleted',
        'callback' => '\\quizaccess_sebsession\\observer::attempt_deleted',
    ],
];
