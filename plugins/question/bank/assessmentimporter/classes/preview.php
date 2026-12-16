<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/** Creates the review template context and resolves draft image URLs through the File API. */
class preview {
    public static function data(array $state, draft $draft): array {
        $c = 'qbank_assessmentimporter';
        $url = static fn($id) => $draft->image_url($state['itemid'], $id);
        $render = static function ($text) use ($state, $url): string {
            try {
                return markup::render($text, $state['assets'], $url)[0];
            } catch (\moodle_exception $error) {
                return \html_writer::div(s($error->getMessage()), 'alert alert-warning');
            }
        };
        $questions = [];
        foreach ($state['questions'] as $q) {
            $alts = [];
            if ($q['type'] === 'multichoice') {
                foreach ($q['alternatives'] as $alt) {
                    $alts[] = [
                        'id' => $alt['id'], 'body' => $render($alt['body']),
                        'status' => $q['answer_key_explicit'] ? get_string($alt['correct'] ? 'correct' : 'incorrect', $c) : '',
                    ];
                }
            }
            $questions[] = [
                'label' => get_string('questionnumber', $c, $q['number']) . ' · ' . $q['title'],
                'score' => get_string('previewscore', $c, $q['score_input']),
                'body' => $render($q['body']), 'alternatives' => $alts, 'hasalternatives' => (bool)$alts,
                'truth' => $q['type'] === 'truefalse' && $q['true_answer'] !== null
                    ? get_string($q['true_answer'] ? 'true' : 'false', 'qtype_truefalse') : '',
                'issues' => self::issues($q['issues']), 'hasissues' => (bool)$q['issues'],
            ];
        }
        $assets = [];
        $used = review::used_assets($state);
        foreach ($state['assets'] as $id => $asset) {
            $assets[] = [
                'url' => $url($id), 'token' => "[[img:$id]]", 'location' => self::location($asset['source']),
                'alt' => $asset['alt'] ?: get_string('imageidentifier', $c, $id),
                'status' => get_string(in_array($id, $used, true) ? 'linkedimage' : 'pendingimage', $c),
            ];
        }
        return [
            'title' => $state['title'], 'shared' => $render($state['context']), 'questions' => $questions,
            'assets' => $assets, 'hasassets' => (bool)$assets, 'issues' => self::issues($state['issues']),
            'hasissues' => (bool)$state['issues'],
            'fallbackcalled' => !empty($state['fallback_called']),
        ];
    }

    private static function issues(array $entries): array {
        $c = 'qbank_assessmentimporter';
        $issues = [];
        foreach ($entries as $entry) {
            $key = 'issue_' . $entry['code'];
            $issues[] = [
                'message' => get_string(get_string_manager()->string_exists($key, $c) ? $key : 'issue_unknown_fragment', $c),
                'location' => self::location($entry['source']), 'fragment' => $entry['source']['fragment'] ?? '',
                'suggestion' => empty($entry['suggestion']) ? '' :
                    get_string('aisuggestion', $c, get_string('suggest_' . $entry['suggestion'], $c)),
                'target' => !isset($entry['suggested_question']) ? '' :
                    get_string('aisuggestedquestion', $c, $entry['suggested_question']),
            ];
        }
        return $issues;
    }

    private static function location(?array $source): string {
        if (!empty($source['page'])) {
            return get_string('sourcepage', 'qbank_assessmentimporter', $source['page']);
        }
        return empty($source['line']) ? '' : get_string('sourceline', 'qbank_assessmentimporter', $source['line']);
    }
}
