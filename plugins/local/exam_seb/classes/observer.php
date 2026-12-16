<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Enforces that the installer is offered on the course page, not repeated inside quizzes.
 */
final class observer {
    /**
     * Disable Moodle's per-quiz installer link after a quiz is created or updated.
     */
    public static function course_module_changed(\core\event\base $event): void {
        global $DB;

        $cmid = (int) $event->contextinstanceid;
        if ($cmid <= 0) {
            return;
        }

        $sql = "SELECT m.name
                  FROM {course_modules} cm
                  JOIN {modules} m ON m.id = cm.module
                 WHERE cm.id = :cmid";
        if ($DB->get_field_sql($sql, ['cmid' => $cmid]) !== 'quiz') {
            return;
        }

        policy::apply_to_cmid($cmid);
    }

    /**
     * Apply the canonical policy once the last historical attempt is deleted.
     */
    public static function attempt_deleted(\mod_quiz\event\attempt_deleted $event): void {
        $cmid = (int) $event->contextinstanceid;
        if ($cmid > 0) {
            policy::apply_to_cmid($cmid);
        }
    }
}
