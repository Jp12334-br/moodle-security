<?php
// This file is part of Moodle - http://moodle.org/

defined('MOODLE_INTERNAL') || die();

/**
 * Record the boundary between legacy attempts and strictly tracked attempts.
 */
function xmldb_quizaccess_sebsession_install(): void {
    set_config('enforcementstart', time(), 'quizaccess_sebsession');
}
