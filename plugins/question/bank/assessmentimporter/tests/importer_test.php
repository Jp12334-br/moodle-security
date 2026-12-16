<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/**
 * Tests the actual Moodle question and quiz integration.
 *
 * @covers \qbank_assessmentimporter\importer
 * @covers \qbank_assessmentimporter\moodle_xml
 * @package qbank_assessmentimporter
 */
final class importer_test extends \advanced_testcase {
    public function test_import_questions_to_hidden_quiz_and_preserve_zero_marks(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/filelib.php');
        require_once($CFG->libdir . '/questionlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $bank = $this->getDataGenerator()->create_module('qbank', ['course' => $course->id]);
        $context = \context_module::instance($bank->cmid);
        $qgenerator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $category = $qgenerator->create_question_category(['contextid' => $context->id]);
        $draft = new draft($bank->cmid);
        $state = [
            'category' => $category->id, 'title' => 'Imported quiz', 'quiz' => true, 'context' => '',
            'assets' => [], 'questions' => [
                ['number' => 1, 'title' => 'Ação', 'body' => '[b]Explique[/b] a ação.', 'score_input' => '0',
                    'type' => 'essay'],
                ['number' => 2, 'title' => 'Color', 'body' => 'Select both colors.', 'score_input' => '3.5',
                    'type' => 'multichoice', 'multiple_answers' => true, 'answer_key_explicit' => true,
                    'alternatives' => [
                        ['id' => 'A', 'body' => 'Red', 'correct' => true],
                        ['id' => 'B', 'body' => 'Blue', 'correct' => true],
                        ['id' => 'C', 'body' => 'Stone', 'correct' => false],
                    ]],
            ],
        ];
        review::validate($state);
        $xml = moodle_xml::render($state, $draft);
        $cm = get_fast_modinfo($course)->get_cm($bank->cmid);
        $quizcm = importer::import($xml, $state, $course, $cm);
        $module = get_coursemodule_from_id('quiz', $quizcm, $course->id, false, MUST_EXIST);
        $this->assertEquals(0, $module->visible);
        $quiz = $DB->get_record('quiz', ['id' => $module->instance], '*', MUST_EXIST);
        $this->assertEquals(3.5, (float)$quiz->sumgrades);
        $slots = $DB->get_records('quiz_slots', ['quizid' => $quiz->id], 'slot ASC');
        $this->assertEquals([0, 3.5], array_map('floatval', array_column($slots, 'maxmark')));
        $this->assertStringContainsString('<strong>Explique</strong>',
            $DB->get_field('question', 'questiontext', ['name' => 'Ação']));
    }
}
