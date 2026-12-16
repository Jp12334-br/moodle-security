define(['jquery', 'core/ajax', 'core/notification', 'core/str'],
    function($, Ajax, Notification, Str) {
        // Keep this state inside the AMD module. A top-level `let` is evaluated
        // again when Moodle loads the bundle more than once and prevents the
        // whole proctoring module from being parsed.
        let isCameraAllowed = false;
        const loadStrings = async function() {
            const stringkeys = [
                {key: 'facenotfoundoncam', component: 'quizaccess_proctoring'},
                {key: 'wrong_during_taking_image', component: 'quizaccess_proctoring'},
                {key: 'wrong_during_taking_screenshot', component: 'quizaccess_proctoring'},
                {key: 'enable_web_camera_before_submitting', component: 'quizaccess_proctoring'},
                {key: 'webcam', component: 'quizaccess_proctoring'},
                {key: 'videonotavailable', component: 'quizaccess_proctoring'},
            ];
            try {
                const strings = await Str.get_strings(stringkeys);
                return {
                    facenotfoundoncam: strings[0],
                    wrongduringtakingimage: strings[1],
                    wrongduringtakingscreenshot: strings[2],
                    enablewebcamerabeforesubmitting: strings[3],
                    webcam: strings[4],
                    videonotavailable: strings[5],
                };
            } catch (error) {
                Notification.exception(error);
                return {}; // Return an empty object in case of an error.
            }
        };

        $(function() {
            if (document.getElementById('proctoring-preflight')) {
                return;
            }
            $('#id_submitbutton').prop("disabled", true);
            $('#id_proctoring').on('change', function() {
                if (this.checked && isCameraAllowed && documentCaptureIsComplete()) {
                    $('#id_submitbutton').prop("disabled", false);
                } else {
                    $('#id_submitbutton').prop("disabled", true);
                }
            });
        });

        /**
         * Function hideButtons
         */
        async function hideButtons() {
            const strings = await loadStrings();
            $('.mod_quiz-next-nav').prop("disabled", true);
            $('.submitbtns').html(`<p class="text text-red red">${strings.enablewebcamerabeforesubmitting}</p>`);
        }

        const removeNotifications = () => {
            try {
                const alertElements = document.getElementsByClassName('alert');
                if (alertElements.length > 0) {
                    Array.from(alertElements).forEach(alertDiv => {
                        alertDiv.style.display = 'none';
                    });
                }
            } catch (error) {
                Notification.exception(error);
            }
        };

        let firstcalldelay = 3000; // 3 seconds after the page load.
        let takepicturedelay = 30000; // 30 seconds.

let triggerStrikeHandler = null;
let attemptLock = null;

        const lockAttemptInterface = function(props) {
            if (attemptLock) {
                return;
            }
            const overlay = document.createElement('div');
            overlay.id = 'proctoring-startup-lock';
            overlay.setAttribute('role', 'status');
            overlay.setAttribute('aria-live', 'assertive');
            overlay.innerHTML = '<div class="proctoring-startup-lock__dialog">'
                + '<span class="spinner-border" aria-hidden="true"></span>'
                + '<h2>' + props.proctoringloadingtitle + '</h2>'
                + '<p data-region="proctoring-startup-message">' + props.proctoringloadingmessage + '</p>'
                + '</div>';
            document.body.appendChild(overlay);

            const disabled = [];
            document.querySelectorAll('#responseform input, #responseform select, #responseform textarea, '
                + '#responseform button, #mod_quiz_navblock button, #mod_quiz_navblock a').forEach(function(control) {
                disabled.push([control, control.disabled]);
                control.disabled = true;
                control.setAttribute('aria-disabled', 'true');
            });
            const preventInput = function(event) {
                if (!overlay.contains(event.target)) {
                    event.preventDefault();
                    event.stopImmediatePropagation();
                }
            };
            ['click', 'pointerdown', 'submit', 'keydown'].forEach(function(eventName) {
                document.addEventListener(eventName, preventInput, true);
            });
            if (document.activeElement) {
                document.activeElement.blur();
            }
            attemptLock = {overlay: overlay, disabled: disabled, preventInput: preventInput};
        };

        const unlockAttemptInterface = function() {
            if (!attemptLock) {
                return;
            }
            attemptLock.disabled.forEach(function(item) {
                item[0].disabled = item[1];
                item[0].removeAttribute('aria-disabled');
            });
            ['click', 'pointerdown', 'submit', 'keydown'].forEach(function(eventName) {
                document.removeEventListener(eventName, attemptLock.preventInput, true);
            });
            attemptLock.overlay.remove();
            attemptLock = null;
        };

        const failAttemptInterface = function(props) {
            if (!attemptLock) {
                return;
            }
            const message = attemptLock.overlay.querySelector('[data-region="proctoring-startup-message"]');
            if (message) {
                message.textContent = props.proctoringloadingerror;
            }
            const spinner = attemptLock.overlay.querySelector('.spinner-border');
            if (spinner) {
                spinner.remove();
            }
        };

        const documentCaptureIsComplete = () => {
            const requirement = document.getElementById('documentcapturerequired');
            return !requirement || requirement.value !== '1' || requirement.dataset.complete === '1';
        };

        return {
            /**
             * Allow external modules (e.g. startAttempt) to flag that camera is active.
             */
            setCameraAllowed: function() {
                isCameraAllowed = true;
                // If there is no face validation button, reveal the checkbox directly.
                if (!document.getElementById('fcvalidate') && documentCaptureIsComplete()) {
                    $('#form_activate').css('visibility', 'visible');
                }
                if ($('#id_proctoring').is(':checked') && documentCaptureIsComplete()) {
                    $('#id_submitbutton').prop('disabled', false);
                }
            },
            /**
             * Trigger immediate photo capture linked to a strike event.
             * Called by camera.js when a facial violation is detected.
             * @param {string} reason - Strike reason (e.g. 'rosto_virado')
             */
            triggerStrikeCapture: function(reason) {
                // eslint-disable-next-line no-console
                console.log('[PROCTORING][STRIKE] triggerStrikeCapture chamado');
                // eslint-disable-next-line no-console
                console.log('[PROCTORING][STRIKE] reason =', reason);
                if (typeof triggerStrikeHandler === 'function') {
                    // eslint-disable-next-line no-console
                    console.log('[PROCTORING][STRIKE] triggerStrikeHandler encontrado — chamando');
                    triggerStrikeHandler(reason);
                } else {
                    // eslint-disable-next-line no-console
                    console.error('[PROCTORING][STRIKE] ERRO: triggerStrikeHandler não está registrado.' +
                        ' proctoring.js setup() ainda não foi executado?');
                }
            },
            async setup(props) {
                // Textos não devem atrasar a abertura da câmera. Eles só são
                // necessários para mensagens que podem aparecer mais tarde.
                let strings = {};
                loadStrings().then(function(loadedStrings) {
                    strings = loadedStrings;
                });
                takepicturedelay = props.camshotdelay;

                // Skip for summary page.
                if (document.getElementById("page-mod-quiz-summary") !== null &&
                    document.getElementById("page-mod-quiz-summary").innerHTML.length) {
                    return false;
                }
                if (document.getElementById("page-mod-quiz-review") !== null &&
                    document.getElementById("page-mod-quiz-review").innerHTML.length) {
                    return false;
                }

                // Do not let answers or navigation be changed while camera access
                // and the monitoring stream are still starting.
                lockAttemptInterface(props);

                const width = props.image_width;
                let height = 0; // This will be computed based on the input stream.
                let streaming = false;
                let data = null;

                const existingBox = document.getElementById('proctoring-monitor-box');
                if (!existingBox) {
                    $('body').append(`<div id="proctoring-monitor-box" class="proctoring-fixed-webcam-box d-flex">`
                        + '<video id="proctoring-monitor-video" autoplay playsinline muted></video>'
                        + '<img id="proctoring-monitor-cropimg" src="" alt=""/>'
                        + '<canvas id="proctoring-monitor-canvas" style="display:none;"></canvas>'
                        + '<div class="output" style="display:none;">'
                        + '<img id="proctoring-monitor-photo" alt="The picture will appear in this box."/></div></div>');
                }

                const video = document.getElementById('proctoring-monitor-video');
                const canvas = document.getElementById('proctoring-monitor-canvas');
                const photo = document.getElementById('proctoring-monitor-photo');

                const makeElementDraggable = (element) => {
                    let pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;

                    const dragMouseDown = (e) => {
                        e.preventDefault();
                        pos3 = e.clientX;
                        pos4 = e.clientY;
                        document.onmouseup = closeDragElement;
                        document.onmousemove = elementDrag;
                    };

                    const elementDrag = (e) => {
                        e.preventDefault();
                        pos1 = pos3 - e.clientX;
                        pos2 = pos4 - e.clientY;
                        pos3 = e.clientX;
                        pos4 = e.clientY;
                        element.style.top = element.offsetTop - pos2 + "px";
                        element.style.left = element.offsetLeft - pos1 + "px";
                        element.style.bottom = element.offsetTop - pos2 + 200 + "px";
                        element.style.right = element.offsetLeft - pos1 + 200 + "px";
                    };

                    const closeDragElement = () => {
                        document.onmouseup = null;
                        document.onmousemove = null;
                    };

                    element.onmousedown = dragMouseDown;
                };
                makeElementDraggable(video);

                const clearphoto = () => {
                    const context = canvas.getContext('2d');
                    context.fillStyle = "#AAA";
                    context.fillRect(0, 0, canvas.width, canvas.height);
                    data = canvas.toDataURL('image/png');
                    photo.setAttribute('src', data);
                };

                const takepicture = async(isStrike = 0, strikeReason = '') => {
                    if (isStrike) {
                        // eslint-disable-next-line no-console
                        console.log('[PROCTORING][STRIKE] Capturando imagem da infração');
                        // eslint-disable-next-line no-console
                        console.log('[PROCTORING][STRIKE] isStrike =', isStrike,
                            '| strikeReason =', strikeReason);
                    }

                    const context = canvas.getContext('2d');

                    // If height was not yet computed (stream just started), derive it now
                    // so that a strike fired very early is not silently dropped.
                    if (!height && video && video.videoHeight) {
                        height = video.videoHeight / (video.videoWidth / width);
                        if (isNaN(height)) {
                            height = width / (4 / 3);
                        }
                        video.setAttribute('width', width);
                        video.setAttribute('height', height);
                        canvas.setAttribute('width', width);
                        canvas.setAttribute('height', height);
                    }

                    if (width && height) {
                        canvas.width = width;
                        canvas.height = height;
                        context.drawImage(video, 0, 0, width, height);
                        data = canvas.toDataURL('image/png');
                        photo.setAttribute('src', data);
                        props.webcampicture = data;

                        var wsfunction = 'quizaccess_proctoring_send_camshot';
                        var params = {
                            'courseid': props.courseid,
                            'screenshotid': props.id,
                            'quizid': props.quizid,
                            'webcampicture': data,
                            'imagetype': 1,
                            'parenttype': 'camshot_image',
                            'faceimage': data,
                            'facefound': isStrike ? 0 : 1,
                            'is_strike': isStrike,
                            'strike_reason': strikeReason,
                        };

                        var request = {
                            methodname: wsfunction,
                            args: params
                        };

                        Ajax.call([request])[0].done(function(res) {
                            // eslint-disable-next-line no-console
                            console.log('[PROCTORING][STRIKE] WebService respondeu:', res);
                            if (res.warnings.length >= 1) {
                                if (video) {
                                    Notification.addNotification({
                                        message: strings.wrongduringtakingimage,
                                        type: 'error'
                                    });
                                }
                            }
                        }).fail(function(error) {
                            // eslint-disable-next-line no-console
                            console.error('[PROCTORING][STRIKE] ERRO NO WEBSERVICE:', error);
                            Notification.exception(error);
                        });
                    } else {
                        if (isStrike) {
                            // eslint-disable-next-line no-console
                            console.warn('[PROCTORING][STRIKE] Captura abortada: vídeo ainda sem dimensões' +
                                ' (width=' + width + ', height=' + height + ').');
                        }
                        clearphoto();
                    }
                };

                // Register handler for strike captures.
                // This is the single entry point used by camera.js for facial strikes.
                triggerStrikeHandler = function(reason) {
                    // eslint-disable-next-line no-console
                    console.log('[PROCTORING][STRIKE] triggerStrikeHandler chamado');
                    // eslint-disable-next-line no-console
                    console.log('[PROCTORING][STRIKE] Gerando strike | Motivo:', reason);
                    takepicture(1, reason || 'facial_anomaly');
                };

                // Verificar se o contexto é seguro (HTTPS ou localhost).
                // getUserMedia só funciona em secure contexts — em HTTP puro, mediaDevices é undefined.
                if (!window.isSecureContext) {
                    // eslint-disable-next-line no-console
                    console.warn('[PROCTORING] Contexto inseguro (HTTP sem localhost): ' +
                        'getUserMedia indisponível. A câmera requer HTTPS.');
                    hideButtons();
                    failAttemptInterface(props);
                    return true;
                }

                navigator.mediaDevices.getUserMedia({video: true, audio: false})
                    // eslint-disable-next-line promise/always-return
                    .then(function(stream) {
                        if (video) {
                            video.srcObject = stream;
                            var playPromise = video.play();
                            if (playPromise !== undefined) {
                                playPromise.catch(function(err) {
                                    // eslint-disable-next-line no-console
                                    console.warn('[PROCTORING] Erro ao reproduzir stream do vídeo:', err);
                                    // Fallback: tentar reproduzir após interação do usuário
                                    video.addEventListener('click', function() {
                                        video.play();
                                    }, {once: true});
                                });
                            }
                            isCameraAllowed = true;
                        }
                    })
                    .catch(function(err) {
                        console.warn('Falha ao obter stream da câmera:', err);
                        hideButtons();
                        failAttemptInterface(props);
                    });

                if (video) {
                    video.addEventListener('canplay', function() {
                        if (!streaming) {
                            height = video.videoHeight / (video.videoWidth / width);
                            // Firefox currently has a bug where the height can't be read from.
                            // The video, so we will make assumptions if this happens.
                            if (isNaN(height)) {
                                height = width / (4 / 3);
                            }
                            video.setAttribute('width', width);
                            video.setAttribute('height', height);
                            canvas.setAttribute('width', width);
                            canvas.setAttribute('height', height);
                            streaming = true;
                            unlockAttemptInterface();
                        }
                    }, false);

                    // Allow manual click picture.
                    video.addEventListener('click', async function(ev) {
                        await takepicture(0, 'manual_click');
                        ev.preventDefault();
                    }, false);
                    // Automatic timer disabled in favor of event-driven strikes.
                    // setTimeout(takepicture, firstcalldelay);
                    // setInterval(takepicture, takepicturedelay);
                } else {
                    hideButtons();
                    failAttemptInterface(props);
                }

                return true;
            },
            async init(props) {
                let height = 0; // This will be computed based on the input stream.
                let streaming = false;
                let video = null;
                let canvas = null;
                let photo = null;
                let data = null;
                const width = props.image_width;

                /**
                 * Startup
                 */
                async function startup() {
                    video = document.getElementById('video');
                    canvas = document.getElementById('canvas');
                    photo = document.getElementById('photo');

                    if (video) {
                        try {
                            const stream = await navigator.mediaDevices.getUserMedia({video: true, audio: false});
                            video.srcObject = stream;
                            video.play();
                            isCameraAllowed = true;

                            // If there is no face validation button, reveal the checkbox directly.
                            if (!document.getElementById('fcvalidate') && documentCaptureIsComplete()) {
                                $('#form_activate').css('visibility', 'visible');
                            }

                            // Re-check: if checkbox is already checked, enable submit.
                            if ($('#id_proctoring').is(':checked') && documentCaptureIsComplete()) {
                                $('#id_submitbutton').prop('disabled', false);
                            }
                        } catch (e) {
                            if (props.allowcamerawarning) {
                                Notification.addNotification({
                                    message: props.allowcamerawarning,
                                    type: 'warning'
                                });
                            }
                            hideButtons();
                        }

                        video.addEventListener('canplay', function() {
                            if (!streaming) {
                                height = video.videoHeight / (video.videoWidth / width);
                                // Firefox currently has a bug where the height can't be read from.
                                // The video, so we will make assumptions if this happens.
                                if (isNaN(height)) {
                                    height = width / (4 / 3);
                                }
                                video.setAttribute('width', width);
                                video.setAttribute('height', height);
                                canvas.setAttribute('width', width);
                                canvas.setAttribute('height', height);
                                streaming = true;
                            }
                        }, false);

                        // Allow to click picture.
                        video.addEventListener('click', async function(ev) {
                            await takepicture();
                            ev.preventDefault();
                        }, false);
                    } else {
                        hideButtons();
                    }
                }

                /**
                 * Clearphoto
                 */
                function clearphoto() {
                    if (isCameraAllowed) {
                        var context = canvas.getContext('2d');
                        context.fillStyle = "#AAA";
                        context.fillRect(0, 0, canvas.width, canvas.height);

                        data = canvas.toDataURL('image/png');
                        photo.setAttribute('src', data);
                    } else {
                        hideButtons();
                    }
                }

                /**
                 * Takepicture
                 */
                async function takepicture(isStrike = 0, strikeReason = '') {

                    const strings = await loadStrings();

                    var context = canvas.getContext('2d');
                    if (width && height) {
                        $(document).trigger("screenshoottaken");
                        canvas.width = width;
                        canvas.height = height;
                        context.drawImage(video, 0, 0, width, height);
                        data = canvas.toDataURL('image/png');
                        photo.setAttribute('src', data);

                        var wsfunction = 'quizaccess_proctoring_send_camshot';
                        var params = {
                            'courseid': props.courseid,
                            'screenshotid': props.id,
                            'quizid': props.quizid,
                            'webcampicture': data,
                            'imagetype': 1,
                            'parenttype': 'camshot_image',
                            'faceimage': data,
                            'facefound': isStrike ? 0 : 1,
                            'is_strike': isStrike,
                            'strike_reason': strikeReason,
                        };

                        var request = {
                            methodname: wsfunction,
                            args: params
                        };

                        Ajax.call([request])[0].done(async function(res) {
                            if (res.warnings.length >= 1) {
                                Notification.addNotification({
                                    message: strings.wrongduringtakingscreenshot,
                                    type: 'error'
                                });
                            }
                        }).fail(Notification.exception);

                    } else {
                        clearphoto();
                    }
                }

                await startup();

                return data;
            }
        };
    });
