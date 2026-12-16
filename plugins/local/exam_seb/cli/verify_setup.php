<?php
// This file is part of Moodle - http://moodle.org/

define('CLI_SCRIPT', true);

require('/var/www/html/config.php');

use local_exam_seb\approved_installer;
use local_exam_seb\installer_repository;

global $CFG, $DB;

$templateid = (int) get_config('local_exam_seb', 'canonicaltemplateid');
$template = $templateid > 0 ? \quizaccess_seb\template::get_record(['id' => $templateid]) : false;
$templatevalid = $template && \quizaccess_seb\helper::is_valid_seb_config($template->get('content'));
$installer = installer_repository::get_file();
$storedinstaller = get_file_storage()->get_file(
    context_system::instance()->id,
    'local_exam_seb',
    'installer',
    0,
    '/',
    approved_installer::FILENAME,
);

echo "Moodle release: {$CFG->release}\n";
echo "Moodle core build: {$CFG->version}\n";
echo 'local_exam_seb build: ' . get_config('local_exam_seb', 'version') . "\n";
echo 'Approved Windows SEB: ' . approved_installer::VERSION . "\n";
echo 'Approved SHA-256: ' . approved_installer::SHA256 . "\n";
echo 'Installer in File API: ' . ($installer ? 'OK' : 'MISSING OR INVALID') . "\n";
if (!$installer && $storedinstaller) {
    echo 'Stored installer size: ' . $storedinstaller->get_filesize() . "\n";
    echo 'Stored installer SHA-1: ' . $storedinstaller->get_contenthash() . "\n";
}
echo 'Canonical template: ' . ($templatevalid ? "OK (#{$templateid})" : 'MISSING OR INVALID') . "\n";
$nativelinksdisabled = get_config('quizaccess_seb', 'showseblinks') === '';
echo 'Native launch buttons disabled: ' . ($nativelinksdisabled ? 'OK' : 'NO') . "\n";

$enabled = 0;
$canonical = 0;
$withattempts = 0;
$invalidconfigs = 0;
$sampleconfigvalid = false;
$settings = $DB->get_records_select(
    'quizaccess_seb_quizsettings',
    'requiresafeexambrowser <> :disabled',
    ['disabled' => 0],
);
foreach ($settings as $setting) {
    $enabled++;
    $attempts = $DB->count_records('quiz_attempts', ['quiz' => $setting->quizid, 'preview' => 0]);
    if ($attempts > 0) {
        $withattempts++;
    }
    if ((int) $setting->requiresafeexambrowser === \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE
            && (int) $setting->templateid === $templateid) {
        $canonical++;
        $quizsettings = \quizaccess_seb\seb_quiz_settings::get_record(['cmid' => $setting->cmid]);
        $config = $quizsettings ? $quizsettings->get_config() : null;
        if (!$config || !\quizaccess_seb\helper::is_valid_seb_config($config)) {
            $invalidconfigs++;
        } else {
            $plist = new \quizaccess_seb\property_list($config);
            if ($plist->get_element_value('allowQuit') !== true
                    || $plist->get_element_value('hashedQuitPassword') !== hash('sha256', '12334')) {
                $invalidconfigs++;
            }
        }
    }
}

if ($settings) {
    $samplesetting = reset($settings);
    $quizsettings = \quizaccess_seb\seb_quiz_settings::get_record(['cmid' => $samplesetting->cmid]);
    if ($quizsettings) {
        $quizsettings->set('requiresafeexambrowser', \quizaccess_seb\settings_provider::USE_SEB_TEMPLATE);
        $quizsettings->set('templateid', $templateid);
        $quizsettings->set('allowuserquitseb', 1);
        $quizsettings->set('quitpassword', '12334');
        $config = $quizsettings->get_config();
        if ($config && \quizaccess_seb\helper::is_valid_seb_config($config)) {
            $plist = new \quizaccess_seb\property_list($config);
            $sampleconfigvalid = $plist->get_element_value('startURL') ===
                    $CFG->wwwroot . '/mod/quiz/view.php?id=' . $samplesetting->cmid
                && $plist->get_element_value('sendBrowserExamKey') === true
                && $plist->get_element_value('browserWindowWebView') === 3
                && $plist->get_element_value('sebAllowedVersions') === ['Win.3.10.2.920']
                && $plist->get_element_value('allowedDisplaysMaxNumber') === 1
                && $plist->get_element_value('allowDisplayMirroring') === false
                && $plist->get_element_value('allowSwitchToApplications') === false
                && $plist->get_element_value('newBrowserWindowByLinkPolicy') === 0
                && $plist->get_element_value('allowQuit') === true
                && $plist->get_element_value('hashedQuitPassword') === hash('sha256', '12334')
                && $plist->get_element_value('browserWindowAllowReload') === true;
        }
    }
}

echo "SEB quizzes: {$enabled}\n";
echo "Using canonical template: {$canonical}\n";
echo "Preserved because attempts exist: {$withattempts}\n";
echo "Invalid generated configurations: {$invalidconfigs}\n";
echo 'Canonical generated config: ' . ($sampleconfigvalid ? 'OK' : 'NOT TESTED OR INVALID') . "\n";

$detailsql = "SELECT seb.id,
                     q.course,
                     c.fullname AS coursename,
                     q.id AS quizid,
                     q.name AS quizname,
                     seb.cmid,
                     seb.requiresafeexambrowser,
                     seb.templateid
                FROM {quizaccess_seb_quizsettings} seb
                JOIN {quiz} q ON q.id = seb.quizid
                JOIN {course} c ON c.id = q.course
               WHERE seb.requiresafeexambrowser <> :disabled
            ORDER BY q.course, q.id";
$details = $DB->get_records_sql($detailsql, ['disabled' => 0]);
foreach ($details as $detail) {
    $attempts = $DB->count_records('quiz_attempts', ['quiz' => $detail->quizid, 'preview' => 0]);
    echo "Quiz: course={$detail->course}; cmid={$detail->cmid}; quiz={$detail->quizid}; "
        . "mode={$detail->requiresafeexambrowser}; template={$detail->templateid}; attempts={$attempts}; "
        . "name={$detail->quizname}\n";
}

exit($installer && $templatevalid && $nativelinksdisabled && $invalidconfigs === 0 && ($enabled === 0 || $sampleconfigvalid) ? 0 : 1);
