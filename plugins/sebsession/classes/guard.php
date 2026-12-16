<?php
// This file is part of Moodle - http://moodle.org/

namespace quizaccess_sebsession;

defined('MOODLE_INTERNAL') || die();

/**
 * Persistent one-session guard for SEB quiz attempts.
 */
final class guard {
    /** Heartbeat interval used by the browser. */
    public const HEARTBEAT_INTERVAL = 10;

    /** Maximum time without a heartbeat before an attempt is locked. */
    public const STALE_AFTER = 30;

    public static function fingerprint(): string { return self::current_session_hash(); }

    public static function has_started(int $quizid, int $userid): bool {
        global $DB;
        return $DB->record_exists('quiz_attempts', ['quiz' => $quizid, 'userid' => $userid, 'preview' => 0]);
    }

    private static function permit(int $attemptid, string $page, string $nonce): void {
        global $SESSION;
        if (!isset($SESSION->sebsession_entries)) { $SESSION->sebsession_entries = []; }
        $SESSION->sebsession_entries[$attemptid] = ['page' => $page, 'nonce' => $nonce];
    }

    public static function open_page(int $attemptid, int $userid, string $page): bool {
        global $DB, $SESSION;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
        if (!$record) { self::abandon($attemptid, $userid); return false; }
        if (self::check_attempt($attemptid, $userid) !== false) { return false; }
        $permit = $SESSION->sebsession_entries[$attemptid] ?? null;
        unset($SESSION->sebsession_entries[$attemptid]);
        $nonce = optional_param('sebnav', '', PARAM_ALPHANUM);
        if (!$permit || !in_array($permit['page'], ['*', $page], true) || !hash_equals($permit['nonce'], $nonce)) {
            self::lock($record, 'page_reentry', time()); return false;
        }
        $DB->execute('UPDATE {quizaccess_sebsession} SET pagelease = :lease, lastheartbeat = :now, timemodified = :modified WHERE id = :id AND state = :active',
            ['lease' => bin2hex(random_bytes(32)), 'now' => time(), 'modified' => time(), 'id' => $record->id, 'active' => self::STATE_ACTIVE]);
        return $DB->get_field('quizaccess_sebsession', 'state', ['id' => $record->id]) === self::STATE_ACTIVE;
    }

    public static function transition(int $attemptid, int $userid, string $lease, string $page = '*', bool $nonce = false) {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
        if (!$record || self::check_attempt($attemptid, $userid, true) !== false) { return false; }
        if ($lease === '' || !hash_equals((string)$record->pagelease, $lease)) {
            self::lock($record, 'invalid_navigation', time()); return false;
        }
        $DB->set_field('quizaccess_sebsession', 'pagelease', '', ['id' => $record->id]);
        $value = $nonce ? bin2hex(random_bytes(32)) : '';
        self::permit($attemptid, $page, $value);
        return $value;
    }

    public static function page_is_current(int $attemptid, int $userid, string $lease): bool {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
        return $record && $lease !== '' && hash_equals((string)$record->pagelease, $lease)
            && self::check_attempt($attemptid, $userid, true) === false;
    }

    public static function leave_page(int $attemptid, int $userid, string $lease): void {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
        if ($record && $record->state === self::STATE_ACTIVE && $lease !== ''
                && hash_equals($record->sessionhash, self::current_session_hash())
                && hash_equals((string)$record->pagelease, $lease)) {
            self::lock($record, 'page_closed', time());
        }
    }

