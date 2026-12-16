<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/** Calls the administrator-configured interpreter using a bounded authenticated request. */
class engine_client {
    public const MAX_PDF = 5_000_000;
    public const MAX_TEXT = 100_000;
    private const MAX_RESPONSE = 16_000_000;

    public static function interpret(array $input): array {
        $component = 'qbank_assessmentimporter';
        $base = getenv('ASSESSMENT_ENGINE_URL') ?: get_config($component, 'engineurl');
        $token = getenv('ASSESSMENT_TOKEN') ?: '';
        $parts = parse_url($base ?: '');
        if (strlen($token) < 32 || preg_match('/[\x00-\x20\x7f]/', $token) ||
                empty($parts['host']) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) ||
                isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new \moodle_exception('enginenotconfigured', $component);
        }
        // The administrator supplies this server-to-server URL. Disable redirects and proxies.
        $curl = curl_init(rtrim($base, '/') . '/v1/interpret');
        $body = '';
        curl_setopt_array($curl, [
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($input, JSON_THROW_ON_ERROR),
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 58,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
            CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
                if (strlen($body) + strlen($chunk) > self::MAX_RESPONSE) {
                    return 0;
                }
                $body .= $chunk;
                return strlen($chunk);
            },
        ]);
        try {
            $ok = curl_exec($curl);
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        } finally {
            curl_close($curl);
        }
        $result = $ok ? json_decode($body, true, 64) : null;
        if ($status === 422 && is_string($result['detail'] ?? null)) {
            $allowed = [
                'invalid_pdf', 'page_limit', 'page_dimensions', 'text_limit', 'processing_timeout',
                'question_limit', 'alternative_limit', 'invalid_submission',
            ];
            if (in_array($result['detail'], $allowed, true)) {
                throw new \moodle_exception('issue_' . $result['detail'], $component);
            }
        }
        if ($status !== 200 || ($result['schema_version'] ?? null) !== '1.0.0' ||
                !isset($result['assessment']['questions'], $result['assessment']['assets'])) {
            throw new \moodle_exception('engineunavailable', $component);
        }
        $assessment = $result['assessment'];
        $assessment['fallback_called'] = ($result['metrics']['fallback_called'] ?? false) === true;
        return $assessment;
    }
}
