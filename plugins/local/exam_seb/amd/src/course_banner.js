// This file is part of Moodle - http://moodle.org/

/**
 * Move the server-rendered SEB card to the beginning of the course content,
 * grey out every SEB-protected quiz activity when unvalidated, and handle
 * the 30-second verification timeout and feedback.
 *
 * @module     local_exam_seb/course_banner
 * @copyright  2026 SAV
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('local_exam_seb/course_banner', [], function () {
    'use strict';

    function lockSebActivities(sebCmids) {
        if (!Array.isArray(sebCmids)) {
            return;
        }
        sebCmids.forEach(function (cmid) {
            var el = document.getElementById('module-' + cmid);
            if (!el) {
                return;
            }

            el.classList.add('exam-seb-locked');

            // Block clicks on locked activities
            el.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
            }, true);

            // Add lock badge if not present
            if (!el.querySelector('.exam-seb-lock-badge')) {
                var badge = document.createElement('span');
                badge.className = 'exam-seb-lock-badge badge';
                badge.textContent = '🔒 Requer validação do SEB';
                el.appendChild(badge);
            }
        });
    }

    function setupVerificationTimeout(card, checkStatusUrl) {
        if (!card) {
            return;
        }

        var verifyBtns = card.querySelectorAll('[data-action="seb-verify"]');
        var feedback = card.querySelector('[data-region="seb-verify-feedback"]');
        var waiting = card.querySelector('[data-region="seb-verify-waiting"]');
        var timeoutAlert = card.querySelector('[data-region="seb-verify-timeout"]');
        var retryBtn = card.querySelector('[data-action="seb-verify-retry"]');

        if (!verifyBtns.length || !feedback) {
            return;
        }

        var timerId = null;
        var pollerId = null;

        var stopAll = function () {
            if (timerId) {
                clearTimeout(timerId);
                timerId = null;
            }
            if (pollerId) {
                clearInterval(pollerId);
                pollerId = null;
            }
        };

        var startWatcher = function () {
            stopAll();

            feedback.classList.remove('d-none');
            if (waiting) {
                waiting.classList.remove('d-none');
            }
            if (timeoutAlert) {
                timeoutAlert.classList.add('d-none');
            }

            // Poll every 3 seconds to check if SEB handshake finished and user is now validated.
            if (checkStatusUrl) {
                pollerId = setInterval(function () {
                    fetch(checkStatusUrl, { credentials: 'same-origin' })
                        .then(function (res) { return res.json(); })
                        .then(function (data) {
                            if (data && data.valid) {
                                stopAll();
                                window.location.reload();
                            }
                        })
                        .catch(function () {});
                }, 3000);
            }

            // 30 seconds timeout.
            timerId = setTimeout(function () {
                stopAll();
                if (waiting) {
                    waiting.classList.add('d-none');
                }
                if (timeoutAlert) {
                    timeoutAlert.classList.remove('d-none');
                }
            }, 30000);
        };

        verifyBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                startWatcher();
            });
        });

        if (retryBtn) {
            retryBtn.addEventListener('click', function (e) {
                e.preventDefault();
                startWatcher();
                var primaryBtn = card.querySelector('.local-exam-seb-verify-btn') || verifyBtns[0];
                if (primaryBtn && primaryBtn.href) {
                    window.location.href = primaryBtn.href;
                }
            });
        }
    }

    return {
        /**
         * @param {string}   cardId         - ID of the injected course card element.
         * @param {boolean}  isValid        - Whether the current user has an active 30-day pass.
         * @param {number[]} sebCmids       - cmids of every SEB-protected quiz in this course.
         * @param {string}   checkStatusUrl - URL to check validation status.
         */
        init: function (cardId, isValid, sebCmids, checkStatusUrl) {
            sebCmids = sebCmids || [];

            var moveAndApply = function () {
                var card = document.getElementById(cardId);
                if (card) {
                    var courseContent = document.querySelector('#region-main .course-content');
                    if (courseContent) {
                        courseContent.before(card);
                    } else {
                        var target =
                            document.querySelector('#region-main [role="main"]') ||
                            document.querySelector('#region-main');
                        if (target) {
                            target.prepend(card);
                        }
                    }
                    card.classList.remove('d-none');

                    setupVerificationTimeout(card, checkStatusUrl);
                }

                if (!isValid && sebCmids.length > 0) {
                    lockSebActivities(sebCmids);
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', moveAndApply, {once: true});
            } else {
                moveAndApply();
            }
        }
    };
});
