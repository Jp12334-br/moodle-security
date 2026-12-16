<?php
// This file is part of Moodle - http://moodle.org/

use mod_quiz\local\access_rule_base;
use quizaccess_seb\seb_access_manager;
use quizaccess_sebsession\guard;

defined('MOODLE_INTERNAL') || die();

/**
 * Prevents an interrupted SEB attempt from being resumed.
 */
class quizaccess_sebsession extends access_rule_base {
    /**
     * Create this rule only for quizzes protected by Moodle's native SEB rule.
     */
    public static function make(\mod_quiz\quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        $sebmanager = new seb_access_manager($quizobj);
        if (!$sebmanager->seb_required()) {
            return null;
        }

        return new self($quizobj, $timenow);
    }

    /**
     * Block the Continue attempt path when the persistent guard is locked.
     */
    public function prevent_access() {
        global $USER;

        if (class_exists('\\local_exam_seb\\validation_service')
                && !has_capability('mod/quiz:preview', context_module::instance($this->quizobj->get_cmid()))
                && !\local_exam_seb\validation_service::is_valid((int)$USER->id)) {
            return get_string('quizlockeddesc', 'local_exam_seb');
        }
        if (class_exists('\\local_exam_seb\\hook\\strict_access')
                && !\local_exam_seb\hook\strict_access::valid_client($this->quizobj)) {
            return get_string('strictrequired', 'local_exam_seb');
        }
        $attemptid = $this->find_current_attempt_id();
        if (!$attemptid) {
            return false;
        }

        return guard::check_attempt($attemptid, (int) $USER->id);
    }

    /**
     * Start a heartbeat on attempt and summary pages.
     */
    public function prevent_new_attempt($numprevattempts, $lastattempt) {
        // Locked attempts remain non-resumable, but Moodle may offer the next
        // attempt when the quiz's configured attempt limit allows it.
        return false;
    }

    public function setup_attempt_page($page): void {
        global $USER;

        $attemptid = $this->find_current_attempt_id();
        if (!$attemptid || !guard::is_active($attemptid, (int) $USER->id)) {
            return;
        }

        $page->requires->js_call_amd('quizaccess_sebsession/heartbeat', 'init', [[
            'attemptid' => $attemptid,
            'endpoint' => (new moodle_url('/mod/quiz/accessrule/sebsession/heartbeat.php'))->out(false),
            'redirecturl' => \local_exam_seb\completion::result_url($attemptid)->out(false),
            'interval' => guard::HEARTBEAT_INTERVAL * 1000,
            'pagelease' => $GLOBALS['DB']->get_field('quizaccess_sebsession', 'pagelease', ['attemptid' => $attemptid]),
            'exiturl' => (new moodle_url('/mod/quiz/accessrule/sebsession/exit.php'))->out(false),
            'navigationurl' => (new moodle_url('/mod/quiz/accessrule/sebsession/navigate.php'))->out(false),
        ]]);
    }

    /**
     * Locate the explicit attempt, or the current unfinished attempt on the quiz view page.
     */
    private function find_current_attempt_id(): int {
        global $DB, $USER;

        $attemptid = optional_param('attempt', 0, PARAM_INT);
        if ($attemptid > 0) {
            return $attemptid;
        }

        $params = [
            'quizid' => $this->quizobj->get_quizid(),
            'userid' => $USER->id,
            'inprogress' => 'inprogress',
            'overdue' => 'overdue',
        ];
        $sql = "SELECT id
                  FROM {quiz_attempts}
                 WHERE quiz = :quizid
                   AND userid = :userid
                   AND state IN (:inprogress, :overdue)
              ORDER BY attempt DESC";

        return (int) $DB->get_field_sql($sql, $params, IGNORE_MULTIPLE);
    }
}
