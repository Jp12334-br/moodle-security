<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter\privacy;

use core_privacy\local\metadata\collection;

/** Declares transient processing and Moodle-managed user draft files. */
class provider implements \core_privacy\local\metadata\provider, \core_privacy\local\request\plugin\provider {
    public static function get_metadata(collection $collection): collection {
        $collection->add_external_location_link('assessment_engine', [
            'document' => 'privacy:metadata:document',
            'fragments' => 'privacy:metadata:fragments',
        ], 'privacy:metadata:engine');
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:drafts');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): \core_privacy\local\request\contextlist {
        // User draft files are owned by the Moodle file subsystem.
        return new \core_privacy\local\request\contextlist();
    }

    public static function export_user_data(\core_privacy\local\request\approved_contextlist $contextlist): void {
    }

    public static function delete_data_for_all_users_in_context(\context $context): void {
    }

    public static function delete_data_for_user(\core_privacy\local\request\approved_contextlist $contextlist): void {
    }
}
