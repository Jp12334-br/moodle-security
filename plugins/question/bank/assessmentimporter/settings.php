<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Administrative settings. @package qbank_assessmentimporter */
defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig && $settings) {
    $component = 'qbank_assessmentimporter';
    $settings->add(new admin_setting_configtext(
        "$component/engineurl",
        get_string('engineurl', $component),
        get_string('engineurl_desc', $component),
        '',
        PARAM_URL,
    ));
    $settings->add(new admin_setting_configcheckbox(
        "$component/enablefallback",
        get_string('enablefallback', $component),
        get_string('enablefallback_desc', $component),
        0,
    ));
}
