<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/** Converts editable block notation to HTML using a fixed set of safe elements. */
class markup {
    /** Treat extracted source characters as literal text. */
    private static function escape(string $value): string {
        return strtr($value, ['\\' => '\\\\', '[' => '\\[', ']' => '\\]']);
    }

    public static function from_blocks(array $blocks): string {
        $lines = [];
        foreach ($blocks as $block) {
            if ($block['type'] === 'image') {
                $lines[] = '[[img:' . $block['asset_id'] . ']]';
                continue;
            }
            $text = self::escape($block['text']);
            $runs = $block['runs'] ?? [];
            if ($runs && implode('', array_column($runs, 'text')) === $block['text']) {
                $text = '';
                foreach ($runs as $run) {
                    $piece = self::escape($run['text']);
                    if ($run['italic']) {
                        $piece = '[i]' . $piece . '[/i]';
                    }
                    if ($run['bold']) {
                        $piece = '[b]' . $piece . '[/b]';
                    }
                    $text .= $piece;
                }
            }
            if ($block['type'] === 'list_item') {
                $text = '[list] ' . $text;
            } else if ($block['type'] === 'caption') {
                $text = '[caption] ' . $text;
            }
            $lines[] = $text;
        }
        return implode("\n", $lines);
    }

    /**
     * Render HTML and return the asset IDs used. The URL callback is supplied by the File API or XML writer.
     *
     * @param string $text Editable content.
     * @param array $assets Asset metadata keyed by safe identifier.
     * @param callable $url Source URL resolver for an asset.
     * @return array
     */
    public static function render(string $text, array $assets, callable $url): array {
        $html = '';
        $used = [];
        $list = false;
        foreach (preg_split('/\R/u', $text) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '[list] ')) {
                $html .= ($list ? '' : '<ul>') . '<li>' . self::inline(substr($line, 7)) . '</li>';
                $list = true;
                continue;
            }
            if ($list) {
                $html .= '</ul>';
                $list = false;
            }
            if (preg_match('/^\[\[img:([a-z0-9_]+)\]\]$/D', $line, $match)) {
                $id = $match[1];
                if (!isset($assets[$id])) {
                    throw new \moodle_exception('missingimage', 'qbank_assessmentimporter', '', $id);
                }
                $used[$id] = $id;
                $asset = $assets[$id];
                $html .= \html_writer::div(\html_writer::empty_tag('img', [
                    'src' => $url($id),
                    'class' => 'img-fluid',
                    'alt' => $asset['alt'] ?: get_string('imageidentifier', 'qbank_assessmentimporter', $id),
                ]), 'text-center mb-2');
            } else if (str_starts_with($line, '[caption] ')) {
                $html .= '<p><em>' . self::inline(substr($line, 10)) . '</em></p>';
            } else {
                $html .= '<p>' . self::inline($line) . '</p>';
            }
        }
        return [$html . ($list ? '</ul>' : ''), array_values($used)];
    }

    private static function inline(string $line): string {
        $tokens = preg_split('/(\\\\[\\\\\[\]]|\[(?:\/)?[bi]\])/', $line, -1, PREG_SPLIT_DELIM_CAPTURE);
        $tags = ['[b]' => 'strong', '[i]' => 'em'];
        $stack = [];
        $html = '';
        foreach ($tokens as $token) {
            if (isset($tags[$token])) {
                $stack[] = $tags[$token];
                $html .= '<' . $tags[$token] . '>';
            } else if (($token === '[/b]' || $token === '[/i]') && end($stack) === $tags['[' . $token[2] . ']']) {
                $html .= '</' . array_pop($stack) . '>';
            } else {
                if (strlen($token) === 2 && $token[0] === '\\' && str_contains('\\[]', $token[1])) {
                    $token = $token[1];
                }
                $html .= htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
        }
        foreach (array_reverse($stack) as $tag) {
            $html .= '</' . $tag . '>';
        }
        return $html;
    }
}
