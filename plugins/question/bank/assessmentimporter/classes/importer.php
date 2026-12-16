<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

use mod_quiz\quiz_settings;

/** Applies an approved Moodle XML import as one transaction, optionally including a hidden quiz. */
class importer {
    public static function import(string $xml, array $state, \stdClass $course, \cm_info $cm): ?int {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/question/format/xml/format.php');
        $context = \context_module::instance($cm->id);
        require_capability('qbank/assessmentimporter:import', $context);
        require_capability('moodle/question:add', $context);
        $category = $DB->get_record('question_categories', [
            'id' => $state['category'], 'contextid' => $context->id,
        ], '*', MUST_EXIST);
        if (!$category->parent) {
            throw new \moodle_exception('invalidreview', 'qbank_assessmentimporter');
        }
        if ($state['quiz']) {
            require_capability('mod/quiz:addinstance', \context_course::instance($course->id));
            require_capability('moodle/course:manageactivities', \context_course::instance($course->id));
            require_capability('moodle/question:usemine', $context);
        }

        $path = make_request_directory() . '/assessment.xml';
        if (file_put_contents($path, $xml) !== strlen($xml)) {
            throw new \moodle_exception('importfailed', 'qbank_assessmentimporter');
        }
        $format = new \qformat_xml();
        $format->setCategory($category);
        $format->setContexts([$context]);
        $format->setCourse($course);
        $format->setFilename($path);
        $format->setRealfilename('assessment.xml');
        $format->setStoponerror(true);
        $format->setMatchgrades('error');
        $format->set_display_progress(false);

        $transaction = $DB->start_delegated_transaction();
        ob_start();
        try {
            if (!$format->importpreprocess() || !$format->importprocess() || !$format->importpostprocess() ||
                    count($format->questionids) !== count($state['questions'])) {
                throw new \moodle_exception('importfailed', 'qbank_assessmentimporter');
            }
            $quizid = $state['quiz'] ? self::create_quiz($state, $format->questionids, $course, $cm) : null;
            \core\event\questions_imported::create([
                'contextid' => $context->id, 'other' => ['format' => 'xml', 'categoryid' => $category->id],
            ])->trigger();
            $transaction->allow_commit();
            return $quizid;
        } catch (\Throwable $error) {
            try {
                $transaction->rollback($error);
            } finally {
                if ($state['quiz']) {
                    // The Course API may have cached the uncommitted activity before the rollback.
                    rebuild_course_cache($course->id, true);
                }
            }
        } finally {
            ob_end_clean();
        }
    }

    private static function create_quiz(array $state, array $ids, \stdClass $course, \cm_info $cm): int {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/modlib.php');
        require_once($CFG->dirroot . '/mod/quiz/locallib.php');
        [$module] = can_add_moduleinfo($course, 'quiz', $cm->sectionnum);
        $score = static fn($q) => (float)str_replace(',', '.', $q['score_input']);
        $defaults = get_config('quiz');
        $options = (object)[
            'module' => $module->id, 'modulename' => 'quiz',
            'section' => $cm->sectionnum, 'visible' => 0,
            'cmidnumber' => '',
            'name' => $state['title'] ?: get_string('untitled', 'qbank_assessmentimporter'),
            'grade' => min(99999, array_sum(array_map($score, $state['questions']))),
            'sumgrades' => 0, 'intro' => '', 'introformat' => FORMAT_HTML,
            'timeopen' => 0, 'timeclose' => 0, 'timelimit' => 0,
            'decimalpoints' => $defaults->decimalpoints ?? 2,
            'questiondecimalpoints' => $defaults->questiondecimalpoints ?? -1,
            'quizpassword' => '', 'preferredbehaviour' => $defaults->preferredbehaviour ?? 'deferredfeedback',
            'attempts' => $defaults->attempts ?? 0, 'grademethod' => $defaults->grademethod ?? QUIZ_GRADEHIGHEST,
            'questionsperpage' => $defaults->questionsperpage ?? 1, 'shuffleanswers' => 0,
        ];
        $result = add_moduleinfo($options, $course);
        $quiz = $DB->get_record('quiz', ['id' => $result->instance], '*', MUST_EXIST);
        $quiz->cmid = $result->coursemodule;
        foreach ($ids as $index => $questionid) {
            if (quiz_add_quiz_question($questionid, $quiz, 0, $score($state['questions'][$index])) === false) {
                throw new \moodle_exception('importfailed', 'qbank_assessmentimporter');
            }
        }
        quiz_settings::create($quiz->id)->get_grade_calculator()->recompute_quiz_sumgrades();
        return (int)$quiz->cmid;
    }
}
