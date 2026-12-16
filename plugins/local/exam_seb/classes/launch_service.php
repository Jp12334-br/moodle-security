<?php
namespace local_exam_seb;
defined('MOODLE_INTERNAL') || die();

/** One-use browser-to-SEB login, separate from the preparation pass. */
final class launch_service {
    public const LIFETIME = 300;

    public static function authorised(\stdClass $user, int $cmid): bool {
        if ($user->deleted || $user->suspended || !$user->confirmed || $user->auth === 'nologin'
                || isguestuser($user) || !course_service::cm_requires_seb($cmid)) { return false; }
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $context = \context_module::instance($cmid);
        return has_capability('mod/quiz:view', $context, $user)
            && (has_capability('mod/quiz:attempt', $context, $user) || has_capability('mod/quiz:preview', $context, $user))
            && (is_siteadmin($user) || is_enrolled(\context_course::instance($cm->course), $user, '', true)
                || has_capability('moodle/course:view', \context_course::instance($cm->course), $user))
            && (validation_service::is_valid((int)$user->id) || has_capability('mod/quiz:preview', $context, $user));
    }

    public static function issue(int $cmid): string {
        global $DB, $USER;
        if (!isloggedin() || \core\session\manager::is_loggedinas() || !self::authorised($USER, $cmid)) { throw new \moodle_exception('handoffdenied', 'local_exam_seb'); }
        $source = \core\session\manager::get_session_by_sid(session_id());
        if (!$source || (int)$source->userid !== (int)$USER->id) { throw new \moodle_exception('handoffdenied', 'local_exam_seb'); }
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $key = \quizaccess_seb\seb_quiz_settings::get_config_key_by_quiz_id($cm->instance);
        if (!$key) { throw new \moodle_exception('handoffdenied', 'local_exam_seb'); }
        $DB->delete_records_select('local_exam_seb_launch', 'state = :state AND expires <= :now', ['state' => 'issued', 'now' => time()]);
        $token = bin2hex(random_bytes(32));
        $DB->insert_record('local_exam_seb_launch', (object)[
            'tokenhash' => hash('sha256', $token), 'userid' => $USER->id, 'cmid' => $cmid,
            'originsessionid' => $source->id, 'configkey' => $key,
            'timecreated' => time(), 'expires' => time() + self::LIFETIME,
        ]);
        return $token;
    }

