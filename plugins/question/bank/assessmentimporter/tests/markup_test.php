<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/**
 * Tests trusted rendering independently of the engine.
 *
 * @covers \qbank_assessmentimporter\markup
 * @package qbank_assessmentimporter
 */
final class markup_test extends \advanced_testcase {
    public function test_markup_renders_styles_lists_and_escaped_text(): void {
        [$html, $used] = markup::render("[b]Ação[/b]\n[list] <em>literal</em>\n[caption] [i]Figura[/i]", [], fn() => '');
        $this->assertStringContainsString('<strong>Ação</strong>', $html);
        $this->assertStringContainsString('<ul><li>&lt;em&gt;literal&lt;/em&gt;</li></ul>', $html);
        $this->assertStringContainsString('<p><em><em>Figura</em></em></p>', $html);
        $this->assertSame([], $used);
    }

    public function test_literal_source_cannot_create_markup(): void {
        $notation = markup::from_blocks([[
            'type' => 'paragraph', 'text' => '[b]texto[/b] [[img:outside]] <script>plain</script>',
        ]]);
        [$html, $used] = markup::render($notation, [], fn() => '');
        $this->assertSame('<p>[b]texto[/b] [[img:outside]] &lt;script&gt;plain&lt;/script&gt;</p>', $html);
        $this->assertEmpty($used);
    }
}
