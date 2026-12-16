<?php
// SPDX-License-Identifier: GPL-3.0-or-later

namespace qbank_assessmentimporter;

/** Renders the approved assessment as standard Moodle XML with embedded files. */
class moodle_xml {
    private const COMPONENT = 'qbank_assessmentimporter';

    public static function fractions(int $count, int $number): string {
        $equal = 1 / $count;
        foreach (array_keys(\question_bank::fraction_options_full()) as $fraction) {
            if (abs((float)$fraction - $equal) < 0.00005) {
                return (string)((float)$fraction * 100);
            }
        }
        throw new \moodle_exception('unsupportedfractions', self::COMPONENT, '', $number);
    }

    public static function render(array $state, draft $draft): string {
        $writer = new \XMLWriter();
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8');
        $writer->startElement('quiz');
        $sumbytes = 0;
        foreach ($state['questions'] as $q) {
            $writer->startElement('question');
            $writer->writeAttribute('type', $q['type']);
            $writer->startElement('name');
            $writer->writeElement('text', $q['title'] ?: get_string('questionnumber', self::COMPONENT, $q['number']));
            $writer->endElement();
            $writer->startElement('questiontext');
            self::content($writer, $state['context'] . "\n" . $q['body'], $state, $draft, $sumbytes);
            $writer->endElement();
            $writer->writeElement('defaultgrade', str_replace(',', '.', $q['score_input']));
            $writer->writeElement('penalty', $q['type'] === 'truefalse' ? '1' : '0');
            $writer->writeElement('hidden', '0');
            if ($q['type'] === 'essay') {
                $writer->writeElement('responseformat', 'editor');
                $writer->writeElement('responserequired', '1');
                $writer->writeElement('responsefieldlines', '15');
                $writer->writeElement('attachments', '0');
            } else if ($q['type'] === 'truefalse') {
                foreach (['true' => true, 'false' => false] as $label => $value) {
                    $writer->startElement('answer');
                    $writer->writeAttribute('fraction', $q['true_answer'] === $value ? '100' : '0');
                    $writer->writeElement('text', $label);
                    $writer->endElement();
                }
            } else {
                $multiple = $q['multiple_answers'];
                $count = count(array_filter(array_column($q['alternatives'], 'correct')));
                $fraction = $multiple ? self::fractions($count, $q['number']) : '100';
                $writer->writeElement('single', $multiple ? 'false' : 'true');
                $writer->writeElement('shuffleanswers', '0');
                $writer->writeElement('answernumbering', 'ABCD');
                foreach ($q['alternatives'] as $alt) {
                    $writer->startElement('answer');
                    $writer->writeAttribute('fraction', $alt['correct'] ? $fraction : ($multiple ? '-100' : '0'));
                    self::content($writer, $alt['body'], $state, $draft, $sumbytes);
                    $writer->endElement();
                }
            }
            $writer->endElement();
        }
        $writer->endElement();
        $writer->endDocument();
        return $writer->outputMemory();
    }

    private static function content(\XMLWriter $writer, string $text, array $state, draft $draft, int &$sumbytes): void {
        $writer->writeAttribute('format', 'html');
        [$html, $used] = markup::render($text, $state['assets'], static fn($id) => "@@PLUGINFILE@@/$id.png");
        $sumbytes += strlen($html);
        $writer->writeElement('text', $html);
        foreach ($used as $id) {
            $file = $draft->image($state['itemid'], $id);
            $sumbytes += 4 * intdiv($file->get_filesize() + 2, 3);
            if ($sumbytes > 16_000_000) {
                throw new \moodle_exception('xmllimit', self::COMPONENT);
            }
            $writer->startElement('file');
            $writer->writeAttribute('name', "$id.png");
            $writer->writeAttribute('path', '/');
            $writer->writeAttribute('encoding', 'base64');
            $writer->text(base64_encode($file->get_content()));
            $writer->endElement();
        }
        if ($sumbytes > 16_000_000) {
            throw new \moodle_exception('xmllimit', self::COMPONENT);
        }
    }
}
