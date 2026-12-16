<?php
// This file is part of Moodle - http://moodle.org/

namespace local_exam_seb;

defined('MOODLE_INTERNAL') || die();

/**
 * Owns the single SEB template distributed by Moodle Security.
 */
final class canonical_template {
    private const NAME = 'Moodle Security - SEB Windows 3.10.2 (Login integrado)';
    private const DESCRIPTION = 'Modelo canônico gerenciado pelo plugin local_exam_seb.';
    private const RESOURCE = '/resources/exam-canonical-3.10.2.seb';

    /**
     * Create or refresh the code-owned native Moodle SEB template.
     */
    public static function install_or_update(): int {
        global $DB;

        $content = file_get_contents(__DIR__ . '/..' . self::RESOURCE);
        if ($content === false || !\quizaccess_seb\helper::is_valid_seb_config($content)) {
            throw new \coding_exception('The canonical Moodle Security SEB template is missing or invalid.');
        }

        $plist = new \quizaccess_seb\property_list($content);
        $plist->set_or_update_value('quitURL', new \CFPropertyList\CFString(completion::quit_url()));
        $plist->set_or_update_value('allowQuit', new \CFPropertyList\CFBoolean(true));
        $plist->set_or_update_value('hashedQuitPassword', new \CFPropertyList\CFString(hash('sha256', '12334')));
        $plist->set_or_update_value('quitURLConfirm', new \CFPropertyList\CFBoolean(false));
        $plist->set_or_update_value('quitURLRestart', new \CFPropertyList\CFBoolean(false));
        $content = $plist->to_xml();
        $template = false;
        $configuredid = (int) get_config('local_exam_seb', 'canonicaltemplateid');
        if ($configuredid > 0) {
            $template = \quizaccess_seb\template::get_record(['id' => $configuredid]);
        }
        if (!$template) {
            $template = \quizaccess_seb\template::get_record(['name' => self::NAME]);
        }

        if ($template && $template->get('content') !== $content && $DB->record_exists_sql(
                'SELECT 1 FROM {quizaccess_seb_quizsettings} s JOIN {quiz_attempts} a ON a.quiz = s.quizid
                 WHERE s.templateid = :template AND a.preview = 0', ['template' => $template->get('id')])) {
            $template = false;
        }
        if ($template) {
            $template->set('name', self::NAME);
            $template->set('description', self::DESCRIPTION);
            $template->set('content', $content);
            $template->set('enabled', 1);
            $template->update();
        } else {
            $maxsortorder = (int) $DB->get_field_sql('SELECT MAX(sortorder) FROM {quizaccess_seb_template}');
            $template = new \quizaccess_seb\template(0, (object) [
                'name' => self::NAME,
                'description' => self::DESCRIPTION,
                'content' => $content,
                'enabled' => 1,
                'sortorder' => $maxsortorder + 1,
            ]);
            $template->create();
        }

        $templateid = (int) $template->get('id');
        set_config('canonicaltemplateid', $templateid, 'local_exam_seb');

        return $templateid;
    }
}
