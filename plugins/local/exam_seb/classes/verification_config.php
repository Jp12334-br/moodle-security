<?php
namespace local_exam_seb;
defined('MOODLE_INTERNAL') || die();

/** Shared configuration generation and validation for the preparation test. */
final class verification_config {
    public static function start_url(int $courseid, string $token): string {
        return (new \moodle_url('/local/exam_seb/verify_client.php', [
            'courseid' => $courseid, 'token' => $token,
        ]))->out(false);
    }

    public static function build(int $courseid, string $token): string {
        $xml = file_get_contents(__DIR__ . '/../resources/exam-canonical-3.10.2.seb');
        $doc = new \DOMDocument();
        if (!$doc->loadXML($xml, LIBXML_NONET)) { throw new \coding_exception('Invalid SEB configuration'); }
        $dict = $doc->getElementsByTagName('dict')->item(0);
        $values = [
            'startURL' => ['string', self::start_url($courseid, $token)],
            'quitURL' => ['string', (new \moodle_url('/local/exam_seb/verify_client.php', [
                'courseid' => $courseid, 'quit' => 1,
            ]))->out(false)],
            'examSessionClearCookiesOnStart' => ['true', ''],
            'examSessionClearCookiesOnEnd' => ['true', ''],
            'allowQuit' => ['true', ''], 'quitURLConfirm' => ['false', ''],
            'sendBrowserExamKey' => ['true', ''], 'allowVideoCapture' => ['true', ''],
            'browserWindowWebView' => ['integer', '3'],
        ];
        foreach ($values as $name => [$type, $value]) {
            $oldkey = null;
            foreach ($dict->childNodes as $node) {
                if ($node->nodeName === 'key' && $node->textContent === $name) { $oldkey = $node; break; }
            }
            if ($oldkey) {
                $oldvalue = $oldkey->nextSibling;
                while ($oldvalue && $oldvalue->nodeType !== XML_ELEMENT_NODE) { $oldvalue = $oldvalue->nextSibling; }
                if ($oldvalue) { $dict->removeChild($oldvalue); }
                $dict->removeChild($oldkey);
            }
            $key = $doc->createElement('key'); $key->appendChild($doc->createTextNode($name));
            $dict->appendChild($key);
            $element = $doc->createElement($type);
            if ($value !== '') { $element->appendChild($doc->createTextNode($value)); }
            $dict->appendChild($element);
        }
        return $doc->saveXML();
    }

    public static function user_for_token(string $token, int $courseid): ?\stdClass {
        global $DB;
        $userid = validation_service::get_user_by_token($token);
        if (!$userid || $courseid <= SITEID) { return null; }
        $user = $DB->get_record('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0, 'confirmed' => 1]);
        if (!$user || (!is_siteadmin($user) && !is_enrolled(\context_course::instance($courseid), $user, '', true))) {
            return null;
        }
        return $user;
    }

    public static function valid_request(int $courseid, string $token, string $header): bool {
        if (!preg_match('/^[a-f0-9]{64}$/i', $header)) { return false; }
        $key = \quizaccess_seb\config_key::generate(self::build($courseid, $token))->get_hash();
        return hash_equals(hash('sha256', self::start_url($courseid, $token) . $key), strtolower($header));
    }
}
