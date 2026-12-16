<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Upgrade steps for quizaccess_sebsession.
 */
function xmldb_quizaccess_sebsession_upgrade(int $oldversion): bool {
    if ($oldversion < 2026100901) {
        upgrade_plugin_savepoint(true, 2026100901, 'quizaccess', 'sebsession');
    }

    if ($oldversion < 2026110802) {
        global $DB;
        $table = new xmldb_table('quizaccess_sebsession');
        $field = new xmldb_field('pagelease', XMLDB_TYPE_CHAR, '64', null, XMLDB_NOTNULL, null, '');
        if (!$DB->get_manager()->field_exists($table, $field)) { $DB->get_manager()->add_field($table, $field); }
        upgrade_plugin_savepoint(true, 2026110802, 'quizaccess', 'sebsession');
    }
    return true;
}
