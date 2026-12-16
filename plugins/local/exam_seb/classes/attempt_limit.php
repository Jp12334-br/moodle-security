<?php
namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/** Checks the quiz attempt limit before an SEB launch or automatic start. */
final class attempt_limit {
    public static function reached(int $cmid, int $userid): bool {
        require_once($GLOBALS['CFG']->dirroot . '/mod/quiz/lib.php');

        $quiz = \mod_quiz\quiz_settings::create_for_cmid($cmid, $userid);
        if ($quiz->is_preview_user()) {
            return false;
        }

        $allowed = $quiz->get_num_attempts_allowed();
        if ($allowed === 0) {
            return false;
        }

        $attempts = quiz_get_user_attempts($quiz->get_quizid(), $userid, 'all', false);
        return count($attempts) >= $allowed;
    }
}
