<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

use qbank_assessmentimporter\form\review_form;

/** Applies reviewed edits and checks publication constraints. */
class review {
    private const COMPONENT = 'qbank_assessmentimporter';

    public static function apply(array $state, \stdClass $data): array {
        $state['title'] = self::bounded($data->title ?? '', 200);
        $state['context'] = self::bounded($data->shared ?? '');
        $state['category'] = (int)$data->category;
        $state['quiz'] = !empty($data->quiz);
        $state['checked'] = !empty($data->checked);
        $questions = [];
        foreach ($state['questions'] as $q) {
            $id = $q['id'];
            if (!empty($data->{$id . '_remove'})) {
                continue;
            }
            $options = review_form::alternatives($q);
            $q['title'] = self::bounded($data->{$id . '_title'} ?? '', 200);
            $q['body'] = self::bounded($data->{$id . '_body'} ?? '');
            $q['score_input'] = self::bounded($data->{$id . '_score'} ?? '', 20);
            $type = $data->{$id . '_type'} ?? '';
            if (!in_array($type, ['essay', 'truefalse', 'multichoice', 'multiple'], true)) {
                throw new \moodle_exception('invalidreview', self::COMPONENT);
            }
            $q['type'] = $type === 'multiple' ? 'multichoice' : $type;
            $q['multiple_answers'] = $type === 'multiple';
            $truth = $data->{$id . '_truth'} ?? 'unset';
            $q['true_answer'] = $truth === 'unset' ? null : $truth === 'true';
            $q['alternatives'] = [];
            foreach ($options as $alt) {
                $name = $id . '_alt_' . $alt['id'];
                // Hidden controls may be absent. Preserve alternative evidence until the teacher edits or removes it.
                $body = self::bounded($data->{$name} ?? $alt['body']);
                if ($body !== '') {
                    $alt['body'] = $body;
                    if (isset($data->{$name})) {
                        $alt['correct'] = !empty($data->{$name . '_correct'});
                    }
                    $q['alternatives'][] = $alt;
                }
            }
            $q['answer_key_explicit'] = $q['type'] === 'truefalse' ? $q['true_answer'] !== null
                : in_array(true, array_column($q['alternatives'], 'correct'), true);
            $questions[] = $q;
        }
        $state['questions'] = $questions;
        foreach ($state['assets'] as $id => &$asset) {
            $asset['alt'] = self::bounded($data->{$id . '_alttext'} ?? '', 200);
        }
        unset($asset);
        return $state;
    }

    /** @return array Asset IDs actively used in the assessment. */
    public static function used_assets(array $state, bool $includedonly = true): array {
        $texts = [$state['context']];
        foreach ($state['questions'] as $q) {
            $texts[] = $q['body'];
            if (!$includedonly || $q['type'] === 'multichoice') {
                array_push($texts, ...array_column($q['alternatives'], 'body'));
            }
        }
        $used = [];
        foreach ($texts as $text) {
            preg_match_all('/^[\\h]*\\[\\[img:([a-z0-9_]+)\\]\\][\\h]*$/m', str_replace("\r", '', $text), $matches);
            $used = array_merge($used, $matches[1]);
        }
        return array_unique($used);
    }

    public static function validate(array $state): void {
        if (!$state['questions']) {
            throw new \moodle_exception('issue_no_questions', self::COMPONENT);
        }
        $used = self::used_assets($state);
        foreach ($used as $id) {
            if (!isset($state['assets'][$id])) {
                throw new \moodle_exception('missingimage', self::COMPONENT, '', $id);
            }
        }
        if (array_diff(array_keys($state['assets']), $used)) {
            throw new \moodle_exception('unassignedimages', self::COMPONENT);
        }
        $points = 0;
        foreach ($state['questions'] as $q) {
            $number = $q['number'];
            if ($q['body'] === '') {
                throw new \moodle_exception('questionempty', self::COMPONENT, '', $number);
            }
            $score = str_replace(',', '.', $q['score_input']);
            if (!preg_match('/^\d{1,5}(?:\.\d{1,7})?$/D', $score) || (float)$score > 10000) {
                throw new \moodle_exception('scoreinvalid', self::COMPONENT, '', $number);
            }
            $points += (float)$score;
            if ($q['type'] === 'truefalse' && $q['true_answer'] === null) {
                throw new \moodle_exception('keyrequired', self::COMPONENT, '', $number);
            }
            if ($q['type'] === 'multichoice') {
                $count = count(array_filter(array_column($q['alternatives'], 'correct')));
                if (count($q['alternatives']) < 2 || !$q['answer_key_explicit'] ||
                        (!$q['multiple_answers'] && $count !== 1) || ($q['multiple_answers'] && $count < 2)) {
                    throw new \moodle_exception('keyrequired', self::COMPONENT, '', $number);
                }
                if ($q['multiple_answers']) {
                    moodle_xml::fractions($count, $number);
                }
            }
        }
        if ($points > 99999) {
            throw new \moodle_exception('totalscoreinvalid', self::COMPONENT);
        }
    }

    /** Adds an empty review entry for a teacher to transcribe a missed source question. */
    public static function add_question(array $state): array {
        if (count($state['questions']) >= 50) {
            throw new \moodle_exception('issue_question_limit', self::COMPONENT);
        }
        $numbers = array_column($state['questions'], 'number');
        $number = 1;
        while (in_array($number, $numbers, true)) {
            $number++;
        }
        $state['questions'][] = [
            'id' => 'q_' . bin2hex(random_bytes(5)), 'number' => $number, 'title' => '',
            'body' => '', 'score_input' => '0', 'type' => 'essay', 'true_answer' => null,
            'alternatives' => [], 'multiple_answers' => false, 'answer_key_explicit' => false, 'issues' => [],
        ];
        return $state;
    }

    private static function bounded(string $value, int $limit = 100000): string {
        if (strlen($value) > $limit * 4 || \core_text::strlen($value) > $limit) {
            throw new \moodle_exception('issue_text_limit', self::COMPONENT);
        }
        // Keep exactly the printable XML 1.0 character set.
        return trim(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '');
    }
}
