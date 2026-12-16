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

/**
 * Implementaton for the quizaccess_proctoring plugin.
 *
 * @package    quizaccess_proctoring
 * @copyright  2020 Brain Station 23
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

use mod_quiz\local\access_rule_base;
use mod_quiz\form\preflight_check_form;
use mod_quiz\quiz_settings;


/**
 * quizaccess_proctoring access rule.
 */
class quizaccess_proctoring extends access_rule_base
{

    /** Configurações disponíveis para o limiar de rotação lateral do rosto. */
    const FACE_YAW_TOLERANCE_TOLERANT = 1;
    const FACE_YAW_TOLERANCE_STANDARD = 2;
    const FACE_YAW_TOLERANCE_STRICT = 3;

    /**
     * Retorna se o questionário já possui uma tentativa real.
     * Pré-visualizações de professores são registradas pelo Moodle com preview = 1
     * e não bloqueiam a configuração.
     *
     * @param int $quizid ID da instância do questionário.
     * @return bool
     */
    private static function has_real_attempts($quizid) {
        global $DB;

        return $quizid && $DB->record_exists('quiz_attempts', [
            'quiz' => $quizid,
            'preview' => 0,
        ]);
    }

    /**
     * Normaliza um perfil recebido pelo formulário para um valor permitido.
     *
     * @param mixed $tolerance Perfil informado.
     * @return int
     */
    private static function normalise_face_yaw_tolerance($tolerance) {
        $tolerance = (int)$tolerance;
        $allowed = [
            self::FACE_YAW_TOLERANCE_TOLERANT,
            self::FACE_YAW_TOLERANCE_STANDARD,
            self::FACE_YAW_TOLERANCE_STRICT,
        ];

        if (!in_array($tolerance, $allowed, true)) {
            return self::FACE_YAW_TOLERANCE_STANDARD;
        }

        return $tolerance;
    }

    /**
     * Converte o perfil persistido no limiar usado pelo MediaPipe.
     *
     * @param mixed $tolerance Perfil persistido.
     * @return float
     */
    private static function get_face_yaw_threshold($tolerance) {
        switch (self::normalise_face_yaw_tolerance($tolerance)) {
            case self::FACE_YAW_TOLERANCE_TOLERANT:
                return 0.90;
            case self::FACE_YAW_TOLERANCE_STRICT:
                return 0.50;
            default:
                return 0.75;
        }
    }

    /**
     * Check is preflight check is required.
     *
     * @param mixed $attemptid
     * @return bool
     */
    public function is_preflight_check_required($attemptid) {
        // The startattempt.php POST must validate the same preflight as the quiz view.
        // Existing attempts already passed it; repeating it would disrupt answers/submission.
        return empty($attemptid);
    }

    /**
     * Get topmost script path
     *
     * @return String
     * @throws coding_exception
     */
    public function get_topmost_script() {
        $backtrace = debug_backtrace(
            defined("DEBUG_BACKTRACE_IGNORE_ARGS")
                ? DEBUG_BACKTRACE_IGNORE_ARGS
                : false);
        $topframe = array_pop($backtrace);
        return $topframe['file'];
    }

    /**
     * Get_courseid_cmid_from_preflight_form
     *
     * @param preflight_check_form $quizform
     * @return array
     * @throws coding_exception
     */
    public function get_courseid_cmid_from_preflight_form(preflight_check_form $quizform) {
        $response = array();
        $response['courseid'] = $this->quiz->course;
        $response['quizid'] = $this->quiz->id;
        $response['cmid'] = $this->quiz->cmid;
        return $response;
    }

    public function make_modal_content($quizform, $enablescreenshare, $faceidcheck) {
        global $USER, $OUTPUT;
        $header = get_string('preflight_title', 'quizaccess_proctoring');
        $intro = get_string('preflight_intro', 'quizaccess_proctoring');
        $proctoringstatement = get_string('proctoringstatement', 'quizaccess_proctoring');

        // Build webcam HTML directly (no lang string needed).
        $videonotavailable = get_string('videonotavailable', 'quizaccess_proctoring');
        $camhtml = "<video id='video' width='320' height='240' autoplay playsinline muted>$videonotavailable</video>"
            . "<canvas id='canvas' style='display:none;'></canvas>"
            . "<div class='output' style='display:none;'>"
            . "<img id='photo' alt='The picture will appear in this box.'/></div>";

        $html = "<section class='proctoring-preflight' id='proctoring-preflight' aria-labelledby='proctoring-preflight-title'>"
            . "<h3 id='proctoring-preflight-title'>$header</h3><p>$intro</p>"
            . "<div class='proctoring-preflight__layout'><div>$camhtml</div>" . self::preflight_status_html() . "</div>"
            . "<p class='small mb-0 mt-3'>$proctoringstatement</p></section>";

        return $html;
    }

