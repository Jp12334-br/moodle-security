<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Delivers the illustrated SEB installation guide.
 *
 * @package    local_exam_seb
 * @copyright  2026 SAV
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('courseid', PARAM_INT);
$course = get_course($courseid);
require_login($course);

$manualfile = __DIR__ . '/manual/pt_br/manual-instalacao-seb.pdf';
if (!is_readable($manualfile)) {
    throw new moodle_exception('manualunavailable', 'local_exam_seb');
}

$manualversion = substr(hash_file('sha256', $manualfile), 0, 16);

send_file(
    $manualfile,
    'manual-instalacao-seb-' . $manualversion . '.pdf',
    0,
    0,
    false,
    false,
    'application/pdf'
);
