<?php
// Run with: docker compose exec --user www-data moodle php /opt/moodle/verify.php
 define('CLI_SCRIPT', true);
 require '/var/www/html/config.php';
 $plugin = core_plugin_manager::instance()->get_plugin_info('quizaccess_proctoring');
 if (!$plugin || (int)$plugin->versiondb !== 2026101100) {
     throw new RuntimeException('Proctoring version not installed');
 }
 foreach (['quizaccess_proctoring', 'quizaccess_proctoring_document_captures', 'quizaccess_proctoring_logs'] as $table) {
     if (!$DB->get_manager()->table_exists($table)) {
         throw new RuntimeException('Missing table: ' . $table);
     }
 }
 if (get_config('quizaccess_proctoring', 'fcmethod') !== 'None') {
     throw new RuntimeException('External face matching must start disabled');
 }
 echo "Moodle and Proctoring schema/configuration OK\n";

foreach (['local_exam_seb', 'quizaccess_sebsession'] as $component) {
    $info = core_plugin_manager::instance()->get_plugin_info($component);
    if (!$info || !$info->versiondb) { throw new RuntimeException('Missing plugin: ' . $component); }
}
$templateid = (int)get_config('local_exam_seb', 'canonicaltemplateid');
if (!$templateid || !$DB->record_exists('quizaccess_seb_template', ['id' => $templateid])) {
    throw new RuntimeException('Missing SEB template');
}
if (!\local_exam_seb\installer_repository::get_file()) {
    throw new RuntimeException('SEB installer missing. Run scripts/install-seb.ps1.');
}
echo "SEB plugins, template and installer OK\n";
