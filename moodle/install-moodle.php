<?php
// Keep the first administrator password out of the process command line.
$argv = [
    '/var/www/html/admin/cli/install_database.php',
    '--agree-license',
    '--fullname=' . (getenv('MOODLE_SITE_FULLNAME') ?: 'Moodle Security'),
    '--shortname=' . (getenv('MOODLE_SITE_SHORTNAME') ?: 'Moodle Security'),
    '--adminuser=' . getenv('MOODLE_ADMIN_USER'),
    '--adminpass=' . getenv('MOODLE_ADMIN_PASSWORD'),
    '--adminemail=' . getenv('MOODLE_ADMIN_EMAIL'),
];
$argc = count($argv);
$_SERVER['argv'] = $argv;
$_SERVER['argc'] = $argc;
require $argv[0];
