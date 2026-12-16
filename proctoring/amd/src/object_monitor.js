define(['core/ajax', 'quizaccess_proctoring/object_detector'], function(Ajax, objectDetector) {
    'use strict';

    const SAMPLE_INTERVAL_MS = 4000;
    const WINDOW_SIZE = 3;
    const MIN_BOX_OVERLAP = 0.20;
    const MAX_EVIDENCE_SIDE = 1280;
    const MAX_EVIDENCE_LENGTH = 1400000;

    function storedClasses(storageKey, value) {
        try {
            if (value) {
                window.sessionStorage.setItem(storageKey, JSON.stringify(value));
                return value;
            }
            const saved = JSON.parse(window.sessionStorage.getItem(storageKey));
            return Array.isArray(saved) ? saved : [];
        } catch (error) {
            // Storage can be disabled in a managed browser.
            return [];
        }
    }

    function sampleTime(key, value) {
        try {
            if (value !== undefined) {
                window.sessionStorage.setItem(key, String(value));
                return value;
            }
            return Number(window.sessionStorage.getItem(key)) || 0;
        } catch (error) {
            return value || 0;
        }
    }

    function overlap(first, second) {
        const width = Math.max(0, Math.min(first.x + first.width, second.x + second.width) - Math.max(first.x, second.x));
        const height = Math.max(0, Math.min(first.y + first.height, second.y + second.height) - Math.max(first.y, second.y));
        const intersection = width * height;
        return intersection / (first.width * first.height + second.width * second.height - intersection);
    }

    const record = (args, saved, failed, retries = 2) => {
        Ajax.call([{methodname: 'quizaccess_proctoring_record_object_strike', args}])[0].then(saved, error => {
            if (retries > 0 && (!error || !error.errorcode || error.errorcode === 'locktimeout')) {
                window.setTimeout(() => record(args, saved, failed, retries - 1), (3 - retries) * 1000);
            } else {
                failed();
                console.error('[PROCTORING] Object strike could not be recorded.', error);
            }
        });
    };

    function init(attemptId, options, panel) {
        const status = document.createElement('div');
        status.setAttribute('role', 'status');
        status.className = 'small mt-2';
        status.textContent = options.loading;
        panel.appendChild(status);
        const evidence = document.createElement('canvas');
        const context = evidence.getContext('2d');
        const classes = Object.keys(options.thresholds).filter(name => options.thresholds[name] > 0);
        const storageKey = 'quizaccess_proctoring.objects.' + attemptId;
        const previous = storedClasses(storageKey);
        const sampleKey = storageKey + '.sample';
        let lastSample = sampleTime(sampleKey);
        const state = new Map(classes.map(name => [name, {box: null, matches: 0, active: previous.includes(name), misses: 0}]));
        const alerts = new Map();
        let detector;
        let timer;
        let stopped = false;

        function stop() {
            stopped = true;
            window.clearTimeout(timer);
            if (detector) {
                detector.close();
            }
            window.removeEventListener('pagehide', onPageHide);
        }

        function onPageHide(event) {
            if (!event.persisted) {
                stop();
            }
        }

        function unavailable(error) {
            stop();
            status.textContent = options.unavailable;
            console.warn('[PROCTORING] Object detection unavailable.', error);
        }

        function scheduleSample() {
            const elapsed = Math.max(0, Date.now() - lastSample);
            timer = window.setTimeout(sample, Math.max(0, SAMPLE_INTERVAL_MS - elapsed));
        }

        async function sample() {
            const video = document.getElementById('proctoring-monitor-video');
            if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight ||
                    !video.srcObject || !video.srcObject.active) {
                timer = window.setTimeout(sample, 150);
                return;
            }
            const scale = Math.min(1, MAX_EVIDENCE_SIDE / Math.max(video.videoWidth, video.videoHeight));
            try {
                evidence.width = Math.max(1, Math.round(video.videoWidth * scale));
                evidence.height = Math.max(1, Math.round(video.videoHeight * scale));
                context.drawImage(video, 0, 0, evidence.width, evidence.height);
                lastSample = sampleTime(sampleKey, Date.now());
                const detections = await detector.read(evidence, options.thresholds);
                if (!stopped) {
                    processDetections(detections);
                    scheduleSample();
                }
            } catch (error) {
                if (!stopped) {
                    unavailable(error);
                }
            }
        }

        function processDetections(detections) {
            let picture;
            let changed = false;
            for (const name of classes) {
                const current = state.get(name);
                const detection = detections[name];
                if (current.active) {
                    current.misses = detection ? 0 : current.misses + 1;
                    if (current.misses >= WINDOW_SIZE) {
                        current.active = false;
                        current.box = null;
                        current.matches = 0;
                        changed = true;
                    }
                    continue;
                }

                if (!detection) {
                    current.box = null;
                    current.matches = 0;
                    continue;
                }
                const compatible = current.box && overlap(current.box, detection.box) >= MIN_BOX_OVERLAP;
                current.matches = compatible ? current.matches + 1 : 1;
                current.box = detection.box;
                if (current.matches < WINDOW_SIZE) {
                    continue;
                }

                // The canvas is still the source of the exact bitmap sent to the worker.
                if (!picture) {
                    picture = evidence.toDataURL('image/jpeg', 0.85);
                    if (picture.length > MAX_EVIDENCE_LENGTH) {
                        picture = evidence.toDataURL('image/jpeg', 0.65);
                    }
                }
                let alert = alerts.get(name);
                if (!alert) {
                    alert = document.createElement('div');
                    alert.setAttribute('role', 'alert');
                    alert.className = 'alert alert-warning p-1 mb-1';
                    panel.appendChild(alert);
                    alerts.set(name, alert);
                }
                alert.textContent = options.detected[name];
                record({
                    cmid: options.cmid,
                    attemptid: attemptId,
                    eventid: window.crypto.randomUUID(),
                    objectclass: name,
                    confidence: detection.confidence,
                    box: detection.box,
                    picture,
                }, () => {
                    alert.textContent = options.detected[name] + ' ' + options.recorded;
                }, () => {
                    alert.textContent = options.detected[name] + ' ' + options.recordfailed;
                });
                current.active = true;
                current.misses = 0;
                changed = true;
            }
            if (changed) {
                storedClasses(storageKey, classes.filter(name => state.get(name).active));
            }
        }

        try {
            detector = objectDetector.create(options.workerUrl);
            window.addEventListener('pagehide', onPageHide);
            detector.ready.then(() => {
                if (!stopped) {
                    status.textContent = options.ready;
                    scheduleSample();
                }
            }).catch(error => {
                if (!stopped) {
                    unavailable(error);
                }
            });
        } catch (error) {
            unavailable(error);
        }

        return stop;
    }

    return {init};
});
