<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter\hook;

use core\hook\output\before_http_headers;
use core\plugininfo\qbank;

/** Adds teacher actions to the quiz overview and questions editor. */
final class quiz_actions {
    /** Renders the actions for the current quiz. */
    public static function render(before_http_headers $hook): void {
        global $PAGE, $SCRIPT;
        $pages = ['/mod/quiz/view.php', '/mod/quiz/edit.php', '/local/exam_seb/prepare.php', '/course/modedit.php'];
        if (!in_array($SCRIPT, $pages, true) || !isloggedin() || isguestuser()) {
            return;
        }
        $cm = $PAGE->cm;
        if (!$cm || $cm->modname !== 'quiz' || !has_capability('mod/quiz:manage', \context_module::instance($cm->id)) ||
                !qbank::is_plugin_enabled('qbank_assessmentimporter')) {
            return;
        }

        $component = 'qbank_assessmentimporter';
        $params = ['cmid' => $cm->id];
        $export = new \moodle_url('/question/bank/assessmentimporter/exportquiz.php', $params);
        $buttons = \html_writer::link($export, get_string('exportquiz', $component), ['class' => 'btn btn-primary']);
        if (has_all_capabilities(['qbank/assessmentimporter:import', 'moodle/question:add'], $PAGE->context)) {
            $import = new \moodle_url('/question/bank/assessmentimporter/index.php', $params);
            $buttons .= \html_writer::link(
                $import,
                get_string('importquiz', $component),
                ['class' => 'btn btn-outline-primary'],
            );
        }

        $PAGE->add_header_action(\html_writer::div($buttons, 'd-flex flex-wrap gap-2', ['id' => 'assessmentimporter-quiz-actions']));
    }
}
