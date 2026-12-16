<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

use core_question\local\bank\navigation_node_base;

/** Link into the active question-bank module. */
class navigation extends navigation_node_base {
    public function get_navigation_title(): string {
        return get_string('pluginname', 'qbank_assessmentimporter');
    }

    public function get_navigation_key(): string {
        return 'assessmentimporter';
    }

    public function get_navigation_url(): \moodle_url {
        return new \moodle_url('/question/bank/assessmentimporter/index.php');
    }

    public function get_navigation_capabilities(): ?array {
        return ['qbank/assessmentimporter:import', 'moodle/question:add'];
    }
}
