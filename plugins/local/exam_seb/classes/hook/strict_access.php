<?php
namespace local_exam_seb\hook;
defined('MOODLE_INTERNAL') || die();

/** Exam content always requires the actual quiz configuration, including previews. */
final class strict_access {
    public static function valid_client(\mod_quiz\quiz_settings $quiz): bool {
        $manager = new \quizaccess_seb\seb_access_manager($quiz);
        return $manager->is_using_seb() && $manager->validate_config_key()
            && $manager->validate_browser_exam_key() && $manager->validate_basic_header();
    }

    public static function enforce(\core\hook\after_config $hook): void {
        global $DB, $CFG;
        if (CLI_SCRIPT || during_initial_install() || !empty($CFG->upgraderunning)) { return; }
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $pages = ['view.php', 'startattempt.php', 'attempt.php', 'summary.php', 'processattempt.php', 'review.php', 'reviewquestion.php', 'autosave.ajax.php'];
        if (!str_starts_with($script, '/mod/quiz/') || !in_array(basename($script), $pages, true)) { return; }
        $attemptpage = !in_array(basename($script), ['view.php', 'startattempt.php'], true);
        $attemptid = $attemptpage ? optional_param('attempt', 0, PARAM_INT) : 0;
        if ($attemptpage && !$attemptid) { return; }
        if ($attemptid) {
            $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
            if (!$attempt) { return; }
            $cm = get_coursemodule_from_instance('quiz', $attempt->quiz, 0, false, MUST_EXIST);
        } else {
            $cmid = basename($script) === 'view.php' ? optional_param('id', 0, PARAM_INT) : optional_param('cmid', 0, PARAM_INT);
            if (!$cmid && ($quizid = optional_param('q', 0, PARAM_INT))) {
                $cm = get_coursemodule_from_instance('quiz', $quizid, 0, false, MUST_EXIST);
            } else {
                if (!$cmid) { return; }
                $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
            }
        }
        if (!\local_exam_seb\course_service::cm_requires_seb((int)$cm->id)) { return; }
        require_login($cm->course, false, $cm);
        $quiz = \mod_quiz\quiz_settings::create($cm->instance);
        if (self::valid_client($quiz)) {
            $guard = \quizaccess_sebsession\guard::class;
            if (basename($script) === 'startattempt.php'
                    && \local_exam_seb\attempt_limit::reached((int)$cm->id, (int)$GLOBALS['USER']->id)) {
                redirect(\local_exam_seb\completion::course_url((int)$cm->course),
                    get_string('attemptlimitreached', 'local_exam_seb'), null, \core\output\notification::NOTIFY_WARNING);
            }
            if ($attemptid && (int)$attempt->userid === (int)$GLOBALS['USER']->id) {
                $state = $DB->get_field('quizaccess_sebsession', 'state', ['attemptid' => $attemptid]);
                if ($attempt->state === 'finished' || $state === 'locked') {
                    redirect(\local_exam_seb\completion::result_url($attemptid));
                }
                if (in_array(basename($script), ['attempt.php', 'summary.php'], true)
                        && !$guard::open_page($attemptid, (int)$GLOBALS['USER']->id, basename($script))) {
                    redirect(\local_exam_seb\completion::result_url($attemptid));
                }
            }
            if (in_array(basename($script), ['view.php', 'startattempt.php'], true)) {
                $open = $DB->get_record_select('quiz_attempts', 'quiz = :quiz AND userid = :user AND state IN (:progress, :overdue)',
                    ['quiz' => $cm->instance, 'user' => $GLOBALS['USER']->id, 'progress' => 'inprogress', 'overdue' => 'overdue'], '*', IGNORE_MULTIPLE);
                if ($open) {
                    $guard::abandon((int)$open->id, (int)$open->userid);
                    redirect(\local_exam_seb\completion::result_url((int)$open->id));
                }
            }
            return;
        }
        $prepare = new \moodle_url('/local/exam_seb/prepare.php', ['cmid' => $cm->id]);
        if (basename($script) === 'view.php') { redirect($prepare); }
        http_response_code(403);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        echo '<!doctype html><html><meta charset="utf-8"><title>Safe Exam Browser</title><body><p>'
            . get_string('strictrequired', 'local_exam_seb') . '</p><a href="' . $prepare->out() . '">'
            . get_string('prepareexam', 'local_exam_seb') . '</a></body></html>';
        exit;
    }
}
