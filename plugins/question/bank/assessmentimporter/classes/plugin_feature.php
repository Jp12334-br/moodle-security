<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

use core_question\local\bank\navigation_node_base;
use core_question\local\bank\plugin_features_base;

/** Exposes the importer in the question bank action menu. */
class plugin_feature extends plugin_features_base {
    public function get_navigation_node(): ?navigation_node_base {
        return new navigation();
    }
}
