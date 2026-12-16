// This file is part of Moodle - http://moodle.org/
// Original session heartbeat copyright 2026 UFMT; navigation controls added for Moodle Security.
define('quizaccess_sebsession/heartbeat', ['core/config'], function(Config) {
    'use strict';
    return {init: function(options) {
        let stopped = false;
        let pending = false;
        let transitioning = false;
        const body = () => new URLSearchParams({attempt: String(options.attemptid), sesskey: Config.sesskey, lease: options.pagelease});
        const showClosed = () => {
            if (stopped || transitioning) { return; }
            stopped = true;
            window.location.replace(options.redirecturl);
        };
        const ping = async() => {
            if (stopped || pending || transitioning) { return; }
            pending = true;
            try {
                const response = await fetch(options.endpoint, {method: 'POST', credentials: 'same-origin', body: body()});
                const result = await response.json();
                if (!result.ok) { showClosed(); }
            } catch (error) { /* The server expires a lost heartbeat. */ }
            finally { pending = false; }
        };
        const forms = Array.from(document.forms).filter(form => {
            try { return new URL(form.action, location.href).pathname.endsWith('/mod/quiz/processattempt.php'); }
            catch (error) { return false; }
        });
        forms.forEach(form => {
            let input = form.querySelector('input[name="sebpage"]');
            if (!input) { input = document.createElement('input'); input.type = 'hidden'; input.name = 'sebpage'; form.appendChild(input); }
            input.value = options.pagelease;
            form.addEventListener('submit', () => { transitioning = true; }, true);
        });
        document.addEventListener('click', async event => {
            const anchor = event.target.closest('a[href]');
            if (!anchor) { return; }
            let target;
            try { target = new URL(anchor.href, location.href); } catch (error) { return; }
            const page = target.pathname.endsWith('/mod/quiz/attempt.php') ? 'attempt' :
                (target.pathname.endsWith('/mod/quiz/summary.php') ? 'summary' : null);
            if (target.origin !== location.origin || !page || Number(target.searchParams.get('attempt')) !== Number(options.attemptid)) { return; }
            event.preventDefault(); event.stopImmediatePropagation();
            const current = new URL(location.href);
            current.searchParams.delete('sebnav'); target.searchParams.delete('sebnav');
            if (target.hash && current.pathname === target.pathname && current.search === target.search) {
                const element = document.getElementById(decodeURIComponent(target.hash.substring(1)));
                if (element) { element.scrollIntoView(); }
                return;
            }
            if (transitioning) { return; }
            transitioning = true;
            const data = body(); data.set('page', page);
            try {
                const response = await fetch(options.navigationurl, {method: 'POST', credentials: 'same-origin', body: data});
                if (!response.ok) { throw new Error('Navigation denied'); }
                const result = await response.json();
                target.searchParams.set('sebnav', result.nonce);
                location.assign(target.href);
            } catch (error) { transitioning = false; showClosed(); }
        }, true);
        window.addEventListener('pagehide', () => {
            if (!transitioning && !stopped) { navigator.sendBeacon(options.exiturl, body()); }
        });
        window.addEventListener('pageshow', event => {
            if (event.persisted) {
                navigator.sendBeacon(options.exiturl, body());
                document.documentElement.style.visibility = 'hidden';
                location.replace(options.redirecturl);
            }
        });
        ping(); window.setInterval(ping, options.interval);
    }};
});
