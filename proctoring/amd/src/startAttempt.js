define(['jquery', 'core/ajax', 'core/notification', 'core/str', 'quizaccess_proctoring/preflight_check'],
    function($, Ajax, Notification, Str, preflightCheck) {
        const loadStrings = async function() {
            const stringkeys = [
                {key: 'facematched', component: 'quizaccess_proctoring'},
                {key: 'photonotuploaded', component: 'quizaccess_proctoring'},
                {key: 'invalidapi', component: 'quizaccess_proctoring'},
                {key: 'facenotmatched', component: 'quizaccess_proctoring'},
                {key: 'wrong_during_taking_image', component: 'quizaccess_proctoring'},
                {key: 'documentcapturecameraunavailable', component: 'quizaccess_proctoring'},
                {key: 'documentcaptureerror', component: 'quizaccess_proctoring'},
                {key: 'documentcapturestored', component: 'quizaccess_proctoring'},
                {key: 'documentcaptureagain', component: 'quizaccess_proctoring'},
                {key: 'documentcapturecapturing', component: 'quizaccess_proctoring'},
            ];
            try {
                const strings = await Str.get_strings(stringkeys);
                return {
                    facematched: strings[0],
                    photonotuploaded: strings[1],
                    invalidapi: strings[2],
                    facenotmatched: strings[3],
                    wrongduringtakingimage: strings[4],
                    documentcapturecameraunavailable: strings[5],
                    documentcaptureerror: strings[6],
                    documentcapturestored: strings[7],
                    documentcaptureagain: strings[8],
                    documentcapturecapturing: strings[9],
                };
            } catch (error) {
                Notification.exception(error);
                return {};
            }
        };

        return {
            setup: async function(props) {
                const consent = document.getElementById('id_proctoring');
                const form = consent?.closest('form');
                const submit = form?.querySelector('#id_submitbutton, [name="submitbutton"]');
                if (!form || !submit) {
                    return;
                }
                const documentCaptureRequired = Number(props.documentcaptureenabled) === 1;
                const facialValidationRequired = document.getElementById('fcvalidate') !== null;
                let documentCaptureCompleted = false;
                let facialValidationCompleted = !facialValidationRequired;
                let preflightReady = false;

                const canStart = () => preflightReady && consent.checked &&
                    (!documentCaptureRequired || documentCaptureCompleted) && facialValidationCompleted;
                const updateSubmit = () => {
                    submit.disabled = !canStart();
                };
                consent.addEventListener('change', updateSubmit);
                form.addEventListener('submit', event => {
                    if (!canStart()) {
                        event.preventDefault();
                        event.stopImmediatePropagation();
                    }
                }, true);
                updateSubmit();

                preflightCheck.setup(props.preflight, ready => {
                    preflightReady = ready;
                    updateSubmit();
                    if (ready && documentCaptureRequired) {
                        $('#document-capture-step').show();
                    }
                });

                const strings = documentCaptureRequired || facialValidationRequired ? await loadStrings() : {};

                const setupDocumentCapture = () => {
                    if (!documentCaptureRequired) {
                        return;
                    }

                    $('#document-capture-button').on('click', function() {
                        const currentVideo = document.getElementById('video');
                        const canvas = document.getElementById('canvas');
                        const preview = document.getElementById('document-capture-preview');
                        const status = document.getElementById('document-capture-status');
                        const spinner = document.getElementById('document-capture-spinner');

                        if (!currentVideo || currentVideo.readyState < HTMLMediaElement.HAVE_CURRENT_DATA ||
                                !currentVideo.srcObject?.active) {
                            Notification.addNotification({
                                message: strings.documentcapturecameraunavailable,
                                type: 'error'
                            });
                            return;
                        }

                        const imagewidth = props.imagewidth || 640;
                        canvas.width = imagewidth;
                        canvas.height = imagewidth / (4 / 3);
                        canvas.getContext('2d').drawImage(currentVideo, 0, 0, canvas.width, canvas.height);
                        const data = canvas.toDataURL('image/png');

                        preview.src = data;
                        preview.style.display = 'block';
                        status.textContent = strings.documentcapturecapturing;
                        spinner.style.display = 'inline-block';
                        $('#document-capture-button').prop('disabled', true);

                        const request = {
                            methodname: 'quizaccess_proctoring_send_document_capture',
                            args: {
                                courseid: props.courseid,
                                cmid: props.cmid,
                                attemptid: props.attemptid || 0,
                                documentpicture: data,
                            }
                        };

                        Ajax.call([request])[0].done(function(res) {
                            spinner.style.display = 'none';
                            $('#document-capture-button').prop('disabled', false)
                                .text(strings.documentcaptureagain);
                            if (res.warnings.length) {
                                status.textContent = strings.documentcaptureerror;
                                return;
                            }
                            documentCaptureCompleted = true;
                            document.getElementById('documentcapturecomplete').value = '1';
                            document.getElementById('documentcapturerequired').dataset.complete = '1';
                            status.textContent = strings.documentcapturestored;
                            updateSubmit();
                        }).fail(function(error) {
                            spinner.style.display = 'none';
                            $('#document-capture-button').prop('disabled', false);
                            status.textContent = strings.documentcaptureerror;
                            Notification.exception(error);
                        });
                    });
                };

                setupDocumentCapture();

                $('#fcvalidate').append('<img id="validate-cropimg" style="display: none;" src="" alt=""/>');
                $("#fcvalidate").click(async function(event) {

                    event.preventDefault();
                    const photo = document.getElementById('photo');
                    const canvas = document.getElementById('canvas');
                    const currentVideo = document.getElementById('video');
                    const context = canvas.getContext('2d');

                    const imagewidth = props.imagewidth || 320;
                    canvas.width = imagewidth;
                    canvas.height = imagewidth / (4 / 3);

                    if (!currentVideo || currentVideo.readyState < 2 || !currentVideo.srcObject?.active) {
                        return;
                    }
                    context.drawImage(currentVideo, 0, 0, canvas.width, canvas.height);
                    var data = canvas.toDataURL('image/png');
                    if (photo) {
                        photo.setAttribute('src', data);
                    }

                    const courseid = document.getElementById('courseidval').value;
                    const cmid = document.getElementById('cmidval').value;
                    const profileimage = document.getElementById('profileimage').value;

                    const wsfunction = 'quizaccess_proctoring_validate_face';
                    const params = {
                        'courseid': courseid,
                        'cmid': cmid,
                        'profileimage': profileimage,
                        'webcampicture': data,
                        'parenttype': 'camshot_image',
                        'faceimage': data,
                        'facefound': 1,
                    };

                    const request = {
                        methodname: wsfunction,
                        args: params
                    };

                    const spinner = document.getElementById('loading_spinner');
                    if (spinner) {
                        spinner.style.display = 'block';
                    }

                    Ajax.call([request])[0].done(function(res) {
                        if (spinner) {
                            spinner.style.display = 'none';
                        }
                        if (res.warnings.length < 1) {
                            var status = res.status;
                            if (status === 'success') {
                                $("#video").css("border", "10px solid green");
                                $("#face_validation_result").html(`<span style="color: green">${strings.facematched}</span>`);
                                const fcvalidate = document.getElementById("fcvalidate");
                                if (fcvalidate) {
                                    fcvalidate.style.display = "none";
                                }
                                facialValidationCompleted = true;
                                updateSubmit();
                            } else if (status === 'photonotuploaded') {
                                $("#video").css("border", "10px solid red");
                                $("#face_validation_result").html(`<span style="color: red">${strings.photonotuploaded}</span>`);
                            } else if (status === 'invalidApi') {
                                $("#video").css("border", "10px solid red");
                                $("#face_validation_result").html(`<span style="color: red">${strings.invalidapi}</span>`);
                            } else {
                                $("#video").css("border", "10px solid red");
                                $("#face_validation_result").html(`<span style="color: red">${strings.facenotmatched}</span>`);
                            }
                        } else {
                            Notification.addNotification({
                                message: strings.wrongduringtakingimage,
                                type: 'error'
                            });
                        }
                    }).fail(Notification.exception);

                });

                return true;
            }
        };
    });
