<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_exam_seb', get_string('pluginname', 'local_exam_seb'));

    $settings->add(new admin_setting_heading(
        'local_exam_seb/installerheading',
        get_string('installerheading', 'local_exam_seb'),
        get_string('installerheading_desc', 'local_exam_seb'),
    ));

    $settings->add(new admin_setting_configstoredfile(
        'local_exam_seb/installer',
        get_string('installer', 'local_exam_seb'),
        get_string('installer_desc', 'local_exam_seb'),
        'installer',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.exe']],
    ));

    $settings->add(new admin_setting_heading(
        'local_exam_seb/policyheading',
        get_string('policyheading', 'local_exam_seb'),
        get_string('policyheading_desc', 'local_exam_seb'),
    ));

    $ADMIN->add('localplugins', $settings);
}
