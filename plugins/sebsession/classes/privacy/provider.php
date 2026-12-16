<?php
// This file is part of Moodle - http://moodle.org/

namespace quizaccess_sebsession\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\writer;

defined('MOODLE_INTERNAL') || die();

/**
 * Privacy provider for transient SEB session guard data.
 */
final class provider implements
        \core_privacy\local\metadata\provider,
        \core_privacy\local\request\plugin\provider {
    /**
     * Describe stored data.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('quizaccess_sebsession', [
            'attemptid' => 'privacy:metadata:attemptid',
            'quizid' => 'privacy:metadata:quizid',
            'userid' => 'privacy:metadata:userid',
            'sessionhash' => 'privacy:metadata:sessionhash',
            'state' => 'privacy:metadata:state',
            'lastheartbeat' => 'privacy:metadata:lastheartbeat',
            'timelocked' => 'privacy:metadata:timelocked',
            'lockreason' => 'privacy:metadata:lockreason',
        ], 'privacy:metadata:table');

        return $collection;
    }

    /**
     * Guard records are exported from the system context.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            'SELECT DISTINCT :contextid AS id FROM {quizaccess_sebsession} WHERE userid = :userid',
            ['contextid' => \context_system::instance()->id, 'userid' => $userid],
        );
        return $contextlist;
    }

    /**
     * Export a user's guard records.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (!in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            return;
        }
        $records = $DB->get_records('quizaccess_sebsession', ['userid' => $contextlist->get_user()->id]);
        foreach ($records as $record) {
            $record->lastheartbeat = transform::datetime($record->lastheartbeat);
            $record->timelocked = $record->timelocked ? transform::datetime($record->timelocked) : null;
            unset($record->sessionhash);
        }
        writer::with_context(\context_system::instance())->export_data(
            [get_string('pluginname', 'quizaccess_sebsession')],
            (object) ['attempts' => array_values($records)],
        );
    }

    /**
     * Delete all guard data when system-context data is erased.
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;

        if ($context->contextlevel === CONTEXT_SYSTEM) {
            $DB->delete_records('quizaccess_sebsession');
        }
    }

    /**
     * Delete the selected user's guard data.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        global $DB;

        if (in_array(\context_system::instance()->id, $contextlist->get_contextids())) {
            $DB->delete_records('quizaccess_sebsession', ['userid' => $contextlist->get_user()->id]);
        }
    }
}
