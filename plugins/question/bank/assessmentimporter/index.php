<?php
// SPDX-License-Identifier: GPL-3.0-or-later

/** Teacher-facing assessment import workflow. @package qbank_assessmentimporter */
require_once(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_once($CFG->libdir . '/questionlib.php');

use core_question\local\bank\helper;
use qbank_assessmentimporter\draft;
use qbank_assessmentimporter\engine_client;
use qbank_assessmentimporter\form\review_form;
use qbank_assessmentimporter\form\source_form;
use qbank_assessmentimporter\importer;
use qbank_assessmentimporter\moodle_xml;
use qbank_assessmentimporter\preview;
use qbank_assessmentimporter\review;

$component = 'qbank_assessmentimporter';
$cmid = required_param('cmid', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
helper::require_plugin_enabled($component);
$context = context_module::instance($cmid);
require_capability('qbank/assessmentimporter:import', $context);
require_capability('moodle/question:add', $context);
if (!in_array($cm->modname, ['qbank', 'quiz'], true)) {
    throw new moodle_exception('invalidreview', $component);
}

$url = new moodle_url('/question/bank/assessmentimporter/index.php', ['cmid' => $cmid]);
$PAGE->set_url($url);
$PAGE->set_title(get_string('pluginname', $component));
$PAGE->set_heading($course->fullname);
$PAGE->set_activity_record($cm->get_instance_record());

$store = new draft($cmid);
$state = $store->load();
$enablefallback = (bool)get_config($component, 'enablefallback');
$error = null;
$source = new source_form($url, ['cmid' => $cmid, 'fallback' => $enablefallback]);
if ($data = $source->get_data()) {
    require_sesskey();
    try {
        $payload = [
            'title' => $data->title ?? '', 'language' => $data->language,
            'allow_fallback' => $enablefallback && !empty($data->allowfallback),
        ];
        if ($source->get_new_filename('pdf')) {
            $raw = $source->get_file_content('pdf');
            file_clear_draft_area((int)$data->pdf);
            $type = new finfo(FILEINFO_MIME_TYPE);
            if (!is_string($raw) || strlen($raw) > engine_client::MAX_PDF ||
                    !str_starts_with($raw, '%PDF-') || $type->buffer($raw) !== 'application/pdf') {
                throw new moodle_exception('issue_invalid_pdf', $component);
            }
            $path = make_request_directory() . '/assessment.pdf';
            if (file_put_contents($path, $raw) !== strlen($raw)) {
                throw new moodle_exception('issue_invalid_pdf', $component);
            }
            \core\antivirus\manager::scan_file($path, 'assessment.pdf', true);
            $payload['pdf'] = base64_encode($raw);
        } else {
            $payload['text'] = $data->text;
        }
        $store->create(engine_client::interpret($payload));
        question_get_default_category($context->id, true);
        redirect($url);
    } catch (moodle_exception $exception) {
        $error = $exception->getMessage();
    }
}

$form = null;
$categories = [];
if ($state) {
    $records = $DB->get_records('question_categories', ['contextid' => $context->id], 'sortorder, id', 'id,parent,name');
    foreach ($records as $record) {
        if ($record->parent) {
            $categories[$record->id] = format_string($record->name, true, ['context' => $context]);
        }
    }
    $coursecontext = context_course::instance($course->id);
    $canquiz = has_all_capabilities(['mod/quiz:addinstance', 'moodle/course:manageactivities'], $coursecontext) &&
        has_capability('moodle/question:usemine', $context) &&
        $DB->record_exists('modules', ['name' => 'quiz', 'visible' => 1]);
    if ($categories) {
        $form = new review_form($url, [
            'cmid' => $cmid, 'state' => $state, 'categories' => $categories, 'canquiz' => $canquiz,
        ]);
    }
}

if ($form && $form->is_cancelled()) {
    require_sesskey();
    $store->clear();
    redirect($url);
}
if ($form && ($data = $form->get_data())) {
    require_sesskey();
    try {
        if (!hash_equals($state['revision'], $data->revision ?? '') || !isset($categories[$data->category])) {
            throw new moodle_exception('stalereview', $component);
        }
        $edited = review::apply($state, $data);
        $edited['quiz'] = $canquiz && $edited['quiz'];
        if (!empty($data->addquestion)) {
            $edited = review::add_question($edited);
        }
        $remove = [];
        $stillused = review::used_assets($edited, false);
        foreach ($edited['assets'] as $id => $asset) {
            if (empty($data->{$id . '_discard'})) {
                continue;
            }
            if (in_array($id, $stillused, true)) {
                throw new moodle_exception('imageinuse', $component, '', $id);
            }
            $remove[] = $id;
            unset($edited['assets'][$id]);
        }
        if ($form->get_new_filename('newimage')) {
            $raw = $form->get_file_content('newimage');
            file_clear_draft_area((int)$data->newimage);
            if (!is_string($raw)) {
                throw new moodle_exception('invalidimage', $component);
            }
            $path = make_request_directory() . '/assessment-image';
            if (file_put_contents($path, $raw) !== strlen($raw)) {
                throw new moodle_exception('invalidimage', $component);
            }
            \core\antivirus\manager::scan_file($path, 'assessment-image', true);
            $edited = $store->add_image($edited, $raw);
        }
        $state = $store->save($edited);
        foreach ($remove as $id) {
            $store->image($state['itemid'], $id)->delete();
        }
        if (!empty($data->download) || !empty($data->import)) {
            review::validate($state);
            $xml = moodle_xml::render($state, $store);
            if (!empty($data->download)) {
                send_file($xml, 'assessment.xml', 0, 0, true, true, 'application/xml');
            }
            if (empty($state['checked'])) {
                throw new moodle_exception('confirmationrequired', $component);
            }
            $quiz = importer::import($xml, $state, $course, $cm);
            $store->clear();
            $destination = $quiz ? new moodle_url('/mod/quiz/edit.php', ['cmid' => $quiz])
                : new moodle_url('/question/edit.php', ['cmid' => $cmid]);
            redirect($destination, get_string('importsuccessful', $component), null,
                \core\output\notification::NOTIFY_SUCCESS);
        }
        redirect($url);
    } catch (moodle_exception $exception) {
        redirect($url, s($exception->getMessage()), null, \core\output\notification::NOTIFY_ERROR);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('pluginname', $component));
$renderer = $PAGE->get_renderer('core_question', 'bank');
echo $renderer->render(new \core_question\output\qbank_action_menu($url));
if ($error !== null) {
    echo $OUTPUT->notification(s($error), \core\output\notification::NOTIFY_ERROR);
}
if ($state) {
    echo $OUTPUT->render_from_template('qbank_assessmentimporter/preview', preview::data($state, $store));
    if ($form) {
        $form->display();
    } else {
        echo $OUTPUT->notification(get_string('nocategories', $component), \core\output\notification::NOTIFY_WARNING);
    }
}
echo $OUTPUT->heading(get_string('newassessment', $component), 2);
$source->display();
echo $OUTPUT->footer();
