<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Quiz page actions. @package qbank_assessmentimporter */
defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\qbank_assessmentimporter\hook\quiz_actions::class, 'render'],
    ],
];
