/**
 * Controls the pre-exam instructions modal shown outside Safe Exam Browser.
 *
 * @module quizaccess_proctoring/manualInstructions
 */
define([], function() {
    const getFocusableElements = function(container) {
        return Array.from(container.querySelectorAll(
            'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])'
        ));
    };

    return {
        init: function() {
            const modal = document.getElementById('proctoring-manual');
            const continueButton = document.getElementById('proctoring-manual-continue');

            if (!modal || !continueButton) {
                return;
            }

            const focusable = getFocusableElements(modal);
            const manualLink = modal.querySelector('.proctoring-manual__link');
            modal.hidden = false;
            document.body.classList.add('proctoring-manual-is-open');

            if (manualLink) {
                manualLink.focus();
            } else {
                continueButton.focus();
            }

            const keepFocusInModal = function(event) {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    return;
                }

                if (event.key !== 'Tab' || !focusable.length) {
                    return;
                }

                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            };

            document.addEventListener('keydown', keepFocusInModal);
            continueButton.addEventListener('click', function() {
                document.removeEventListener('keydown', keepFocusInModal);
                modal.hidden = true;
                document.body.classList.remove('proctoring-manual-is-open');

                const startControl = document.querySelector(
                    '.quizstartbutton a, .quizstartbutton button, .quizstartbutton input[type="submit"]'
                );
                if (startControl) {
                    startControl.focus();
                }
            });
        }
    };
});
