<?php
// This file is part of Moodle - http://moodle.org/

namespace quizaccess_sebsession;

defined('MOODLE_INTERNAL') || die();

/**
 * Quiz attempt event observers.
 */
final class observer {
    /**
     * Bind a new real SEB attempt to the Moodle session that started it.
     */
    public static function attempt_started(\mod_quiz\event\attempt_started $event): void {
        guard::register_attempt((int) $event->objectid);
        \local_exam_seb\launch_service::mark_started((int)$event->objectid);
    }

    /**
     * A submitted attempt no longer needs a live-session guard.
     */
    public static function attempt_finished(\mod_quiz\event\attempt_submitted $event): void {
        if (guard::finish_attempt((int)$event->objectid)) {
            \local_exam_seb\launch_service::mark_finished((int)$event->objectid);
        }
    }

    /**
     * Deleting an attempt is the fiscal's explicit reset operation.
     */
    public static function attempt_deleted(\mod_quiz\event\attempt_deleted $event): void {
        guard::remove_attempt((int) $event->objectid);
    }
}
