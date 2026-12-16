<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb\hook;

use core\hook\output\before_standard_top_of_body_html_generation;
use local_exam_seb\approved_installer;
use local_exam_seb\course_service;
use local_exam_seb\installer_repository;
use local_exam_seb\validation_service;

defined('MOODLE_INTERNAL') || die();

/**
 * Adds the SEB preparation card to eligible course pages and applies the
 * quiz-lock overlay when the user has no active 30-day device pass.
 */
final class course_banner {
    /**
     * Inject the card and move it to the start of the course content once the DOM is ready.
     */
    public static function inject(before_standard_top_of_body_html_generation $hook): void {
        global $COURSE, $PAGE, $SCRIPT;

        if (!isloggedin() || isguestuser()) {
            return;
        }

        if (($SCRIPT ?? '') === '/course/view.php') {
            self::inject_course_card($hook);
        } elseif (in_array(($SCRIPT ?? ''), ['/mod/quiz/view.php', '/local/exam_seb/prepare.php'], true)) {
            self::inject_quiz_launcher($hook);
        }
    }

    /**
     * Render the SEB card on every eligible course page.
     *
     * When the course has at least one SEB-protected quiz the card shows the
     * installer download, the manual link AND the quick-validation test button.
     * If the user's 30-day pass has expired (or was never granted) the card
     * also triggers the JavaScript that greys out every SEB quiz on the page.
     */
    private static function inject_course_card(before_standard_top_of_body_html_generation $hook): void {
        global $COURSE, $PAGE, $USER;

        if (empty($COURSE->id) || $COURSE->id <= SITEID) {
            return;
        }

        // Only show the SEB UI on courses that actually have a SEB quiz.
        if (!course_service::has_seb_quiz((int) $COURSE->id)) {
            return;
        }

        $installer  = installer_repository::get_file();
        $is_valid   = validation_service::is_valid((int) $USER->id);
        $expiry     = validation_service::get_expiry((int) $USER->id);
        $warn_soon  = validation_service::is_expiring_soon((int) $USER->id);

        $expiry_formatted = $expiry
            ? userdate($expiry, get_string('strftimedatefullshort', 'langconfig'))
            : null;

        // Generate validation token and sebs:// config URL
        $token = validation_service::create_token((int) $USER->id);
        $verify_http_url = (new \moodle_url('/local/exam_seb/verify_config.php', [
            'courseid' => $COURSE->id,
            'token'    => $token,
        ]))->out(false);

        $scheme = is_https() ? 'sebs://' : 'seb://';
        $verify_sebs_url = preg_replace('~^https?://~i', $scheme, $verify_http_url);

        $can_configure = has_capability('moodle/site:config', \context_system::instance());

        $check_status_url = (new \moodle_url('/local/exam_seb/check_status.php'))->out(false);

        $data = [
            // installer
            'available'     => $installer !== null,
            'downloadurl'   => (new \moodle_url('/local/exam_seb/download.php', ['courseid' => $COURSE->id]))->out(false),
            'manualurl'     => (new \moodle_url('/local/exam_seb/manual.php',   ['courseid' => $COURSE->id]))->out(false),
            'version'       => approved_installer::VERSION,
            'sha256'        => approved_installer::SHA256,
            // admin / dev
            'canconfigure'  => $can_configure,
            'settingsurl'   => (new \moodle_url('/admin/settings.php', ['section' => 'local_exam_seb']))->out(false),
            // validation state
            'isvalid'       => $is_valid,
            'warnsoon'      => $warn_soon && $is_valid,
            'expirydate'    => $expiry_formatted,
            'verifyurl'     => $verify_sebs_url,
            'revalidateurl' => $verify_sebs_url,
            'checkstatusurl'=> $check_status_url,
        ];

        // Collect cmids of every SEB quiz in this course for the UI lock
        $seb_cmids = has_capability('mod/quiz:manage', \context_course::instance($COURSE->id))
            ? [] : course_service::get_seb_quiz_cmids((int) $COURSE->id);

        $PAGE->requires->js_call_amd('local_exam_seb/course_banner', 'init', [
            'local-exam-seb-course-card',
            $is_valid,
            $seb_cmids,
            $check_status_url,
        ]);
        $hook->add_html($hook->renderer->render_from_template('local_exam_seb/course_card', $data));
    }

    /**
     * Render the explicit browser-to-SEB launch action on a protected quiz page.
     *
     * When the user has no active 30-day pass this block is replaced by the
     * "validate first" notice instead of the launch button.
     */
    private static function inject_quiz_launcher(before_standard_top_of_body_html_generation $hook): void {
        global $COURSE, $PAGE, $USER;

        $cmid = !empty($PAGE->cm->id) ? (int) $PAGE->cm->id : optional_param('id', 0, PARAM_INT);
        if ($cmid <= 0 || empty($COURSE->id) || !course_service::cm_requires_seb($cmid)) {
            return;
        }

        $context = \context_module::instance($cmid);
        if (!has_capability('mod/quiz:view', $context)) {
            return;
        }

        $is_valid = validation_service::is_valid((int) $USER->id);
        $cardid = 'local-exam-seb-quiz-launcher-' . $cmid;

        $token = validation_service::create_token((int) $USER->id);
        $verify_http_url = (new \moodle_url('/local/exam_seb/verify_config.php', [
            'courseid' => $COURSE->id,
            'token' => $token,
        ]))->out(false);
        $scheme = is_https() ? 'sebs://' : 'seb://';
        $verify_sebs_url = preg_replace('~^https?://~i', $scheme, $verify_http_url);
        $check_status_url = (new \moodle_url('/local/exam_seb/check_status.php'))->out(false);

        $data = [
            'cardid'        => $cardid,
            'closed'        => false,
            'cmid'          => $cmid,
            'canmanage'     => has_capability('mod/quiz:manage', $context),
            'attemptsettingsurl' => (new \moodle_url('/course/modedit.php', ['update' => $cmid, 'return' => 1]))->out(false),
            'launchurl'     => (new \moodle_url('/local/exam_seb/launch.php', ['cmid' => $cmid, 'sesskey' => sesskey()]))->out(false),
            'startattempturl' => (new \moodle_url('/mod/quiz/startattempt.php'))->out(false),
            'isvalid'       => $is_valid,
            'verifyurl'     => $verify_sebs_url,
            'manualurl'     => (new \moodle_url('/local/exam_seb/manual.php', ['courseid' => $COURSE->id]))->out(false),
            'checkstatusurl'=> $check_status_url,
        ];

        $PAGE->requires->js_call_amd('local_exam_seb/quiz_launcher', 'init', [$cardid, $check_status_url]);
        $hook->add_html($hook->renderer->render_from_template('local_exam_seb/quiz_launcher', $data));
    }
}
