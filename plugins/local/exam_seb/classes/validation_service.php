<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Manages the 30-day device validation pass for Safe Exam Browser.
 *
 * A validation record is written when the student successfully completes the
 * handshake from inside SEB. While the record is active, every SEB-protected quiz
 * in every course is accessible without requiring the student to repeat the test.
 */
final class validation_service {

    /** Validity window in seconds (30 days). */
    public const VALIDITY_SECONDS = 30 * DAYSECS;

    /** How many days before expiry to show the renewal warning. */
    public const WARN_DAYS_BEFORE = 5;

    /** Lifetime of a quick-validation launch token in seconds (15 minutes). */
    public const TOKEN_LIFETIME = 15 * MINSECS;

    /**
     * Return true when the user has an active (non-expired) validation.
     */
    public static function is_valid(int $userid): bool {
        if ($userid <= 0) {
            return false;
        }
        $until = (int) get_user_preferences('local_exam_seb_valid_until', 0, $userid);
        return $until > time();
    }

    /**
     * Return the Unix timestamp of expiry, or null if no record exists.
     */
    public static function get_expiry(int $userid): ?int {
        if ($userid <= 0) {
            return null;
        }
        $until = (int) get_user_preferences('local_exam_seb_valid_until', 0, $userid);
        return $until > 0 ? $until : null;
    }

    /**
     * Return true when the validation exists but expires within WARN_DAYS_BEFORE days.
     */
    public static function is_expiring_soon(int $userid): bool {
        $until = self::get_expiry($userid);
        if ($until === null) {
            return false;
        }
        $threshold = time() + (self::WARN_DAYS_BEFORE * DAYSECS);
        return $until > time() && $until <= $threshold;
    }

    /**
     * Record a fresh 30-day pass for the user.
     */
    public static function record(int $userid): void {
        if ($userid <= 0) {
            throw new \coding_exception('Invalid userid passed to validation_service::record().');
        }
        $until = time() + self::VALIDITY_SECONDS;
        set_user_preference('local_exam_seb_valid_until', $until, $userid);
        set_user_preference('local_exam_seb_validated_at', time(), $userid);
    }

    /**
     * Clear the validation pass (force re-validation on next visit).
     */
    public static function invalidate(int $userid): void {
        unset_user_preference('local_exam_seb_valid_until', $userid);
        unset_user_preference('local_exam_seb_validated_at', $userid);
    }

    /**
     * Toggle the validation state for testing and development.
     * If the user is currently validated, invalidate them.
     * If not validated, record a new 30-day pass.
     *
     * @param int $userid
     * @return bool New state: true if now valid, false if now invalid.
     */
    public static function toggle(int $userid): bool {
        if (self::is_valid($userid)) {
            self::invalidate($userid);
            return false;
        }
        self::record($userid);
        return true;
    }

    /**
     * Set an explicit validation state for a user.
     *
     * @param int $userid
     * @param bool $valid True to validate (30 days), false to invalidate.
     * @return void
     */
    public static function set_state(int $userid, bool $valid): void {
        if ($valid) {
            self::record($userid);
        } else {
            self::invalidate($userid);
        }
    }

    /**
     * Generate and store a temporary cryptographic token for launching the SEB test.
     */
    public static function create_token(int $userid): string {
        if ($userid <= 0) {
            throw new \coding_exception('Invalid userid passed to validation_service::create_token().');
        }

        $current = (string)get_user_preferences('local_exam_seb_verify_token', '', $userid);
        if ($current !== '' && self::get_user_by_token($current) === $userid) { return $current; }
        $token = bin2hex(random_bytes(16));
        $expires = time() + self::TOKEN_LIFETIME;

        set_user_preference('local_exam_seb_verify_token', $token, $userid);
        set_user_preference('local_exam_seb_verify_token_exp', $expires, $userid);

        return $token;
    }

    /**
     * Retrieve the user ID associated with a valid, non-expired verification token.
     */
    public static function get_user_by_token(string $token): ?int {
        global $DB;

        if (empty($token) || !preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }

        $preference = $DB->get_record('user_preferences', [
            'name'  => 'local_exam_seb_verify_token',
            'value' => $token,
        ]);

        if (!$preference) {
            return null;
        }

        $userid = (int) $preference->userid;
        $expires = (int) get_user_preferences('local_exam_seb_verify_token_exp', 0, $userid);

        if ($expires < time()) {
            self::consume_token($token);
            return null;
        }

        return $userid;
    }

    /**
     * Invalidate a verification token once used.
     */
    public static function consume_token(string $token): void {
        global $DB;

        if (empty($token)) {
            return;
        }

        $preference = $DB->get_record('user_preferences', [
            'name'  => 'local_exam_seb_verify_token',
            'value' => $token,
        ]);

        if ($preference) {
            unset_user_preference('local_exam_seb_verify_token', $preference->userid);
            unset_user_preference('local_exam_seb_verify_token_exp', $preference->userid);
        }
    }
}
