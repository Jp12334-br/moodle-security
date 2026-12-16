<?php
// Finalise SEB defaults after the complete Moodle plugin installation.
define('CLI_SCRIPT', true);
require_once(__DIR__ . '/../../../../config.php');
\local_exam_seb\canonical_template::install_or_update();
\local_exam_seb\policy::apply_to_all();
mtrace('Moodle Security SEB canonical template and policy configured.');
