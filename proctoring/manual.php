<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

/**
 * Delivers the pre-exam instructions manual in the user's Moodle language.
 *
 * @package    quizaccess_proctoring
 * @copyright  2026 SAV
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../../../../config.php');
require_once(__DIR__ . '/lib.php');

require_login();

$manualfile = quizaccess_proctoring_get_manual_file();
if ($manualfile === false) {
    throw new moodle_exception('manual:notavailable', 'quizaccess_proctoring');
}

$manualversion = substr(hash_file('sha256', $manualfile), 0, 16);

send_file(
    $manualfile,
    'manual-instrucoes-prova-' . $manualversion . '.pdf',
    0,
    0,
    false,
    false,
    'application/pdf'
);
