<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Apply Moodle Security defaults when the plugin is installed.
 */
function xmldb_local_exam_seb_install(): void {
    global $DB;

    // The Moodle Security launcher replaces Moodle's native launch/config buttons.
    set_config('showseblinks', '', 'quizaccess_seb');

    $table = new xmldb_table('quizaccess_seb_quizsettings');
    if ($DB->get_manager()->table_exists($table)) {
        $DB->set_field_select(
            'quizaccess_seb_quizsettings',
            'showsebdownloadlink',
            0,
            'requiresafeexambrowser <> :disabled',
            ['disabled' => 0],
        );
    }

    // On a fresh site, local plugins are installed before quiz access rules.
    // The image entrypoint finishes these defaults after all plugin tables exist.
    if ($DB->get_manager()->table_exists(new xmldb_table('quizaccess_seb_template'))) {
        \local_exam_seb\canonical_template::install_or_update();
        \local_exam_seb\policy::apply_to_all();
    }
}
