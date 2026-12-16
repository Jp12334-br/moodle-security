<?php
// This file is part of Moodle - http://moodle.org/

$string['pluginname'] = 'Moodle Security SEB single session';
$string['accessdeniedtitle'] = 'Attempt interrupted';
$string['attemptlocked'] = 'This attempt was interrupted and cannot be resumed. Contact the invigilator.';
$string['privacy:metadata:table'] = 'Temporary records binding an SEB attempt to one Moodle session.';
$string['privacy:metadata:attemptid'] = 'The quiz attempt ID.';
$string['privacy:metadata:quizid'] = 'The quiz ID.';
$string['privacy:metadata:userid'] = 'The user who owns the attempt.';
$string['privacy:metadata:sessionhash'] = 'A non-reversible hash of the Moodle session.';
$string['privacy:metadata:state'] = 'Whether the attempt session is active or locked.';
$string['privacy:metadata:lastheartbeat'] = 'Time of the most recent successful heartbeat.';
$string['privacy:metadata:timelocked'] = 'Time the guard permanently locked the attempt.';
$string['privacy:metadata:lockreason'] = 'Technical reason for the lock.';