    public static function resolve(string $token, int $cmid): ?\stdClass {
        global $DB, $CFG;
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) { return null; }
        $grant = $DB->get_record('local_exam_seb_launch', ['tokenhash' => hash('sha256', $token), 'cmid' => $cmid, 'state' => 'issued']);
        if (!$grant) { return null; }
        if ($grant->expires <= time()) { $DB->delete_records('local_exam_seb_launch', ['id' => $grant->id]); return null; }
        $source = $DB->get_record('sessions', ['id' => $grant->originsessionid, 'userid' => $grant->userid]);
        $user = $DB->get_record('user', ['id' => $grant->userid]);
        if (!$source || $source->timemodified + $CFG->sessiontimeout <= time()
                || !\core\session\manager::session_exists($source->sid)
                || !$user || !self::authorised($user, $cmid)) { return null; }
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $key = \quizaccess_seb\seb_quiz_settings::get_config_key_by_quiz_id($cm->instance);
        if (!$key || !hash_equals($grant->configkey, $key)) { return null; }
        return $grant;
    }

    public static function start_url(int $cmid, string $token): string {
        return (new \moodle_url('/local/exam_seb/handoff.php', ['cmid' => $cmid, 'token' => $token]))->out(false);
    }

    public static function config(int $cmid, string $token): string {
        $cm = get_coursemodule_from_id('quiz', $cmid, 0, false, MUST_EXIST);
        $xml = \quizaccess_seb\seb_quiz_settings::get_config_by_quiz_id($cm->instance);
        $doc = new \DOMDocument();
        if (!$xml || !$doc->loadXML($xml, LIBXML_NONET)) { throw new \coding_exception('Missing SEB config'); }
        $dict = $doc->getElementsByTagName('dict')->item(0);
        $values = [
            'startURL' => ['string', self::start_url($cmid, $token)],
            'quitURL' => ['string', ''],
            'examSessionClearCookiesOnStart' => ['true', ''],
            'examSessionClearCookiesOnEnd' => ['false', ''],
            'removeBrowserProfile' => ['false', ''],
            'examSessionReconfigureAllow' => ['true', ''],
            'examSessionReconfigureConfigURL' => ['string', self::native_config_url($cmid)],
            'downloadAndOpenSebConfig' => ['true', ''],
            'sendBrowserExamKey' => ['true', ''],
        ];
        foreach ($values as $name => [$type, $value]) {
            $old = null;
            foreach ($dict->childNodes as $node) {
                if ($node->nodeName === 'key' && $node->textContent === $name) { $old = $node; break; }
            }
            if ($old) {
                $next = $old->nextSibling;
                while ($next && $next->nodeType !== XML_ELEMENT_NODE) { $next = $next->nextSibling; }
                if ($next) { $dict->removeChild($next); }
                $dict->removeChild($old);
            }
            $key = $doc->createElement('key'); $key->appendChild($doc->createTextNode($name)); $dict->appendChild($key);
            $element = $doc->createElement($type);
            if ($value !== '') { $element->appendChild($doc->createTextNode($value)); }
            $dict->appendChild($element);
        }
        return $doc->saveXML();
    }

    public static function native_config_url(int $cmid): string {
        return (new \moodle_url('/mod/quiz/accessrule/seb/config.php', ['cmid' => $cmid]))->out(false);
    }

    public static function valid_client(int $cmid, string $token): bool {
        if (strpos($_SERVER['HTTP_USER_AGENT'] ?? '', 'SEB') === false) { return false; }
        $received = trim($_SERVER['HTTP_X_SAFEEXAMBROWSER_CONFIGKEYHASH'] ?? '');
        $key = \quizaccess_seb\config_key::generate(self::config($cmid, $token))->get_hash();
        return hash_equals(hash('sha256', self::start_url($cmid, $token) . $key), $received);
    }

    public static function consume(string $token, int $cmid): ?\stdClass {
        global $DB;
        $lock = \core\lock\lock_config::get_lock_factory('local_exam_seb')->get_lock('login_' . hash('sha256', $token), 10);
        if (!$lock) { return null; }
        try {
            $grant = self::resolve($token, $cmid);
            if (!$grant || !self::valid_client($cmid, $token)) { return null; }
            $user = $DB->get_record('user', ['id' => $grant->userid], '*', MUST_EXIST);
            $DB->set_field('local_exam_seb_launch', 'state', 'consumed', ['id' => $grant->id]);
            return $user;
        } finally { $lock->release(); }
    }
    public static function activate(string $token, int $cmid): void {
        global $DB, $USER;
        $row = $DB->get_record('local_exam_seb_launch', ['tokenhash' => hash('sha256', $token), 'cmid' => $cmid, 'userid' => $USER->id, 'state' => 'consumed'], '*', MUST_EXIST);
        $row->state = 'launched';
        $row->sessionhash = \quizaccess_sebsession\guard::fingerprint();
        $DB->update_record('local_exam_seb_launch', $row);
    }
    public static function mark_started(int $attemptid): void {
        global $DB;
        $a = $DB->get_record('quiz_attempts', ['id' => $attemptid]);
        if (!$a) { return; }
        $cm = get_coursemodule_from_instance('quiz', $a->quiz, 0, false, MUST_EXIST);
        $rows = $DB->get_records('local_exam_seb_launch', ['userid' => $a->userid, 'cmid' => $cm->id,
            'sessionhash' => \quizaccess_sebsession\guard::fingerprint(), 'state' => 'launched']);
        foreach ($rows as $row) { $row->attemptid = $attemptid; $row->state = 'active'; $DB->update_record('local_exam_seb_launch', $row); }
    }
    public static function mark_finished(int $attemptid): void {
        global $DB;
        $DB->execute('UPDATE {local_exam_seb_launch} SET state = :done, finishedat = :now WHERE attemptid = :id AND state = :active',
            ['done' => 'finished', 'now' => time(), 'id' => $attemptid, 'active' => 'active']);
    }
    public static function mark_closed(int $attemptid): void {
        global $DB;
        $DB->execute('UPDATE {local_exam_seb_launch} SET state = :done WHERE attemptid = :id AND state = :active',
            ['done' => 'closed', 'id' => $attemptid, 'active' => 'active']);
    }

}
