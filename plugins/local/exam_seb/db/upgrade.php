<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for local_exam_seb.
 */
function xmldb_local_exam_seb_upgrade(int $oldversion): bool {
    if ($oldversion < 2026100901) {
        set_config('showseblinks', 'seb', 'quizaccess_seb');
        upgrade_plugin_savepoint(true, 2026100901, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100902) {
        upgrade_plugin_savepoint(true, 2026100902, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100903) {
        \local_exam_seb\canonical_template::install_or_update();
        \local_exam_seb\policy::apply_to_all();
        upgrade_plugin_savepoint(true, 2026100903, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100904) {
        upgrade_plugin_savepoint(true, 2026100904, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100905) {
        \local_exam_seb\canonical_template::install_or_update();
        \local_exam_seb\policy::apply_to_all();
        upgrade_plugin_savepoint(true, 2026100905, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100906) {
        upgrade_plugin_savepoint(true, 2026100906, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100907) {
        upgrade_plugin_savepoint(true, 2026100907, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100908) {
        \local_exam_seb\policy::apply_to_all();
        upgrade_plugin_savepoint(true, 2026100908, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100909) {
        upgrade_plugin_savepoint(true, 2026100909, 'local', 'exam_seb');
    }

    if ($oldversion < 2026100910) {
        upgrade_plugin_savepoint(true, 2026100910, 'local', 'exam_seb');
    }

    if ($oldversion < 2026101300) {
        global $DB;
        if ($DB->get_manager()->table_exists(new xmldb_table('quizaccess_seb_template'))) {
            \local_exam_seb\canonical_template::install_or_update();
            \local_exam_seb\policy::apply_to_all();
        }
        upgrade_plugin_savepoint(true, 2026101300, 'local', 'exam_seb');
    }

    if ($oldversion < 2026101901) {
        // Validation passes are stored in user_preferences – no schema change needed.
        upgrade_plugin_savepoint(true, 2026101901, 'local', 'exam_seb');
    }

    if ($oldversion < 2026102000) {
        // Adds verify_config endpoint and tokenized SEB launch handshake.
        upgrade_plugin_savepoint(true, 2026102000, 'local', 'exam_seb');
    }

    if ($oldversion < 2026110801) {
        global $DB;
        if (!$DB->get_manager()->table_exists(new xmldb_table('local_exam_seb_launch'))) {
            $DB->get_manager()->install_from_xmldb_file(__DIR__ . '/install.xml');
        }
        upgrade_plugin_savepoint(true, 2026110801, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110802) {
        global $DB;
        $manager = $DB->get_manager();
        $table = new xmldb_table('local_exam_seb_launch');
        $fields = [
            new xmldb_field('state', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL, null, 'issued'),
            new xmldb_field('attemptid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0),
            new xmldb_field('sessionhash', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, ''),
            new xmldb_field('finishedat', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, 0),
        ];
        foreach ($fields as $field) { if (!$manager->field_exists($table, $field)) { $manager->add_field($table, $field); } }
        upgrade_plugin_savepoint(true, 2026110802, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110803) {
        \local_exam_seb\canonical_template::install_or_update();
        upgrade_plugin_savepoint(true, 2026110803, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110804) {
        global $DB;
        $DB->execute("UPDATE {quizaccess_seb_quizsettings} settings
                         SET allowuserquitseb = :allowquit, quitpassword = :password
                       WHERE settings.requiresafeexambrowser <> :disabled
                         AND NOT EXISTS (
                             SELECT 1 FROM {quiz_attempts} attempts
                              WHERE attempts.quiz = settings.quizid AND attempts.preview = 0
                         )", [
            'allowquit' => 1,
            'password' => '12334',
            'disabled' => 0,
        ]);
        upgrade_plugin_savepoint(true, 2026110804, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110805) {
        // Bump the plugin revision so Moodle refreshes the AMD launcher in SEB.
        upgrade_plugin_savepoint(true, 2026110805, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110806) {
        upgrade_plugin_savepoint(true, 2026110806, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110807) {
        upgrade_plugin_savepoint(true, 2026110807, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110808) {
        // Remove the separate SEB test/configuration-download action from the learner flow.
        upgrade_plugin_savepoint(true, 2026110808, 'local', 'exam_seb');
    }
    if ($oldversion < 2026110809) {
        // Restore the guided validation status and installation manual in the learner flow.
        upgrade_plugin_savepoint(true, 2026110809, 'local', 'exam_seb');
    }
    return true;
}
