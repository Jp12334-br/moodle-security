<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter\form;

use qbank_assessmentimporter\engine_client;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/repository/lib.php');

/** Accepts one assessment input and optional permission for AI processing. */
class source_form extends \moodleform {
    protected function definition(): void {
        $form = $this->_form;
        $c = 'qbank_assessmentimporter';
        $form->addElement('hidden', 'cmid', $this->_customdata['cmid']);
        $form->setType('cmid', PARAM_INT);
        $form->addElement('text', 'title', get_string('assessmenttitle', $c), ['maxlength' => 200]);
        $form->setType('title', PARAM_TEXT);
        $form->addElement('select', 'language', get_string('patternlanguage', $c), [
            'auto' => get_string('detectlanguage', $c),
            'pt_br' => get_string('languagept', $c), 'en' => get_string('languageen', $c),
        ]);
        $form->setDefault('language', 'auto');
        $form->addElement('textarea', 'text', get_string('sourcetext', $c), ['rows' => 12, 'class' => 'w-100']);
        $form->setType('text', PARAM_RAW);
        $form->addElement('filepicker', 'pdf', get_string('sourcepdf', $c), null, [
            'accepted_types' => ['.pdf'], 'maxbytes' => engine_client::MAX_PDF, 'return_types' => FILE_INTERNAL,
        ]);
        if ($this->_customdata['fallback']) {
            $form->addElement('advcheckbox', 'allowfallback', get_string('allowfallback', $c),
                get_string('allowfallback_desc', $c));
        }
        $this->add_action_buttons(false, get_string('interpret', $c));
    }

    public function validation($data, $files): array {
        global $USER;
        $errors = parent::validation($data, $files);
        $c = 'qbank_assessmentimporter';
        $hastext = trim($data['text'] ?? '') !== '';
        $draftid = (int)($data['pdf'] ?? 0);
        $usercontext = \context_user::instance($USER->id);
        $haspdf = $draftid > 0 && (bool)get_file_storage()->get_area_files(
            $usercontext->id, 'user', 'draft', $draftid, 'id', false,
        );
        if ($hastext === $haspdf) {
            $errors['text'] = get_string('singleinput', $c);
        } else if ($hastext && (strlen($data['text']) > 400_000 || \core_text::strlen($data['text']) > engine_client::MAX_TEXT)) {
            $errors['text'] = get_string('issue_text_limit', $c);
        }
        return $errors;
    }
}
