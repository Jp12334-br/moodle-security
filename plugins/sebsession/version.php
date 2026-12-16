<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

$plugin->component = 'quizaccess_sebsession';
$plugin->version = 2026110803;
$plugin->requires = 2026042000;
$plugin->maturity = MATURITY_ALPHA;
$plugin->release = '0.3.0';
$plugin->dependencies = [
    'quizaccess_seb' => 2026042000,
];
