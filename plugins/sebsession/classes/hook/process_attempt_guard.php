<?php
// This file is part of Moodle - http://moodle.org/

namespace quizaccess_sebsession\hook;

use core\hook\after_config;
use quizaccess_sebsession\guard;

defined('MOODLE_INTERNAL') || die();

/**
 * Blocks answer processing when an attempt has already lost its SEB session.
 */
final class process_attempt_guard {
    /**
     * Enforce the guard before mod_quiz processes the submitted answers.
     */
    public static function enforce(after_config $hook): void {
        global $CFG, $USER;

        if (CLI_SCRIPT || during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        if (!(int) get_config('quizaccess_sebsession', 'version')) {
            return;
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if (!in_array(basename($script), ['processattempt.php', 'autosave.ajax.php'], true)) {
            return;
        }
        if (!isloggedin() || isguestuser()) {
            return;
        }

        $attemptid = (int) ($_POST['attempt'] ?? $_GET['attempt'] ?? 0);
        if ($attemptid <= 0) {
            return;
        }

        global $DB;
        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
        if (!$attempt || (int)$attempt->userid !== (int)$USER->id
                || !\local_exam_seb\course_service::cm_requires_seb((int)get_coursemodule_from_instance('quiz', $attempt->quiz)->id)) { return; }
        if ($attempt->state === 'finished') { redirect(\local_exam_seb\completion::result_url($attemptid)); }
        require_sesskey();
        $lease = optional_param('sebpage', '', PARAM_ALPHANUM);
        if (basename($script) === 'autosave.ajax.php') {
            if (!guard::page_is_current($attemptid, (int)$USER->id, $lease)) { http_response_code(409); exit; }
            return;
        }
        $message = guard::transition($attemptid, (int)$USER->id, $lease) === false ? 'locked' : false;
        if ($message !== false) {
            throw new \moodle_exception('attemptlocked', 'quizaccess_sebsession');
        }
    }
}
