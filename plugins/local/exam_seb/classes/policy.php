<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Enforces the site-wide SEB template policy without changing quizzes that already have attempts.
 */
final class policy {
    /**
     * Apply the current policy to one quiz course module.
     */
    public static function apply_to_cmid(int $cmid): void {
        global $DB;

        $settings = $DB->get_record('quizaccess_seb_quizsettings', ['cmid' => $cmid]);
        if (!$settings || (int) $settings->requiresafeexambrowser === 0) {
            return;
        }

        $changes = (object) [
            'id' => $settings->id,
            'showsebdownloadlink' => 0,
            'timemodified' => time(),
        ];

        $templateid = (int) get_config('local_exam_seb', 'canonicaltemplateid');
        $templateexists = $templateid > 0 && $DB->record_exists('quizaccess_seb_template', ['id' => $templateid]);
        $hasattempts = $DB->record_exists('quiz_attempts', ['quiz' => $settings->quizid, 'preview' => 0]);
        if ($templateexists && !$hasattempts) {
            $changes->requiresafeexambrowser = \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE;
            $changes->templateid = $templateid;
            // Moodle regenerates this value for each quiz, so keep the
            // password alongside the canonical template as well.
            $changes->allowuserquitseb = 1;
            $changes->quitpassword = '12334';
        }

        // The native API regenerates configuration and updates all three SEB caches.
        // Direct SQL here leaves an old Config Key in use after a template migration.
        $persistent = new \quizaccess_seb\seb_quiz_settings((int)$settings->id);
        foreach (get_object_vars($changes) as $property => $value) {
            if ($property !== 'id') { $persistent->set($property, $value); }
        }
        $persistent->update();
    }

    /**
     * Apply the configured canonical template to all eligible existing quizzes.
     */
    public static function apply_to_all(): void {
        global $DB;

        $records = $DB->get_records_select(
            'quizaccess_seb_quizsettings',
            'requiresafeexambrowser <> :disabled',
            ['disabled' => 0],
            '',
            'cmid',
        );
        foreach ($records as $record) {
            self::apply_to_cmid((int) $record->cmid);
        }

        // The Moodle Security launcher replaces Moodle's native launch/config buttons.
        set_config('showseblinks', '', 'quizaccess_seb');
    }
}
