<?php
unset($CFG);
global $CFG;
$CFG = new stdClass();
$CFG->dbtype = 'pgsql';
$CFG->dblibrary = 'native';
$CFG->dbhost = getenv('MOODLE_DB_HOST') ?: 'database';
$CFG->dbname = getenv('MOODLE_DB_NAME') ?: 'moodle';
$CFG->dbuser = getenv('MOODLE_DB_USER') ?: 'moodle';
$CFG->dbpass = getenv('MOODLE_DB_PASSWORD');
$CFG->prefix = 'mdl_';
$CFG->dboptions = ['dbpersist' => 0, 'dbport' => 5432];
$CFG->wwwroot = rtrim(getenv('MOODLE_URL') ?: 'https://localhost:8443', '/');
$CFG->dataroot = '/var/www/moodledata';
$CFG->admin = 'admin';
$CFG->cookiesecure = str_starts_with($CFG->wwwroot, 'https://');
// Isolate browser sessions from other Moodle sites on localhost.
$CFG->sessioncookie = 'MoodleSecurity';
$CFG->routerconfigured = true;
// Local development is served over HTTP. Production deployments behind an
// HTTPS-terminating proxy opt in with MOODLE_SSL_PROXY=true.
$CFG->sslproxy = filter_var(getenv('MOODLE_SSL_PROXY') ?: 'false', FILTER_VALIDATE_BOOL);
require_once(__DIR__ . '/lib/setup.php');