    /**
     * Returns whether the request is already running inside Safe Exam Browser.
     *
     * @return bool
     */
    private function is_using_safe_exam_browser() {
        if (!class_exists('\\quizaccess_seb\\seb_access_manager')) {
            return false;
        }

        try {
            $accessmanager = new \quizaccess_seb\seb_access_manager($this->quizobj);
            return $accessmanager->is_using_seb();
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * Builds the short instructions modal shown before the Safe Exam Browser flow.
     *
     * @return string
     */
    public function make_manual_modal_html() {
        $title = get_string('manual:title', 'quizaccess_proctoring');
        $body = get_string('manual:body', 'quizaccess_proctoring');
        $step1title = get_string('manual:step1title', 'quizaccess_proctoring');
        $step1text = get_string('manual:step1text', 'quizaccess_proctoring');
        $step2title = get_string('manual:step2title', 'quizaccess_proctoring');
        $step2text = get_string('manual:step2text', 'quizaccess_proctoring');
        $step3title = get_string('manual:step3title', 'quizaccess_proctoring');
        $step3text = get_string('manual:step3text', 'quizaccess_proctoring');
        $warningtitle = get_string('manual:warningtitle', 'quizaccess_proctoring');
        $warningtext = get_string('manual:warningtext', 'quizaccess_proctoring');
        $linklabel = get_string('manual:link', 'quizaccess_proctoring');
        $continue = get_string('manual:continue', 'quizaccess_proctoring');
        $backtocourse = get_string('manual:backtocourse', 'quizaccess_proctoring');
        $manualfile = quizaccess_proctoring_get_manual_file();
        $manualurl = new moodle_url('/mod/quiz/accessrule/proctoring/manual.php', [
            'v' => $manualfile ? substr(hash_file('sha256', $manualfile), 0, 16) : 0,
        ]);
        $courselink = new moodle_url('/course/view.php', ['id' => $this->quiz->course]);
        $continueurl = new moodle_url('/mod/quiz/view.php', [
            'id' => $this->quiz->cmid,
            'proctoringmanualack' => 1,
        ]);
        $manuallink = html_writer::link($manualurl, $linklabel, [
            'class' => 'proctoring-manual__link',
            'target' => '_blank',
            'rel' => 'noopener noreferrer',
        ]);

        return <<<HTML
<div class="proctoring-manual proctoring-rules-overlay active" id="proctoring-manual"
     role="dialog" aria-modal="true" aria-labelledby="proctoring-manual-title"
     aria-describedby="proctoring-manual-description">
    <div class="proctoring-manual__window proctoring-rules-window" role="document">
        <div class="proctoring-rules-window__title-bar">
            <span class="proctoring-rules-window__title" id="proctoring-manual-title">📋 {$title}</span>
        </div>
        <div class="proctoring-manual__body proctoring-rules-window__body">
            <p class="proctoring-rules__intro" id="proctoring-manual-description">{$body}</p>

            <div class="proctoring-rules__rule">
                <div class="proctoring-rules__rule-title">
                    <span class="proctoring-rules__rule-number">1</span> {$step1title}
                </div>
                <p class="proctoring-rules__rule-text">{$step1text}</p>
            </div>

            <div class="proctoring-rules__rule">
                <div class="proctoring-rules__rule-title">
                    <span class="proctoring-rules__rule-number">2</span> {$step2title}
                </div>
                <p class="proctoring-rules__rule-text">{$step2text}</p>
            </div>

            <div class="proctoring-rules__rule">
                <div class="proctoring-rules__rule-title">
                    <span class="proctoring-rules__rule-number">3</span> {$step3title}
                </div>
                <p class="proctoring-rules__rule-text">{$step3text}</p>
            </div>

            <div class="proctoring-rules__warning">
                <div class="proctoring-rules__warning-title">⚠️ {$warningtitle}</div>
                {$warningtext}
            </div>
            {$manuallink}
        </div>
        <div class="proctoring-manual__actions proctoring-rules-window__actions">
            <a class="proctoring-rules-btn proctoring-rules-btn--cancel" href="{$courselink}">{$backtocourse}</a>
            <a class="proctoring-rules-btn proctoring-rules-btn--agree" id="proctoring-manual-continue" href="{$continueurl}">{$continue}</a>
        </div>
    </div>
</div>
HTML;
    }

    /**
     * add_preflight_check_form_fields
     *
     * @param preflight_check_form $quizform
     * @param MoodleQuickForm $mform
     * @param mixed $attemptid
     * @return void
     * @throws coding_exception
     */
    public function add_preflight_check_form_fields(preflight_check_form $quizform, MoodleQuickForm $mform, $attemptid) {
        global $PAGE, $DB, $USER;
        $coursedata = $this->get_courseid_cmid_from_preflight_form($quizform);
        $documentcaptureenabled = !empty($this->quiz->documentcapture);
        // Get Screenshot Delay and Image Width.
        $imagedelaysql = "SELECT * FROM {config_plugins}
                        WHERE plugin = 'quizaccess_proctoring'
                        AND name = 'autoreconfigurecamshotdelay'";
        $delaydata = $DB->get_record_sql($imagedelaysql);

        $camshotdelay = ($delaydata ? (int)$delaydata->value : 30) * 1000;
        if ($camshotdelay == 0) {
            $camshotdelay = 30 * 1000;
        }

        $faceidquery = "SELECT * FROM {config_plugins}
                        WHERE plugin = 'quizaccess_proctoring'
                        AND name = 'fcheckstartchk'";
        $faceidrow = $DB->get_record_sql($faceidquery);
        $faceidcheck = $faceidrow ? (int)$faceidrow->value : 0;

        $screensharesql = "SELECT * FROM {config_plugins}
                        WHERE plugin = 'quizaccess_proctoring'
                        AND name = 'screenshareenablechk'";
        $screensharerow = $DB->get_record_sql($screensharesql);
        $enablescreenshare = $screensharerow ? (int)$screensharerow->value : 0;
        $examurl = new moodle_url('/mod/quiz/startattempt.php');
        $imagesizesql = "SELECT * FROM {config_plugins}
                        WHERE plugin = 'quizaccess_proctoring'
                        AND name = 'autoreconfigureimagewidth'";
        $imagesizerow = $DB->get_record_sql($imagesizesql);
        $imagewidth = $imagesizerow ? (int)$imagesizerow->value : 230;
        if ($imagewidth == 0) {
            $imagewidth = 230;
        }

        $record = array();
        $record["id"] = 0;
        $record["courseid"] = (int)$coursedata['courseid'];
        $record["cmid"] = (int)$coursedata['cmid'];
        $record["attemptid"] = $attemptid;
        $record["screenshotinterval"] = $camshotdelay;
        $record["enablescreenshare"] = $enablescreenshare;
        $record["examurl"] = $examurl->__toString();
        $record["imagewidth"] = $imagewidth;
        $record["faceidcheck"] = $faceidcheck;
        $record["documentcaptureenabled"] = $documentcaptureenabled ? 1 : 0;
        $record['preflight'] = [
            'faceUrl' => self::face_model_url(),
            'objects' => $this->object_model_settings((int)$coursedata['cmid']),
            'yawThreshold' => self::get_face_yaw_threshold($this->quiz->faceyawtolerance ?? null),
            'probeUrl' => (new moodle_url('/mod/quiz/accessrule/proctoring/thirdpartylibs/network-probe.bin'))->out(false),
            'messages' => [],
        ];
        $keys = [
            'camera_waiting', 'camera_ready', 'camera_error', 'ai_loading', 'ai_ready', 'ai_error',
            'scene_waiting', 'scene_checking', 'scene_ready', 'scene_dark', 'scene_face', 'scene_phone',
            'scene_book', 'scene_objects', 'network_checking', 'network_online', 'network_slow',
            'network_unstable', 'network_offline',
        ];
        foreach ($keys as $key) {
            $record['preflight']['messages'][$key] = get_string('preflight_' . $key, 'quizaccess_proctoring');
        }

        $PAGE->requires->js_call_amd('quizaccess_proctoring/startAttempt', 'setup', array($record));

        $mform->addElement('html', "<div class='quiz-check-form'>");
        if ($enablescreenshare == "1") {
            $attributesarray = $mform->_attributes;
            $attributesarray['target'] = '_blank';
            $mform->_attributes = $attributesarray;
        }

        $profileimageurl = "";
        if ($USER->picture) {
            $profileimageurl = new moodle_url('/user/pix.php/'.$USER->id.'/f1.jpg');
        }
        $coursedata = $this->get_courseid_cmid_from_preflight_form($quizform);
        $hiddenvalue = "<input id='window_surface' value='' type='hidden'/>
                        <input id='share_state' value='' type='hidden'/>
                        <input id='screen_off_flag' value='0' type='hidden'/>".
                        '<input type="hidden" id="courseidval" value="'.$coursedata['courseid'].'"/>
                        <input type="hidden" id="cmidval" value="'.$coursedata['cmid'].'"/>
                        <input type="hidden" id="profileimage" value="'.$profileimageurl.'"/>
                        <input type="hidden" id="documentcapturerequired" value="'.($documentcaptureenabled ? '1' : '0').'"/>
                        <input type="hidden" id="documentcapturecomplete" name="documentcapturecomplete" value="0"/>';

        $modalcontent = $this->make_modal_content($quizform, $enablescreenshare, $faceidcheck);
        $sharescreenbtn = get_string('modal:sharescreenbtn', 'quizaccess_proctoring');
        $sharescreenlabel = get_string('modal:sharescreenstate', 'quizaccess_proctoring');
        $displaysurfacelabel = get_string('modal:displaysurface', 'quizaccess_proctoring');
        $facevalidationlabel = get_string('modal:facevalidation', 'quizaccess_proctoring');
        $disabled = get_string('modal:disabled', 'quizaccess_proctoring');
        $pending = get_string('modal:pending', 'quizaccess_proctoring');
        $validateface = get_string('modal:validateface', 'quizaccess_proctoring');
        $actionbtns = '';
        if ($faceidcheck == "1" && $enablescreenshare == "1") {
            $actionbtns = "<button id='share_screen_btn' style='margin: 5px;display: none'>$sharescreenbtn</button>
                           <br/>
                           $sharescreenlabel&nbsp<span id='share_screen_status'>$disabled</span>
                           <br/>
                           $displaysurfacelabel&nbsp<span id='display_surface'></span>
                           <br/>"
                           ."$facevalidationlabel&nbsp<span id='face_validation_result'>$pending</span>"
                           ."<button id='fcvalidate' style='height:50px; margin: 5px;"
                           ." display: flex; justify-content: center;align-items: center;'>
                                <div class='loadingspinner' id='loading_spinner'></div>
                                $validateface
                           </button>";
        } else if ($faceidcheck == "0" && $enablescreenshare == "1") {
            $actionbtns = "<button id='share_screen_btn' style='margin: 5px;'>$sharescreenbtn</button>
                           <br/>
                           $sharescreenlabel&nbsp<span id='share_screen_status'>$disabled</span>
                           <br/>
                           $displaysurfacelabel&nbsp<span id='display_surface'></span>";
        } else if ($faceidcheck == "1" && $enablescreenshare == "0") {
            $actionbtns = "<button id='fcvalidate' style='height:50px; margin: 5px; display: "
            ."flex; justify-content: center;align-items: center;'>"
            ."<div class='loadingspinner' id='loading_spinner'></div>$validateface</button>";
        }

        $actionbtnhtml = "<div class='container'><div class='row'><div class='col'>$actionbtns</div></div></div>";

        $documentcapturehtml = '';
        if ($documentcaptureenabled) {
            $documentcapturetitle = get_string('documentcapturetitle', 'quizaccess_proctoring');
            $documentcaptureinstructions = get_string('documentcaptureinstructions', 'quizaccess_proctoring');
            $documentcapturebutton = get_string('documentcapturebutton', 'quizaccess_proctoring');
            $documentcapturestatus = get_string('documentcapturewaiting', 'quizaccess_proctoring');
            $documentcapturehtml = "<div id='document-capture-step' class='alert alert-info mt-3' style='display: none;'>
                <h4>$documentcapturetitle</h4>
                <p>$documentcaptureinstructions</p>
                <button type='button' id='document-capture-button' class='btn btn-primary'>$documentcapturebutton</button>
                <span id='document-capture-spinner' class='spinner-border spinner-border-sm ml-2' style='display: none;' role='status'></span>
                <p id='document-capture-status' class='mt-2 mb-0'>$documentcapturestatus</p>
                <img id='document-capture-preview' class='img-fluid mt-2' style='display: none; max-width: 320px;' alt=''/>
            </div>";
        }

        $mform->addElement('html', $modalcontent);
        $mform->addElement('static', 'actionbtns', '', $actionbtnhtml);
        $mform->addElement('html', $documentcapturehtml);
        $mform->addElement('checkbox', 'proctoring', '', get_string('proctoringlabel', 'quizaccess_proctoring'));
        $mform->addElement('html', $hiddenvalue);
        $mform->addElement('html', "</div>");

    }

    /**
     * Render the live diagnostics next to the existing webcam preview.
     *
     * @return string Diagnostics markup
     */
    private static function preflight_status_html(): string {
        $checks = [
            'camera' => 'camera_waiting',
            'ai' => 'ai_loading',
            'scene' => 'scene_waiting',
            'network' => 'network_checking',
        ];
        $items = '';
        foreach ($checks as $row => $message) {
            $items .= html_writer::tag('dt', get_string('preflight_' . $row, 'quizaccess_proctoring'));
            $items .= html_writer::tag('dd', get_string('preflight_' . $message, 'quizaccess_proctoring'),
                ['data-check' => $row, 'data-state' => 'pending', 'role' => 'status']);
        }
        $button = html_writer::tag('button', get_string('preflight_retry', 'quizaccess_proctoring'), [
            'type' => 'button', 'class' => 'btn btn-outline-secondary btn-sm', 'data-action' => 'retry',
        ]);
        return html_writer::div(html_writer::tag('dl', $items) . $button);
    }

    /**
     * Return the versioned directory shared by preflight and attempt monitoring.
     *
     * @return string MediaPipe asset directory URL
     */
    private static function face_model_url(): string {
        return (new moodle_url('/mod/quiz/accessrule/proctoring/thirdpartylibs/face_detection/0.4.1646425229/'))->out(false);
    }

    /**
     * Return the object detector settings for this quiz when enabled.
     *
     * @param int $cmid Course module ID
     * @return array|null Object detector settings
     */
    private function object_model_settings(int $cmid): ?array {
        if (empty($this->quiz->objectphone) && empty($this->quiz->objectbook)) {
            return null;
        }
        return [
            'cmid' => $cmid,
            'workerUrl' => (new moodle_url('/mod/quiz/accessrule/proctoring/amd/object_worker.js', [
                'v' => '3',
            ]))->out(false),
            'thresholds' => [
                'phone' => (int)($this->quiz->objectphone ?? 0) / 100,
                'book' => (int)($this->quiz->objectbook ?? 0) / 100,
            ],
            'unavailable' => get_string('objectdetection_unavailable', 'quizaccess_proctoring'),
            'loading' => get_string('preflight_ai_loading', 'quizaccess_proctoring'),
            'ready' => get_string('objectmonitor_ready', 'quizaccess_proctoring'),
            'detected' => [
                'phone' => get_string('objectmonitor_phone', 'quizaccess_proctoring'),
                'book' => get_string('objectmonitor_book', 'quizaccess_proctoring'),
            ],
            'recorded' => get_string('objectmonitor_recorded', 'quizaccess_proctoring'),
            'recordfailed' => get_string('objectmonitor_recordfailed', 'quizaccess_proctoring'),
        ];
    }

    /**
     * Validate the preflight check
     *
     * @param mixed $data
     * @param mixed $files
     * @param mixed $errors
     * @param mixed $attemptid
     * @return mixed $errors
     * @throws coding_exception
     */
    public function validate_preflight_check($data, $files, $errors, $attemptid) {
        global $DB, $USER;

        if (empty($data['proctoring'])) {
            $errors['proctoring'] = get_string('youmustagree', 'quizaccess_proctoring');
        }

        if (!empty($this->quiz->documentcapture) && !$DB->record_exists(
            'quizaccess_proctoring_document_captures',
            ['attemptid' => (int)($attemptid ?? 0), 'userid' => $USER->id,
                'courseid' => $this->quiz->course, 'quizid' => $this->quizobj->get_cmid()]
        )) {
            $errors['proctoring'] = get_string('documentcapturerequired', 'quizaccess_proctoring');
        }

        return $errors;
    }

    /**
     * * Information, such as might be shown on the quiz view page, relating to this restriction.
     * There is no obligation to return anything. If it is not appropriate to tell students
     * about this rule, then just return ''.
     *
     * @param quiz_settings $quizobj
     * @param int $timenow
     * @param bool $canignoretimelimits
     * @return access_rule_base|quizaccess_proctoring|null
     */
    public static function make(quiz_settings $quizobj, $timenow, $canignoretimelimits) {
        if (empty($quizobj->get_quiz()->proctoringrequired)) {
            return null;
        }
        return new self($quizobj, $timenow);
    }

    /**
     * Add any fields that this rule requires to the quiz settings form. This
     * method is called from mod_quiz_mod_form::definition(), while the
     * security section is being built.
     *
     * @param mod_quiz_mod_form $quizform the quiz settings form that is being built.
     * @param MoodleQuickForm $mform the wrapped MoodleQuickForm.
     * @throws coding_exception
     */
    public static function add_settings_form_fields(mod_quiz_mod_form $quizform, MoodleQuickForm $mform) {
        global $DB;

        // Replace Moodle's compact grade-section selector with a dedicated,
        // easy-to-read attempt-permission section for teachers and admins.
        if ($mform->elementExists('attempts')) {
            $mform->removeElement('attempts');
        }
        $quizid = (int)$quizform->get_instance();
        $currentattempts = 0;
        if ($quizid > 0) {
            $currentattempts = (int)$DB->get_field('quiz', 'attempts', ['id' => $quizid]);
        }
        $mform->addElement('header', 'attemptpermissions',
            get_string('attemptpermissions', 'quizaccess_proctoring'));
        $mform->addElement('advcheckbox', 'unlimitedattempts',
            get_string('unlimitedattempts', 'quizaccess_proctoring'));
        $mform->setDefault('unlimitedattempts', $currentattempts === 0 ? 1 : 0);
        $mform->addElement('text', 'attempts', get_string('allowedattempts', 'quizaccess_proctoring'),
            ['size' => 4, 'maxlength' => 4, 'inputmode' => 'numeric', 'min' => 1]);
        $mform->setType('attempts', PARAM_INT);
        $mform->setDefault('attempts', $currentattempts > 0 ? $currentattempts : 1);
        $mform->addHelpButton('attempts', 'allowedattempts', 'quizaccess_proctoring');
        $mform->hideIf('attempts', 'unlimitedattempts', 'checked');

        // This access-rule hook is rendered by Moodle directly inside
        // "Extra restrictions on attempts". Keep the enable/disable control
        // first, under its own Proctoring heading, as it was before the
        // attempt-permissions customisation.
        $mform->addElement('header', 'proctoringsettings',
            get_string('proctoringsettings', 'quizaccess_proctoring'));
        $mform->addElement('select', 'proctoringrequired',
            get_string('proctoringrequired', 'quizaccess_proctoring'),
            array(
                0 => get_string('notrequired', 'quizaccess_proctoring'),
                1 => get_string('proctoringrequiredoption', 'quizaccess_proctoring'),
            ));
        $mform->addHelpButton('proctoringrequired', 'proctoringrequired', 'quizaccess_proctoring');

        $mform->addElement('select', 'faceyawtolerance',
            get_string('faceyawtolerance', 'quizaccess_proctoring'),
            [
                self::FACE_YAW_TOLERANCE_TOLERANT =>
                    get_string('faceyawtolerance_tolerant', 'quizaccess_proctoring'),
                self::FACE_YAW_TOLERANCE_STANDARD =>
                    get_string('faceyawtolerance_standard', 'quizaccess_proctoring'),
                self::FACE_YAW_TOLERANCE_STRICT =>
                    get_string('faceyawtolerance_strict', 'quizaccess_proctoring'),
            ]);
        $mform->addHelpButton('faceyawtolerance', 'faceyawtolerance', 'quizaccess_proctoring');
        $mform->setDefault('faceyawtolerance', self::FACE_YAW_TOLERANCE_STANDARD);
        $mform->hideIf('faceyawtolerance', 'proctoringrequired', 'eq', 0);

        if (self::has_real_attempts($quizid)) {
            $element = $mform->getElement('faceyawtolerance');
            $element->updateAttributes([
                'disabled' => 'disabled',
                'aria-disabled' => 'true',
                'class' => 'quizaccess-proctoring-setting-locked',
            ]);
            $mform->addElement('static', 'faceyawtolerancelockednotice', '',
                html_writer::div(
                    get_string('faceyawtolerancelocked', 'quizaccess_proctoring'),
                    'quizaccess-proctoring-setting-locked-notice'
                ));
            $mform->hideIf('faceyawtolerancelockednotice', 'proctoringrequired', 'eq', 0);
        }

        $mform->addElement('select', 'documentcapture',
            get_string('documentcapture', 'quizaccess_proctoring'),
            [
                0 => get_string('notrequired', 'quizaccess_proctoring'),
                1 => get_string('documentcapturerequiredoption', 'quizaccess_proctoring'),
            ]);
        $mform->addHelpButton('documentcapture', 'documentcapture', 'quizaccess_proctoring');
        $mform->hideIf('documentcapture', 'proctoringrequired', 'eq', 0);

        $objectthresholds = [
            0 => get_string('objectdetection_off', 'quizaccess_proctoring'),
            55 => get_string('objectdetection_sensitive', 'quizaccess_proctoring'),
            65 => get_string('objectdetection_standard', 'quizaccess_proctoring'),
            75 => get_string('objectdetection_strict', 'quizaccess_proctoring'),
        ];
        foreach (['objectphone', 'objectbook'] as $field) {
            $mform->addElement('select', $field, get_string($field, 'quizaccess_proctoring'), $objectthresholds);
            $mform->addHelpButton($field, 'objectdetection', 'quizaccess_proctoring');
            $mform->setDefault($field, 65);
            $mform->hideIf($field, 'proctoringrequired', 'eq', 0);
        }
    }

    /**
     * Save any submitted settings when the quiz settings form is submitted. This
     * is called from quiz_after_add_or_update() in lib.php.
     *
     * @param object $quiz the data from the quiz form, including $quiz->id
     *      which is the id of the quiz being saved.
     * @throws dml_exception
     */
    public static function save_settings($quiz) {
        global $DB;

        if (property_exists($quiz, 'unlimitedattempts')) {
            $attempts = !empty($quiz->unlimitedattempts) ? 0 : max(1, (int)$quiz->attempts);
            $DB->set_field('quiz', 'attempts', $attempts, ['id' => $quiz->id]);
            $quiz->attempts = $attempts;
        }

        $existing = $DB->get_record('quizaccess_proctoring', ['quizid' => $quiz->id]);
        $islocked = self::has_real_attempts($quiz->id);
        $documentcapture = !empty($quiz->documentcapture) ? 1 : 0;
        $objectsettings = [];
        foreach (['objectphone', 'objectbook'] as $field) {
            $value = (int)($quiz->$field ?? $existing->$field ?? 0);
            $objectsettings[$field] = in_array($value, [55, 65, 75], true) ? $value : 0;
        }

        if (empty($quiz->proctoringrequired)) {
            if ($islocked && $existing) {
                // Mantém o perfil bloqueado para que uma reativação não altere
                // silenciosamente a sensibilidade que valia para as tentativas.
                $existing->proctoringrequired = 0;
                $existing->documentcapture = 0;
                $DB->update_record('quizaccess_proctoring', $existing);
            } else {
                $DB->delete_records('quizaccess_proctoring', ['quizid' => $quiz->id]);
            }
            return;
        }

        if (!$existing) {
            $record = new stdClass();
            $record->quizid = $quiz->id;
            $record->proctoringrequired = 1;
            $record->documentcapture = $documentcapture;
            $record->objectphone = $objectsettings['objectphone'];
            $record->objectbook = $objectsettings['objectbook'];
            $record->faceyawtolerance = self::FACE_YAW_TOLERANCE_STANDARD;
            $DB->insert_record('quizaccess_proctoring', $record);
            return;
        }

        $existing->proctoringrequired = 1;
        $existing->documentcapture = $documentcapture;
        $existing->objectphone = $objectsettings['objectphone'];
        $existing->objectbook = $objectsettings['objectbook'];
        if (!$islocked) {
            $existing->faceyawtolerance = self::normalise_face_yaw_tolerance(
                isset($quiz->faceyawtolerance) ? $quiz->faceyawtolerance : null
            );
        }
        $DB->update_record('quizaccess_proctoring', $existing);
    }

    /** Validate the dedicated attempt-permission fields. */
    public static function validate_settings_form_fields(array $errors, array $data, $files,
            mod_quiz_mod_form $quizform): array {
        if (empty($data['unlimitedattempts']) && (!isset($data['attempts']) || (int)$data['attempts'] < 1)) {
            $errors['attempts'] = get_string('allowedattemptserror', 'quizaccess_proctoring');
        }
        return $errors;
    }

    /**
     * Delete any rule-specific settings when the quiz is deleted. This is called
     * from quiz_delete_instance() in lib.php.
     *
     * @param object $quiz the data from the database, including $quiz->id
     *      which is the id of the quiz being deleted.
     * @throws dml_exception
     */
    public static function delete_settings($quiz) {
        global $DB;
        $DB->delete_records('quizaccess_proctoring', array('quizid' => $quiz->id));
    }

    /**
     * Return the bits of SQL needed to load all the settings from all the access
     * plugins in one DB query. The easiest way to understand what you need to do
     * here is probalby to read the code of quiz_access_manager::load_settings().
     *
     * If you have some settings that cannot be loaded in this way, then you can
     * use the get_extra_settings() method instead, but that has
     * performance implications.
     *
     * @param int $quizid the id of the quiz we are loading settings for. This
     *     can also be accessed as quiz.id in the SQL. (quiz is a table alisas for {quiz}.)
     * @return array with three elements:
     *     1. fields: any fields to add to the select list. These should be alised
     *        if neccessary so that the field name starts the name of the plugin.
     *     2. joins: any joins (should probably be LEFT JOINS) with other tables that
     *        are needed.
     *     3. params: array of placeholder values that are needed by the SQL. You must
     *        used named placeholders, and the placeholder names should start with the
     *        plugin name, to avoid collisions.
     */
    public static function get_settings_sql($quizid) {
        return array(
            'proctoringrequired, documentcapture, faceyawtolerance, objectphone, objectbook',
            'LEFT JOIN {quizaccess_proctoring} proctoring ON proctoring.quizid = quiz.id',
            array());
    }

    /**
     * Information, such as might be shown on the quiz view page, relating to this restriction.
     * There is no obligation to return anything. If it is not appropriate to tell students
     * about this rule, then just return ''.
     *
     * @return mixed a message, or array of messages, explaining the restriction
     *         (may be '' if no message is appropriate).
     * @throws coding_exception
     */
    public function description() {
        global $PAGE;
        $messages = [$this->make_pre_exam_guidance_html()];

        // Show the instructions before the candidate opens Safe Exam Browser.
        $manualacknowledged = optional_param('proctoringmanualack', 0, PARAM_BOOL);
        if (!$manualacknowledged && !$this->is_using_safe_exam_browser()
                && quizaccess_proctoring_get_manual_file() !== false) {
            $messages[] = $this->make_manual_modal_html();
            $PAGE->requires->js_call_amd('quizaccess_proctoring/manualInstructions', 'init');
        }

        $messages[] = $this->get_download_config_button();

        return $messages;
    }

    /**
     * Builds the concise guidance shown on the quiz page before the candidate
     * starts Safe Exam Browser or the attempt preflight checks.
     *
     * @return string
     * @throws coding_exception
     */
    private function make_pre_exam_guidance_html() : string {
        $title = get_string('preexam:title', 'quizaccess_proctoring');
        $intro = get_string('preexam:intro', 'quizaccess_proctoring');
        $preparetitle = get_string('preexam:preparetitle', 'quizaccess_proctoring');
        $device = get_string('preexam:device', 'quizaccess_proctoring');
        $camera = get_string('preexam:camera', 'quizaccess_proctoring');
        $environment = get_string('preexam:environment', 'quizaccess_proctoring');
        $candidate = get_string('preexam:candidate', 'quizaccess_proctoring');
        $attentiontitle = get_string('preexam:attentiontitle', 'quizaccess_proctoring');
        $attentionintro = get_string('preexam:attentionintro', 'quizaccess_proctoring');
        $absence = get_string('preexam:absence', 'quizaccess_proctoring');
        $company = get_string('preexam:company', 'quizaccess_proctoring');
        $circumvention = get_string('preexam:circumvention', 'quizaccess_proctoring');
        $lighting = get_string('preexam:lighting', 'quizaccess_proctoring');
        $footer = get_string('preexam:footer', 'quizaccess_proctoring');
        $objects = [];
        if (!empty($this->quiz->objectphone)) {
            $objects[] = get_string('objectdetection_phone_label', 'quizaccess_proctoring');
        }
        if (!empty($this->quiz->objectbook)) {
            $objects[] = get_string('objectdetection_book_label', 'quizaccess_proctoring');
        }
        $objectguidance = $objects ? html_writer::tag('li', s(get_string(
            'objectdetection_preflight', 'quizaccess_proctoring', implode(', ', $objects)
        ))) : '';

        return <<<HTML
<section class="proctoring-preexam" aria-labelledby="proctoring-preexam-title">
    <div class="proctoring-preexam__header">
        <span class="proctoring-preexam__header-mark" aria-hidden="true">!</span>
        <div>
            <h2 id="proctoring-preexam-title">{$title}</h2>
            <p>{$intro}</p>
        </div>
    </div>
    <div class="proctoring-preexam__grid">
        <section class="proctoring-preexam__card proctoring-preexam__card--prepare"
                 aria-labelledby="proctoring-preexam-prepare-title">
            <h3 id="proctoring-preexam-prepare-title"><span aria-hidden="true">✓</span> {$preparetitle}</h3>
            <ul>
                <li><span aria-hidden="true">01</span>{$device}</li>
                <li><span aria-hidden="true">02</span>{$camera}</li>
                <li><span aria-hidden="true">03</span>{$environment}</li>
                <li><span aria-hidden="true">04</span>{$candidate}</li>
            </ul>
        </section>
        <section class="proctoring-preexam__card proctoring-preexam__card--attention"
                 aria-labelledby="proctoring-preexam-attention-title">
            <h3 id="proctoring-preexam-attention-title"><span aria-hidden="true">!</span> {$attentiontitle}</h3>
            <p>{$attentionintro}</p>
            <ul>
                <li>{$absence}</li>
                <li>{$company}</li>
                <li>{$circumvention}</li>
                <li>{$lighting}</li>
                {$objectguidance}
            </ul>
        </section>
    </div>
    <p class="proctoring-preexam__footer">{$footer}</p>
</section>
HTML;
    }

    /**
     * Sets up the attempt (review or summary) page with any special extra
     * properties required by this rule.
     *
     * @param moodle_page $page the page object to initialise.
     * @throws coding_exception
     * @throws dml_exception
     */
    public function setup_attempt_page($page) {
        $cmid = (int)$this->quizobj->get_cmid();
        $attempt = optional_param('attempt', '', PARAM_INT);

        $page->set_title($this->quizobj->get_course()->shortname . ': ' . $page->title);
        $page->set_popup_notification_allowed(false); // Prevent message notifications.
        $page->set_heading($page->title);

        // Moodle also invokes this hook for the summary and review pages.
        // Monitoring must run only while the student answers questions: loading
        // camera.js on the summary page can interfere with final submission.
        // get_path() includes the Moodle subdirectory when $CFG->wwwroot is
        // installed below the web root (for example /moodle). Build the
        // expected path through moodle_url so both layouts are supported.
        $attemptpath = (new moodle_url('/mod/quiz/attempt.php'))->get_path();
        if ($page->url->get_path() !== $attemptpath) {
            return;
        }

        global $DB, $COURSE, $USER;
        if ($cmid) {
            $contextquiz = $DB->get_record('course_modules', array('id' => $cmid));

            // The preflight form may run before Moodle creates the attempt. Link any
            // pending document captures to the attempt as soon as it becomes available.
            if ($attempt) {
                $DB->set_field('quizaccess_proctoring_document_captures', 'attemptid', $attempt, [
                    'courseid' => $COURSE->id,
                    'quizid' => $cmid,
                    'userid' => $USER->id,
                    'attemptid' => 0,
                ]);
            }

            $record = new stdClass();
            $record->courseid = $COURSE->id;
            $record->quizid = $contextquiz->id;
            $record->userid = $USER->id;
            $record->webcampicture = '';
            $record->status = $attempt;
            $record->timemodified = time();
            $record->id = $DB->insert_record('quizaccess_proctoring_logs', $record, true);

            // Get Screenshot Delay and Image Width.
            $imagedelaysql = "SELECT * FROM {config_plugins}                                                                                                                                                                  
                WHERE plugin = 'quizaccess_proctoring' AND name = 'autoreconfigurecamshotdelay'";
            $delaydata = $DB->get_records_sql($imagedelaysql);

            $camshotdelay = 30 * 1000;
            if (count($delaydata) > 0) {
                foreach ($delaydata as $row) {
                    $camshotdelay = (int)$row->value * 1000;
                }
            }

            $imagesizesql = "SELECT * FROM {config_plugins}                                                                                                                                                                   
                WHERE plugin = 'quizaccess_proctoring' AND name = 'autoreconfigureimagewidth'";
            $imagesizedata = $DB->get_records_sql($imagesizesql);

            $imagewidth = 230;
            if (count($imagesizedata) > 0) {
                foreach ($imagesizedata as $row) {
                    $imagewidth = (int)$row->value;
                }
            }
            $screensharesql = "SELECT * FROM {config_plugins}                                                                                                                                                                 
                            WHERE plugin = 'quizaccess_proctoring'                                                                                                                                                                
                            AND name = 'screenshareenable'";
            $screensharerow = $DB->get_record_sql($screensharesql);
            // Screen sharing is optional and older installations do not have
            // this setting. Do not prevent the attempt page scripts from
            // loading when it is absent.
            $enablescreenshare = $screensharerow ? (int)$screensharerow->value : 0;

            $quizurl = new moodle_url("/mod/quiz/view.php", array("id" => $cmid));
            $record->camshotdelay = $camshotdelay;
            $record->image_width = $imagewidth;
            $record->quizurl = $quizurl->__toString();
            $record->enablescreenshare = $enablescreenshare;
            $record->proctoringloadingtitle = get_string('proctoringloadingtitle', 'quizaccess_proctoring');
            $record->proctoringloadingmessage = get_string('proctoringloadingmessage', 'quizaccess_proctoring');
            $record->proctoringloadingerror = get_string('proctoringloadingerror', 'quizaccess_proctoring');

            $page->requires->js_call_amd('quizaccess_proctoring/proctoring', 'setup', array($record));
            $yawthreshold = self::get_face_yaw_threshold(
                isset($this->quiz->faceyawtolerance) ? $this->quiz->faceyawtolerance : null
            );
            $page->requires->js_call_amd(
                'quizaccess_proctoring/camera',
                'init',
                [$attempt, $yawthreshold, $this->object_model_settings($cmid), [
                    'url' => self::face_model_url(),
                    'unavailable' => get_string('preflight_face_unavailable', 'quizaccess_proctoring'),
                ]]
            );
        }
    }

    /**
     * Get a button to view the Proctoring report.
     *
     * @return string A link to view report
     * @throws coding_exception
     */
    private function get_download_config_button() : string {
        global $OUTPUT, $USER;

        $context = context_module::instance($this->quiz->cmid, MUST_EXIST);
        if (has_capability('quizaccess/proctoring:viewreport', $context, $USER->id)) {
            $httplink = \quizaccess_proctoring\link_generator::get_link($this->quiz->course, $this->quiz->cmid, false, is_https());

            return $OUTPUT->single_button($httplink, get_string('picturesreport', 'quizaccess_proctoring'), 'get');
        } else {
            return '';
        }
    }

}