    public static function abandon(int $attemptid, int $userid): void {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
        if (!$record) {
            $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid, 'userid' => $userid]);
            if (!$attempt || !self::quiz_requires_seb((int)$attempt->quiz)) { return; }
            $record = (object)['attemptid' => $attemptid, 'quizid' => $attempt->quiz, 'userid' => $userid,
                'sessionhash' => self::current_session_hash(), 'state' => self::STATE_ACTIVE,
                'lastheartbeat' => time(), 'timelocked' => 0, 'lockreason' => null,
                'timecreated' => time(), 'timemodified' => time()];
            try { $record->id = $DB->insert_record('quizaccess_sebsession', $record); }
            catch (\dml_write_exception $exception) {
                $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid, 'userid' => $userid]);
                if (!$record) { throw $exception; }
            }
        }
        self::lock($record, 'resume_denied', time());
    }

    public static function expire_stale(int $attemptid): void {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid]);
        $limit = $record && empty($record->pagelease) ? 120 : self::STALE_AFTER;
        if ($record && $record->state === self::STATE_ACTIVE && time() - $record->lastheartbeat > $limit) {
            self::lock($record, 'heartbeat_timeout', time());
        }
    }

    public static function finish_attempt(int $attemptid): bool {
        global $DB;
        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid]);
        if (!$record || $record->state === 'finished') { return false; }
        $DB->execute('UPDATE {quizaccess_sebsession} SET state = :done, pagelease = :empty WHERE id = :id AND state IN (:active, :locked)',
            ['done' => 'finished', 'empty' => '', 'id' => $record->id,
                'active' => self::STATE_ACTIVE, 'locked' => self::STATE_LOCKED]);
        return $DB->get_field('quizaccess_sebsession', 'state', ['id' => $record->id]) === 'finished';
    }

    private const STATE_ACTIVE = 'active';
    private const STATE_LOCKED = 'locked';

    /**
     * Register an attempt if it is a real attempt to a quiz requiring native SEB.
     */
    public static function register_attempt(int $attemptid): void {
        global $DB;

        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
        if (!$attempt || !self::quiz_requires_seb((int) $attempt->quiz)) {
            return;
        }
        if ($DB->record_exists('quizaccess_sebsession', ['attemptid' => $attemptid])) {
            return;
        }

        $now = time();
        $record = (object) [
            'attemptid' => $attemptid,
            'quizid' => (int) $attempt->quiz,
            'userid' => (int) $attempt->userid,
            'sessionhash' => self::current_session_hash(),
            'state' => self::STATE_ACTIVE,
            'lastheartbeat' => $now,
            'timelocked' => 0,
            'lockreason' => null,
            'timecreated' => $now,
            'timemodified' => $now,
        ];

        try {
            $DB->insert_record('quizaccess_sebsession', $record);
        } catch (\dml_write_exception $exception) {
            // A concurrent request may have registered the same attempt first.
            if (!$DB->record_exists('quizaccess_sebsession', ['attemptid' => $attemptid])) {
                throw $exception;
            }
        }
        self::permit($attemptid, 'attempt.php', '');
    }

    /**
     * Check access and optionally record a heartbeat.
     *
     * @return string|false False when access is allowed, otherwise the localised lock message.
     */
    public static function check_attempt(int $attemptid, int $userid, bool $touch = false) {
        global $DB;

        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
        if (!$attempt || (int) $attempt->userid !== $userid
                || !self::quiz_requires_seb((int)$attempt->quiz)) {
            return false;
        }

        if (!in_array($attempt->state, ['inprogress', 'overdue'], true)) {
            return get_string('attemptlocked', 'quizaccess_sebsession');
        }

        $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid]);
        if (!$record) {
            $enforcementstart = (int) get_config('quizaccess_sebsession', 'enforcementstart');
            if ($enforcementstart > 0 && (int) $attempt->timestart >= $enforcementstart) {
                return get_string('attemptlocked', 'quizaccess_sebsession');
            }

            // One-time adoption of an attempt which was already active when the plugin was installed.
            self::register_attempt($attemptid);
            $record = $DB->get_record('quizaccess_sebsession', ['attemptid' => $attemptid]);
            if (!$record) {
                return false;
            }
        }

        if ($record->state === self::STATE_LOCKED) {
            return get_string('attemptlocked', 'quizaccess_sebsession');
        }

        $now = time();
        $limit = empty($record->pagelease) ? 120 : self::STALE_AFTER;
        if ($now - (int) $record->lastheartbeat > $limit) {
            self::lock($record, 'heartbeat_timeout', $now);
            return get_string('attemptlocked', 'quizaccess_sebsession');
        }

        if (!hash_equals($record->sessionhash, self::current_session_hash())) {
            self::lock($record, 'session_changed', $now);
            return get_string('attemptlocked', 'quizaccess_sebsession');
        }

        if ($touch) {
            $DB->set_field('quizaccess_sebsession', 'lastheartbeat', $now, ['id' => $record->id]);
            $DB->set_field('quizaccess_sebsession', 'timemodified', $now, ['id' => $record->id]);
        }

        return false;
    }

    /**
     * Return whether an active record exists for an attempt.
     */
    public static function is_active(int $attemptid, int $userid): bool {
        global $DB;

        return $DB->record_exists('quizaccess_sebsession', [
            'attemptid' => $attemptid,
            'userid' => $userid,
            'state' => self::STATE_ACTIVE,
        ]);
    }

    /**
     * Remove all guard state for a deleted or completed attempt.
     */
    public static function remove_attempt(int $attemptid): void {
        global $DB;

        $DB->delete_records('quizaccess_sebsession', ['attemptid' => $attemptid]);
    }

    /**
     * Whether Moodle's native SEB rule is enabled for a quiz.
     */
    private static function quiz_requires_seb(int $quizid): bool {
        global $DB;

        return $DB->record_exists_select(
            'quizaccess_seb_quizsettings',
            'quizid = :quizid AND requiresafeexambrowser <> :disabled',
            ['quizid' => $quizid, 'disabled' => 0],
        );
    }

    /**
     * Produce a non-reversible identifier for the current Moodle session.
     */
    private static function current_session_hash(): string {
        global $CFG, $USER;

        $sessionid = session_id();
        if ($sessionid === '') {
            $sessionid = !empty($USER->sesskey) ? $USER->sesskey : 'no-web-session';
        }
        $key = !empty($CFG->siteidentifier) ? $CFG->siteidentifier : $CFG->wwwroot;

        return hash_hmac('sha256', $sessionid . '|' . (int) $USER->id, $key);
    }

    /** Close an interrupted attempt through Moodle's normal submission flow. */
    private static function close_attempt(int $attemptid, int $now): void {
        global $DB;

        $attempt = $DB->get_record('quiz_attempts', ['id' => $attemptid], 'id, state');
        if (!$attempt || !in_array($attempt->state, ['inprogress', 'overdue'], true)) {
            return;
        }

        $quizattempt = \mod_quiz\quiz_attempt::create($attemptid);
        $quizattempt->process_submit($now, false, $now, false);
        $quizattempt->process_grade_submission($now);
    }

    /** Lock the active page first, then finish the interrupted Moodle attempt. */
    private static function lock(\stdClass $record, string $reason, int $now): void {
        global $DB;

        $sql = "UPDATE {quizaccess_sebsession}
                   SET state = :locked,
                       timelocked = :timelocked,
                       lockreason = :lockreason,
                       timemodified = :timemodified
                 WHERE id = :id AND state = :active";
        $DB->execute($sql, [
            'locked' => self::STATE_LOCKED,
            'timelocked' => $now,
            'lockreason' => $reason,
            'timemodified' => $now,
            'id' => $record->id,
            'active' => self::STATE_ACTIVE,
        ]);
        if ($DB->get_field('quizaccess_sebsession', 'state', ['id' => $record->id]) === self::STATE_LOCKED) {
            self::close_attempt((int)$record->attemptid, $now);
        }
    }
}
