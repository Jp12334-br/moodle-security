<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter\form;

defined('MOODLE_INTERNAL') || die();
require_once($CFG->libdir . '/formslib.php');
require_once($CFG->dirroot . '/repository/lib.php');

/** Edits the current assessment and collects explicit import approval. */
class review_form extends \moodleform {
    private const COMPONENT = 'qbank_assessmentimporter';

    protected function definition(): void {
        $form = $this->_form;
        $c = self::COMPONENT;
        $state = $this->_customdata['state'];
        foreach (['cmid' => $this->_customdata['cmid'], 'revision' => $state['revision']] as $key => $value) {
            $form->addElement('hidden', $key, $value);
            $form->setType($key, $key === 'cmid' ? PARAM_INT : PARAM_ALPHANUM);
            // Hidden elements must retain the submitted values for stale-revision checks.
            $form->setDefault($key, $value);
        }

        $this->field('title', 'assessmenttitle', $state['title'], false);
        $this->field('shared', 'sharedcontent', $state['context']);
        $form->addElement('static', 'markuphelp', '', get_string('markuphelp', $c));
        foreach ($state['questions'] as $q) {
            $id = $q['id'];
            $form->addElement('header', 'header_' . $id, get_string('questionnumber', $c, $q['number']));
            $form->setExpanded('header_' . $id);
            $this->field($id . '_title', 'questiontitle', $q['title'], false);
            $this->field($id . '_body', 'statement', $q['body']);
            $this->field($id . '_score', 'score', $q['score_input'], false);
            $type = $q['multiple_answers'] && $q['type'] === 'multichoice' ? 'multiple' : $q['type'];
            $this->select($id . '_type', 'questiontype', [
                'essay' => get_string('essay', $c), 'truefalse' => get_string('truefalse', $c),
                'multichoice' => get_string('singlechoice', $c), 'multiple' => get_string('multiplechoice', $c),
            ], $type);
            $know = $q['true_answer'];
            $this->select($id . '_truth', 'answerkey', [
                'unset' => get_string('unset', $c), 'true' => get_string('true', 'qtype_truefalse'),
                'false' => get_string('false', 'qtype_truefalse'),
            ], $know === null ? 'unset' : ($know ? 'true' : 'false'));
            $form->hideIf($id . '_truth', $id . '_type', 'neq', 'truefalse');
            foreach (self::alternatives($q) as $alt) {
                $label = $alt['id'];
                $name = $id . '_alt_' . $label;
                $this->field($name, 'alternative', $alt['body'], true, $label);
                $mark = $q['answer_key_explicit'] && $alt['correct'];
                $form->addElement('advcheckbox', $name . '_correct', '', get_string('correctalternative', $c, $label));
                $form->setDefault($name . '_correct', $mark ? 1 : 0);
                foreach (['essay', 'truefalse'] as $other) {
                    $form->hideIf($name, $id . '_type', 'eq', $other);
                    $form->hideIf($name . '_correct', $id . '_type', 'eq', $other);
                }
            }
            $form->addElement('advcheckbox', $id . '_remove', '', get_string('removequestion', $c));
        }

        $form->addElement('header', 'assetsection', get_string('images', $c));
        foreach ($state['assets'] as $asset) {
            $id = $asset['id'];
            $this->field($id . '_alttext', 'alttext', $asset['alt'], false, $id);
            $form->addElement('advcheckbox', $id . '_discard', '', get_string('discardimage', $c, $id));
        }
        $form->addElement('filepicker', 'newimage', get_string('addimage', $c), null, [
            'accepted_types' => ['.png', '.jpg', '.jpeg'], 'maxbytes' => 1_500_000, 'return_types' => FILE_INTERNAL,
        ]);

        $form->addElement('header', 'destination', get_string('destination', $c));
        $form->setExpanded('destination', true);
        $this->select('category', 'category', $this->_customdata['categories'],
            (string)($state['category'] ?? array_key_first($this->_customdata['categories'])));
        if ($this->_customdata['canquiz']) {
            $form->addElement('advcheckbox', 'quiz', '', get_string('createquiz', $c));
            $form->setDefault('quiz', (int)$state['quiz']);
        }
        $form->addElement('advcheckbox', 'checked', '', get_string('confirmreview', $c));
        $form->closeHeaderBefore('actions');
        $buttons = [
            $form->createElement('submit', 'refresh', get_string('savepreview', $c)),
            $form->createElement('submit', 'addquestion', get_string('addquestion', $c)),
            $form->createElement('submit', 'download', get_string('downloadxml', $c)),
            $form->createElement('submit', 'import', get_string('importconfirmed', $c)),
            $form->createElement('cancel', 'cancel', get_string('discarddraft', $c)),
        ];
        $form->addGroup($buttons, 'actions', '', [' '], false);
    }

    public static function alternatives(array $q): array {
        $alts = array_column($q['alternatives'], null, 'id');
        $target = min(20, max(4, count($alts) + 2));
        foreach (range('A', 'Z') as $id) {
            if (count($alts) >= $target) {
                break;
            }
            $alts[$id] ??= ['id' => $id, 'body' => '', 'correct' => false];
        }
        return $alts;
    }

    private function field(string $name, string $label, string $value, bool $area = true, ?string $arg = null): void {
        $form = $this->_form;
        $form->addElement($area ? 'textarea' : 'text', $name, get_string($label, self::COMPONENT, $arg),
            $area ? ['rows' => 3, 'class' => 'w-100'] : ['maxlength' => 200]);
        $form->setType($name, $area ? PARAM_RAW : PARAM_TEXT);
        $form->setDefault($name, $value);
    }

    private function select(string $name, string $label, array $options, string $value): void {
        $this->_form->addElement('select', $name, get_string($label, self::COMPONENT), $options);
        $this->_form->setDefault($name, $value);
    }
}
