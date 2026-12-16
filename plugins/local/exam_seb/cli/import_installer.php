<?php
// This file is part of Moodle - http://moodle.org/

define('CLI_SCRIPT', true);

require('/var/www/html/config.php');
require_once($CFG->libdir . '/clilib.php');

use local_exam_seb\approved_installer;

[$options, $unrecognized] = cli_get_params(
    ['help' => false, 'file' => null],
    ['h' => 'help', 'f' => 'file'],
);

if ($unrecognized) {
    $unrecognized = implode("\n  ", $unrecognized);
    cli_error("Unknown options:\n  {$unrecognized}");
}

if ($options['help'] || empty($options['file'])) {
    $help = <<<EOF
Import the exact Windows installer approved by Moodle Security into Moodle File API.

Options:
-f, --file=PATH   Path to SEB_3.10.2.920_SetupBundle.exe
-h, --help        Show this help

EOF;
    echo $help;
    exit($options['help'] ? 0 : 1);
}

$path = (string) $options['file'];
if (!is_file($path) || !is_readable($path)) {
    cli_error("Installer not found or unreadable: {$path}");
}
if (filesize($path) !== approved_installer::FILESIZE) {
    cli_error('Installer size does not match the approved package.');
}
if (!hash_equals(approved_installer::SHA1, hash_file('sha1', $path))
        || !hash_equals(approved_installer::SHA256, hash_file('sha256', $path))) {
    cli_error('Installer hashes do not match the approved package.');
}

$context = context_system::instance();
$fs = get_file_storage();
$fs->delete_area_files($context->id, 'local_exam_seb', 'installer', 0);
$fs->create_file_from_pathname([
    'contextid' => $context->id,
    'component' => 'local_exam_seb',
    'filearea' => 'installer',
    'itemid' => 0,
    'filepath' => '/',
    'filename' => approved_installer::FILENAME,
    'userid' => get_admin()->id,
], $path);

set_config('installer', approved_installer::FILENAME, 'local_exam_seb');
set_config('installerversion', approved_installer::VERSION, 'local_exam_seb');
set_config('installersha256', approved_installer::SHA256, 'local_exam_seb');

cli_writeln('Imported approved SEB for Windows ' . approved_installer::VERSION . '.');
cli_writeln('SHA-256: ' . approved_installer::SHA256);
