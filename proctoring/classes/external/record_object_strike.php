<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace quizaccess_proctoring\external;

use context_module;
use core\exception\invalid_parameter_exception;
use core\lock\lock_config;
use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use moodle_exception;
use moodle_url;

/**
 * Records a confirmed object detection and its webcam evidence.
 *
 * @package quizaccess_proctoring
 * @license https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class record_object_strike extends external_api {
    /** @var int Maximum character count of the JPEG data URL. */
    private const MAX_IMAGE_LENGTH = 1_400_000;
    /** @var int Number of strikes represented by one confirmed object occurrence. */
    private const OBJECT_STRIKE_WEIGHT = 3;

    /** @var array Settings and report reasons keyed by detector class. */
    private const OBJECTS = [
        'phone' => ['objectphone', 'objeto_celular'],
        'book' => ['objectbook', 'objeto_livro'],
    ];

    /** @return external_function_parameters Service arguments. */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Quiz course module ID'),
            'attemptid' => new external_value(PARAM_INT, 'Quiz attempt ID'),
            'eventid' => new external_value(PARAM_RAW, 'Client event UUID'),
            'objectclass' => new external_value(PARAM_ALPHA, 'Object class'),
            'confidence' => new external_value(PARAM_FLOAT, 'Model confidence'),
            'box' => new external_single_structure([
                'x' => new external_value(PARAM_FLOAT, 'Normalized left edge'),
                'y' => new external_value(PARAM_FLOAT, 'Normalized top edge'),
                'width' => new external_value(PARAM_FLOAT, 'Normalized box width'),
                'height' => new external_value(PARAM_FLOAT, 'Normalized box height'),
            ]),
            'picture' => new external_value(PARAM_RAW, 'JPEG evidence data URL'),
        ]);
    }

    /**
     * Store one record per attempt and event, including when a response is lost.
     *
     * @param int $cmid Quiz course module ID
     * @param int $attemptid Quiz attempt ID
     * @param string $eventid Client event UUID
     * @param string $objectclass Object class
     * @param float $confidence Model confidence
     * @param array $box Normalized evidence coordinates
     * @param string $picture JPEG data URL
     * @return int Strike ID
     */
    public static function execute($cmid, $attemptid, $eventid, $objectclass, $confidence, $box, $picture): int {
        global $DB, $USER;

        $params = self::validate_parameters(self::execute_parameters(), [
            'cmid' => $cmid,
            'attemptid' => $attemptid,
            'eventid' => $eventid,
            'objectclass' => $objectclass,
            'confidence' => $confidence,
            'box' => $box,
            'picture' => $picture,
        ]);
        $cm = get_coursemodule_from_id('quiz', $params['cmid'], 0, false, MUST_EXIST);
        $context = context_module::instance($cm->id);
        self::validate_context($context);

        $attempt = $DB->get_record('quiz_attempts', [
            'id' => $params['attemptid'],
            'quiz' => $cm->instance,
            'userid' => $USER->id,
        ]);
        if (!$attempt) {
            throw new moodle_exception('accessdenied', 'quizaccess_proctoring');
        }
        if ($attempt->preview) {
            require_capability('mod/quiz:preview', $context);
        } else {
            require_capability('mod/quiz:attempt', $context);
            require_capability('quizaccess/proctoring:sendcamshot', $context);
        }

        $eventid = $params['eventid'];
        if (!preg_match('/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/D', $eventid)) {
            throw new invalid_parameter_exception('Invalid object event identifier.');
        }
        $identity = ['attemptid' => $attempt->id, 'objecteventid' => $eventid, 'userid' => $USER->id];
        $factory = lock_config::get_lock_factory('quizaccess_proctoring');
        $lock = $factory->get_lock('object:' . $attempt->id . ':' . $eventid, 5);
        if (!$lock) {
            throw new moodle_exception('locktimeout', 'error');
        }

        try {
            $existing = $DB->get_field('quizaccess_proctoring_logs', 'id', $identity);
            if ($existing) {
                return (int)$existing;
            }
            $object = self::OBJECTS[$params['objectclass']] ?? null;
            if (!$object) {
                throw new invalid_parameter_exception('Unsupported object class.');
            }
            [$setting, $reason] = $object;
            $rules = $DB->get_record('quizaccess_proctoring', ['quizid' => $cm->instance]);
            if ($attempt->state !== 'inprogress' || empty($rules->proctoringrequired) || empty($rules->$setting)) {
                throw new moodle_exception('accessdenied', 'quizaccess_proctoring');
            }
            $confidence = $params['confidence'];
            $box = $params['box'];
            if (!is_finite($confidence) || $confidence < $rules->$setting / 100 || $confidence > 1 ||
                    !self::valid_box($box)) {
                throw new invalid_parameter_exception('Invalid confidence or object box.');
            }

            return self::store_evidence($params['picture'], $cm, $context, $identity, $reason, $confidence, $box);
        } finally {
            $lock->release();
        }
    }

    /**
     * Check that a positive bounding box lies within the image.
     *
     * @param array $box Normalized coordinates
     * @return bool
     */
    private static function valid_box(array $box): bool {
        foreach ($box as $value) {
            if (!is_finite($value) || $value < 0 || $value > 1) {
                return false;
            }
        }
        return $box['width'] > 0 && $box['height'] > 0 &&
            $box['x'] + $box['width'] <= 1.000001 && $box['y'] + $box['height'] <= 1.000001;
    }

    /**
     * Save the original JPEG and its log in a single delegated transaction.
     *
     * @param string $picture JPEG data URL
     * @param object $cm Course module
     * @param context_module $context Module context for the evidence
     * @param array $identity Attempt, event and user identifiers
     * @param string $reason Strike reason
     * @param float $confidence Model confidence
     * @param array $box Normalized evidence coordinates
     * @return int Strike ID
     */
    private static function store_evidence(
        string $picture,
        object $cm,
        context_module $context,
        array $identity,
        string $reason,
        float $confidence,
        array $box
    ): int {
        global $DB;

        $prefix = 'data:image/jpeg;base64,';
        if (strlen($picture) > self::MAX_IMAGE_LENGTH || !str_starts_with($picture, $prefix)) {
            throw new invalid_parameter_exception('Invalid JPEG evidence.');
        }
        $image = base64_decode(substr($picture, strlen($prefix)), true);
        $size = $image === false ? false : @getimagesizefromstring($image);
        if (!$size || $size[2] !== IMAGETYPE_JPEG || max($size[0], $size[1]) > 1280) {
            throw new invalid_parameter_exception('Invalid JPEG evidence.');
        }

        $transaction = $DB->start_delegated_transaction();
        try {
            $id = $DB->insert_record('quizaccess_proctoring_logs', (object)($identity + [
                'courseid' => $cm->course,
                'quizid' => $cm->id,
                'webcampicture' => '',
                'status' => $identity['attemptid'],
                'is_strike' => 1,
                'strikeweight' => self::OBJECT_STRIKE_WEIGHT,
                'strike_reason' => $reason,
                'objectmetadata' => json_encode(['confidence' => $confidence, 'box' => $box], JSON_THROW_ON_ERROR),
                'timemodified' => time(),
            ]));
            $filename = 'object-strike-' . $id . '.jpg';
            get_file_storage()->create_file_from_string([
                'contextid' => $context->id,
                'component' => 'quizaccess_proctoring',
                'filearea' => 'picture',
                'itemid' => $id,
                'filepath' => '/',
                'filename' => $filename,
                'userid' => $identity['userid'],
            ], $image);
            $url = moodle_url::make_pluginfile_url($context->id, 'quizaccess_proctoring', 'picture', $id, '/', $filename);
            $DB->set_field('quizaccess_proctoring_logs', 'webcampicture', $url->out(false), ['id' => $id]);
            $transaction->allow_commit();
            return $id;
        } catch (\Throwable $error) {
            $transaction->rollback($error);
        }
    }

    /** @return external_value The stored strike's ID. */
    public static function execute_returns(): external_value {
        return new external_value(PARAM_INT, 'Strike ID');
    }
}

