<?php
defined('MOODLE_INTERNAL') || die();
$tasks = [[
    'classname' => '\local_exam_seb\task\cleanup_launches', 'blocking' => 0,
    'minute' => '*/5', 'hour' => '*', 'day' => '*', 'month' => '*', 'dayofweek' => '*',
]];
