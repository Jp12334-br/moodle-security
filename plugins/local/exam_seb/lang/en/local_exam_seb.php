<?php
// This file is part of Moodle - http://moodle.org/

// ── Existing strings (unchanged) ─────────────────────────────────────────
$string['pluginname']               = 'Moodle Security Safe Exam Browser';
$string['cardtitle']                = 'Safe Exam Browser';
$string['carddescription']          = 'This software is required to take the protected assessments in this course.';
$string['downloadbutton']           = 'Download Safe Exam Browser for Windows';
$string['instructiondownload']      = 'Click the download button.';
$string['instructionrun']           = 'Open the downloaded file.';
$string['instructioninstall']       = 'Select "I agree to the license terms and conditions", then select "Install".';
$string['instructionauthorize']     = 'When Windows asks for permission, select "Yes".';
$string['instructionreturn']        = 'When installation finishes, select "Close", return to the course and open the assessment.';
$string['manualprompt']             = 'Need help installing it? Follow each step in the illustrated guide.';
$string['manualbutton']             = 'View installation guide (PDF)';
$string['manualunavailable']        = 'The Safe Exam Browser installation guide is temporarily unavailable.';
$string['homologatedversion']       = 'Approved version: {$a}';
$string['installerunavailable']     = 'Installer temporarily unavailable';
$string['configureinstaller']       = 'Configure installer';
$string['coursedoesnotrequireseb']  = 'This course does not have a quiz which requires Safe Exam Browser.';
$string['installerheading']         = 'Approved Windows installer';
$string['installerheading_desc']    = 'Approved package: SEB 3.10.2.920 for Windows, digitally signed by ETH Zurich. Only the exact validated file is made available to students.';
$string['installer']                = 'SEB installer (.exe)';
$string['installer_desc']           = 'Upload SEB_3.10.2.920_SetupBundle.exe. A different file or modified package will be rejected by the download endpoint.';
$string['policyheading']            = 'Native Moodle SEB configuration';
$string['policyheading_desc']       = 'The code-owned template "Moodle Security - SEB Windows 3.10.2 (Padrão)" is installed automatically. Every SEB-enabled quiz without attempts uses it. Quizzes with attempts remain unchanged.';
$string['launchquizbutton']         = 'Start assessment';
$string['startexam']                = 'Start exam';
$string['configureattempts']        = 'Configure number of attempts';
$string['attemptlimitreached']      = 'The assessment attempt limit has been reached.';

// ── New step instruction ─────────────────────────────────────────────────
$string['instructionverify']        = 'Click "Run Quick SEB Test" below to validate your installation and unlock assessments.';

// ── Validation card – not-validated state ────────────────────────────────
$string['cardverifybutton']         = 'Run Quick SEB Test';

// ── Validation card – validated state ────────────────────────────────────
$string['cardtitlevalid']           = '✓ Safe Exam Browser validated on this device';
$string['cardvaliduntil']           = 'Valid until {$a}';
$string['cardbadgevalid']           = 'Device validated';
$string['cardwarnexpiry']           = 'Your SEB validation is expiring soon.';
$string['cardrevalidate']           = 'Click here to renew';

// ── Quiz-page pre-flight block ───────────────────────────────────────────
$string['quizlockedtitle']          = 'Safe Exam Browser validation required';
$string['quizlockeddesc']           = 'To start this assessment you must first confirm that Safe Exam Browser is installed on this computer. Click the button below to run the quick test (less than 10 seconds).';

// ── verify_client.php page ───────────────────────────────────────────────
$string['verifypagetitle']          = 'Safe Exam Browser verification';
$string['verifysuccess']            = 'Safe Exam Browser validated successfully!';
$string['verifyvaliduntil']         = 'This computer is cleared to take assessments until {$a}.';
$string['verifyclosing']            = 'Safe Exam Browser will close automatically in a moment…';
$string['verifynotfromseb']         = 'This page must be opened from inside Safe Exam Browser. Use the "Run Quick SEB Test" button on the course page.';
$string['backtocourse']             = 'Back to course';

// ── Feedback and timeout of SEB verification ─────────────────────────────
$string['verifywaiting']            = 'Waiting for Safe Exam Browser to open… (up to 30 seconds)';
$string['verifytimeouttitle']       = 'Unable to open Safe Exam Browser';
$string['verifytimeoutdesc']        = 'The software was not detected or took too long to respond. Please ensure Safe Exam Browser is installed on this computer before trying again.';
$string['verifyretry']              = 'Try again';

// ── Developer / testing tools ────────────────────────────────────────────
$string['devtoggle']                = 'Dev: Toggle validation';
$string['devtoggled_valid']         = 'Developer Mode: SEB validation successfully activated (+30 days).';
$string['devtoggled_invalid']       = 'Developer Mode: SEB validation successfully revoked.';

$string['strictrequired'] = 'This assessment can only be opened in Safe Exam Browser. Use the preparation page to start it.';
$string['prepareexam'] = 'Prepare and open the assessment in SEB';
$string['handoffdenied'] = 'The SEB login link is unavailable or expired. Return to your browser, sign in and start the assessment again.';

$string['cleanuplaunches'] = 'Remove expired SEB login links';

$string['submittedtitle'] = 'Assessment submitted';
$string['submittedmessage'] = 'Your answers were submitted. Safe Exam Browser will close and the course will be shown in your regular browser.';
$string['closedtitle'] = 'Attempt closed';
$string['closedmessage'] = 'This attempt was closed and cannot be resumed. Safe Exam Browser will remain open.';
$string['quitseb'] = 'Close Safe Exam Browser';
$string['keepopen'] = 'Keep this page open. It will return to the course after the assessment is submitted or closed.';
