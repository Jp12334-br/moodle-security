<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\quizaccess_sebsession\hook\process_attempt_guard::class, 'enforce'],
    ],
];
