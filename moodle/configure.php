<?php
define('CLI_SCRIPT', true);
require '/var/www/html/config.php';
// Apply initial defaults only once; preserve later administrator decisions.
if (!get_config('quizaccess_proctoring', 'securitybootstrap')) {
    set_config('fcmethod', 'None', 'quizaccess_proctoring');
    set_config('fcheckstartchk', 0, 'quizaccess_proctoring');
    set_config('securitybootstrap', 1, 'quizaccess_proctoring');
}

if (!get_config('quizaccess_proctoring', 'cronbootstrap')) {
    set_config('cron_enabled', 1);
    set_config('cronbootstrap', 1, 'quizaccess_proctoring');
}

\local_exam_seb\canonical_template::install_or_update();
\local_exam_seb\policy::apply_to_all();
