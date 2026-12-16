// This file is part of Moodle - http://moodle.org/

/**
 * Move the SEB launcher after the instructions and before any past attempts.
 * Inside SEB it exposes a direct start button instead of relaunching SEB.
 *
 * @module     local_exam_seb/quiz_launcher
 * @copyright  2026 SAV
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('local_exam_seb/quiz_launcher', ['core/config'], function (Config) {
    'use strict';

    function setupVerification(card, checkStatusUrl) {
        var verifyButton = card.querySelector('[data-action="seb-verify"]');
        if (!verifyButton) {
            return;
        }

        verifyButton.addEventListener('click', function () {
            var modal = card.querySelector('[data-region="seb-verification-modal"]');
            if (modal && typeof modal.showModal === 'function') {
                modal.showModal();
            }
            var verifyUrl = verifyButton.dataset.verifyurl;
            if (checkStatusUrl) {
                var poller = setInterval(function () {
                    fetch(checkStatusUrl, {credentials: 'same-origin'})
                        .then(function (response) { return response.json(); })
                        .then(function (data) {
                            if (data && data.valid) {
                                clearInterval(poller);
                                window.location.reload();
                            }
                        })
                        .catch(function () {});
                }, 3000);
            }
            if (verifyUrl) {
                window.location.href = verifyUrl;
            }
        });
    }

    function startExamInsideSeb(card) {
        var nativeForm = document.querySelector('form[action*="/mod/quiz/startattempt.php"]');
        if (nativeForm) {
            if (typeof nativeForm.requestSubmit === 'function') {
                nativeForm.requestSubmit();
            } else {
                nativeForm.submit();
            }
            return;
        }

        var startUrl = card.dataset.startattempturl;
        var cmid = card.dataset.cmid;
        if (!startUrl || !cmid || !Config.sesskey) {
            return;
        }
        var form = document.createElement('form');
        form.method = 'post';
        form.action = startUrl;
        [['cmid', cmid], ['sesskey', Config.sesskey]].forEach(function (field) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = field[0];
            input.value = field[1];
            form.appendChild(input);
        });
        document.body.appendChild(form);
        form.submit();
    }

    return {
        /**
         * @param {string} cardId - ID of the injected launcher card element.
         * @param {string} checkStatusUrl - Validation status endpoint.
         */
        init: function (cardId, checkStatusUrl) {
            var moveCard = function () {
                var card = document.getElementById(cardId);
                if (!card) {
                    return;
                }

                // Avoid relaunching SEB. A visible direct button starts the attempt
                // through Moodle's normal startattempt endpoint.
                if (window.SafeExamBrowser || (navigator.userAgent && navigator.userAgent.indexOf('SEB/') !== -1)) {
                    var externalLaunch = card.querySelector('[data-region="seb-external-launch"]');
                    var startButton = card.querySelector('[data-action="seb-start-exam"]');
                    if (externalLaunch) {
                        externalLaunch.classList.add('d-none');
                    }
                    if (startButton) {
                        startButton.classList.remove('d-none');
                        startButton.addEventListener('click', function () {
                            startExamInsideSeb(card);
                        });
                    }
                    return;
                }

                var target =
                    document.querySelector('#region-main [role="main"]') ||
                    document.querySelector('#region-main');

                if (target) {
                    var modernAttemptList = target.querySelector(
                        'ul.list-unstyled.row.row-cols-1.row-cols-md-2.g-0'
                    );
                    var legacyAttemptTable = target.querySelector('.quizattemptsummary');
                    var attemptsElement = modernAttemptList || legacyAttemptTable;
                    var attemptsHeading =
                        attemptsElement &&
                        attemptsElement.previousElementSibling &&
                        attemptsElement.previousElementSibling.matches('h3')
                            ? attemptsElement.previousElementSibling
                            : attemptsElement;

                    if (attemptsHeading) {
                        attemptsHeading.before(card);
                    } else {
                        target.appendChild(card);
                    }
                }

                setupVerification(card, checkStatusUrl);
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', moveCard, {once: true});
            } else {
                moveCard();
            }
        }
    };
});
