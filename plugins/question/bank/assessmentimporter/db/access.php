<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Capabilities. @package qbank_assessmentimporter */
defined('MOODLE_INTERNAL') || die();

$capabilities = [
    'qbank/assessmentimporter:import' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_MODULE,
        'riskbitmask' => RISK_SPAM | RISK_PERSONAL,
        'archetypes' => ['editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW],
    ],
];
