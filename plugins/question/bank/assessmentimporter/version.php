<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Plugin release metadata. @package qbank_assessmentimporter */
defined('MOODLE_INTERNAL') || die();

$plugin->component = 'qbank_assessmentimporter';
$plugin->version = 2026121002;
$plugin->requires = 2026042004.04;
$plugin->release = '0.1.3';
$plugin->maturity = MATURITY_ALPHA;
$plugin->dependencies = ['qformat_xml' => ANY_VERSION];
