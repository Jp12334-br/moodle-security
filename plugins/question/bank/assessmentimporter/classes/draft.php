<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/** Review data stored in a user-owned Moodle draft file area. */
class draft {
    public const LIFETIME = 4 * HOURSECS;
    private int $contextid;

    public function __construct(private int $cmid) {
        global $USER;
        $this->contextid = \context_user::instance($USER->id)->id;
    }

    public function create(array $assessment): array {
        $itemid = file_get_unused_draft_itemid();
        $assets = [];
        try {
            foreach ($assessment['assets'] as $entry) {
                $id = $entry['id'];
                if (!is_string($id) || !preg_match('/^img_[0-9]{3}$/D', $id) || isset($assets[$id])) {
                    throw new \moodle_exception('engineunavailable', 'qbank_assessmentimporter');
                }
                $raw = base64_decode($entry['data'], true);
                if ($raw === false) {
                    throw new \moodle_exception('invalidimage', 'qbank_assessmentimporter');
                }
                $this->write($itemid, $id . '.png', self::validated_image($raw, true));
                $assets[$id] = ['id' => $id, 'alt' => '', 'source' => $entry['source']];
            }
            $questions = [];
            foreach ($assessment['questions'] as $q) {
                $q['body'] = markup::from_blocks($q['content']);
                $q['score_input'] = (string)$q['score'];
                unset($q['content']);
                foreach ($q['alternatives'] as &$alt) {
                    $alt['body'] = markup::from_blocks($alt['content']);
                    unset($alt['content']);
                }
                unset($alt);
                $questions[] = $q;
            }
            $context = $assessment['context'];
            if ($context && $context[0]['text'] === $assessment['title'] && $context[0]['source']['bbox'] === null) {
                array_shift($context);
            }
            $state = [
                'itemid' => $itemid, 'title' => $assessment['title'], 'context' => markup::from_blocks($context),
                'questions' => $questions, 'assets' => $assets, 'issues' => $assessment['issues'],
                'fallback_called' => !empty($assessment['fallback_called']),
                'created' => time(), 'quiz' => true, 'checked' => false,
            ];
            $old = $this->pointer();
            $state = $this->save($state);
            if ($old) {
                $this->clear_area((int)$old['itemid']);
            }
            return $state;
        } catch (\Throwable $e) {
            $this->clear_area($itemid);
            throw $e;
        }
    }

    public function load(): ?array {
        $pointer = $this->pointer();
        if (!$pointer) {
            return null;
        }
        if ($pointer['created'] + self::LIFETIME < time()) {
            $this->clear();
            return null;
        }
        $file = $this->file($pointer['itemid'], $pointer['revision'] . '.json');
        return $file ? json_decode($file->get_content(), true, 64, JSON_THROW_ON_ERROR) : null;
    }

    public function save(array $state): array {
        global $SESSION;
        $old = $this->pointer();
        $state['revision'] = bin2hex(random_bytes(12));
        $this->write($state['itemid'], $state['revision'] . '.json', json_encode($state, JSON_THROW_ON_ERROR));
        $SESSION->assessmentimporter[$this->cmid] = array_intersect_key(
            $state, array_flip(['itemid', 'revision', 'created']),
        );
        if ($old && $old['itemid'] === $state['itemid']) {
            $this->file($old['itemid'], $old['revision'] . '.json')?->delete();
        }
        return $state;
    }

    public function clear(): void {
        global $SESSION;
        if ($pointer = $this->pointer()) {
            unset($SESSION->assessmentimporter[$this->cmid]);
            $this->clear_area($pointer['itemid']);
        }
    }

    public function add_image(array $state, string $raw): array {
        if (count($state['assets']) >= 50) {
            throw new \moodle_exception('issue_image_limit', 'qbank_assessmentimporter');
        }
        $id = 'img_' . bin2hex(random_bytes(6));
        $raw = self::validated_image($raw);
        $files = get_file_storage()->get_area_files($this->contextid, 'user', 'draft', $state['itemid'], 'id', false);
        $total = strlen($raw);
        foreach ($files as $file) {
            if ($file->get_mimetype() === 'image/png') {
                $total += $file->get_filesize();
            }
        }
        if ($total > 6_000_000) {
            throw new \moodle_exception('issue_image_limit', 'qbank_assessmentimporter');
        }
        $this->write($state['itemid'], "$id.png", $raw);
        $state['assets'][$id] = ['id' => $id, 'alt' => '', 'source' => null];
        return $state;
    }

    public function image(int $itemid, string $id): \stored_file {
        $file = $this->file($itemid, "$id.png");
        if (!$file) {
            throw new \moodle_exception('missingimage', 'qbank_assessmentimporter', '', $id);
        }
        return $file;
    }

    public function image_url(int $itemid, string $id): string {
        return \moodle_url::make_draftfile_url($itemid, '/', "$id.png")->out(false);
    }

    private function pointer(): ?array {
        global $SESSION;
        return $SESSION->assessmentimporter[$this->cmid] ?? null;
    }

    private function file(int $itemid, string $name): ?\stored_file {
        return get_file_storage()->get_file($this->contextid, 'user', 'draft', $itemid, '/', $name) ?: null;
    }

    private function write(int $itemid, string $name, string $data): void {
        get_file_storage()->create_file_from_string([
            'contextid' => $this->contextid, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $itemid, 'filepath' => '/', 'filename' => $name,
        ], $data);
    }

    private function clear_area(int $itemid): void {
        get_file_storage()->delete_area_files($this->contextid, 'user', 'draft', $itemid);
    }

    private static function validated_image(string $raw, bool $pngonly = false): string {
        $info = strlen($raw) <= 1_500_000 ? @getimagesizefromstring($raw) : false;
        $types = $pngonly ? [IMAGETYPE_PNG] : [IMAGETYPE_PNG, IMAGETYPE_JPEG];
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 4_000_000 ||
                !in_array($info[2], $types, true) || !($image = @imagecreatefromstring($raw))) {
            throw new \moodle_exception('invalidimage', 'qbank_assessmentimporter');
        }
        if ($pngonly) {
            return $raw;
        }
        imagesavealpha($image, true);
        ob_start();
        try {
            $ok = imagepng($image);
            $png = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$ok || strlen($png) > 1_500_000) {
            throw new \moodle_exception('invalidimage', 'qbank_assessmentimporter');
        }
        return $png;
    }
}
