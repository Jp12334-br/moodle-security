<?php
// This file is part of Moodle - http://moodle.org/

/**
 * Lightweight JSON endpoint to check whether the current user is validated for SEB.
 * Used by the course banner and quiz launcher to detect when SEB has completed verification.
 */

define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');

use local_exam_seb\validation_service;

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (!isloggedin() || isguestuser()) {
    echo json_encode(['valid' => false]);
    exit;
}

$is_valid = validation_service::is_valid((int) $USER->id);
echo json_encode(['valid' => $is_valid]);
exit;
