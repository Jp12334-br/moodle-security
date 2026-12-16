<?php
namespace local_exam_seb;
defined('MOODLE_INTERNAL') || die();

/** Server-confirmed submission receipt and return locations. */
final class completion {
    public static function quit_url(): string {
        $url = new \moodle_url('/local/exam_seb/quit.php');
        $url->set_scheme('https');
        return $url->out(false);
    }
    public static function course_url(int $courseid): string {
        $url = new \moodle_url('/course/view.php', ['id' => $courseid]);
        $url->set_scheme('https');
        return $url->out(false);
    }
    public static function result_url(int $attemptid): \moodle_url {
        return new \moodle_url('/local/exam_seb/result.php', ['attempt' => $attemptid]);
    }
}
