<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Course-level SEB queries shared by the banner and protected download.
 */
final class course_service {
    /**
     * Whether a course has at least one non-deleted quiz which requires SEB.
     */
    public static function has_seb_quiz(int $courseid): bool {
        global $DB;

        if ($courseid <= SITEID) {
            return false;
        }

        $table = new \xmldb_table('quizaccess_seb_quizsettings');
        if (!$DB->get_manager()->table_exists($table)) {
            return false;
        }

        $sql = "SELECT 1
                  FROM {quizaccess_seb_quizsettings} seb
                  JOIN {quiz} q ON q.id = seb.quizid
                  JOIN {course_modules} cm ON cm.id = seb.cmid
                 WHERE q.course = :courseid
                   AND seb.requiresafeexambrowser <> :disabled
                   AND cm.deletioninprogress = 0";

        return $DB->record_exists_sql($sql, ['courseid' => $courseid, 'disabled' => 0]);
    }

    /**
     * Whether one course module is a non-deleted quiz which requires SEB.
     */
    public static function cm_requires_seb(int $cmid): bool {
        global $DB;

        if ($cmid <= 0) {
            return false;
        }

        $sql = "SELECT 1
                  FROM {quizaccess_seb_quizsettings} seb
                  JOIN {course_modules} cm ON cm.id = seb.cmid
                 WHERE seb.cmid = :cmid
                   AND seb.requiresafeexambrowser <> :disabled
                   AND cm.deletioninprogress = 0";

        return $DB->record_exists_sql($sql, ['cmid' => $cmid, 'disabled' => 0]);
    }

    /**
     * Return an array of cmids for every non-deleted SEB-required quiz in the course.
     * Used to tell the frontend JS which activity elements to grey out.
     *
     * @return int[]
     */
    public static function get_seb_quiz_cmids(int $courseid): array {
        global $DB;

        if ($courseid <= SITEID) {
            return [];
        }

        $table = new \xmldb_table('quizaccess_seb_quizsettings');
        if (!$DB->get_manager()->table_exists($table)) {
            return [];
        }

        $sql = "SELECT seb.cmid
                  FROM {quizaccess_seb_quizsettings} seb
                  JOIN {quiz} q ON q.id = seb.quizid
                  JOIN {course_modules} cm ON cm.id = seb.cmid
                 WHERE q.course = :courseid
                   AND seb.requiresafeexambrowser <> :disabled
                   AND cm.deletioninprogress = 0";

        $records = $DB->get_records_sql($sql, ['courseid' => $courseid, 'disabled' => 0]);
        return array_map('intval', array_column($records, 'cmid'));
    }
}
