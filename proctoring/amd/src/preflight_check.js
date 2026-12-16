define(['quizaccess_proctoring/face_detector', 'quizaccess_proctoring/object_detector'], function(faceDetector, objectDetector) {
    'use strict';

    const delay = ms => new Promise(resolve => window.setTimeout(resolve, ms));

    async function probe(url, method, offset) {
        await delay(offset);
        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), 2500);
        const start = performance.now();
        try {
            const response = await fetch(url, {method, cache: 'no-store', redirect: 'error', signal: controller.signal});
            if (!response.ok || !response.headers.get('content-type')?.startsWith('application/octet-stream')) {
                return null;
            }
            const headers = performance.now() - start;
            if (method === 'HEAD') {
                return {headers};
            }
            const bytes = (await response.arrayBuffer()).byteLength;
            return bytes === 131072 ? {headers, mbps: bytes * 8 / Math.max(1, performance.now() - start) / 1000} : null;
        } catch (error) {
            return null;
        } finally {
            window.clearTimeout(timer);
        }
    }

    async function networkStatus(url) {
        const probes = await Promise.all([probe(url, 'HEAD', 0), probe(url, 'GET', 150), probe(url, 'HEAD', 300)]);
        const times = probes.filter(Boolean).map(item => item.headers);
        if (!times.length) {
            return 'offline';
        }
        if (times.length !== probes.length || Math.max(...times) - Math.min(...times) >= 450) {
            return 'unstable';
        }
        const median = times.sort((a, b) => a - b)[1];
        return median >= 750 || probes[1].mbps < 1 ? 'slow' : 'online';
    }

    async function startVideo(video, onEnded) {
        if (!video.srcObject || !video.srcObject.active) {
            const stream = await navigator.mediaDevices.getUserMedia({video: true, audio: false});
            for (const track of stream.getVideoTracks()) {
                track.addEventListener('ended', onEnded, {once: true});
            }
            video.srcObject = stream;
        }
        await video.play();
        if (video.readyState < 2 || !video.videoWidth) {
            throw new Error('Webcam did not provide a frame.');
        }
    }

    function setup(options, onReady) {
        const video = document.getElementById('video');
        const panel = document.getElementById('proctoring-preflight');
        const retry = panel.querySelector('[data-action="retry"]');
        const statusNodes = new Map(Array.from(panel.querySelectorAll('[data-check]'), node => [node.dataset.check, node]));
        let cameraReady = false;
        let environmentReady = false;
        let networkReady = false;
        let face;
        let objects;
        let warmed = false;
        let running = false;
        let closed = false;

        const update = () => {
            if (!closed) {
                onReady(cameraReady && environmentReady && networkReady);
            }
        };
        const show = (row, message, state = 'pending') => {
            const node = statusNodes.get(row);
            node.textContent = options.messages[message];
            node.dataset.state = state;
        };
        const cameraEnded = () => {
            cameraReady = false;
            show('camera', 'camera_error', 'error');
            update();
        };
        const resetModels = () => {
            if (face) {
                face.close();
                face = null;
            }
            if (objects) {
                objects.close();
                objects = null;
            }
            warmed = false;
        };

        async function prepareModels() {
            // Start download and compilation before the candidate grants webcam permission.
            const prepareFace = face ? Promise.resolve() : faceDetector.create(options.faceUrl).then(instance => {
                if (closed) {
                    instance.close();
                } else {
                    face = instance;
                }
            });
            const prepareObjects = Promise.resolve().then(() => {
                if (!objects && options.objects && !closed) {
                    objects = objectDetector.create(options.objects.workerUrl);
                }
                return objects?.ready;
            });
            const results = await Promise.allSettled([prepareFace, prepareObjects]);
            const failed = results.find(result => result.status === 'rejected');
            if (failed) {
                throw failed.reason;
            }
        }

        async function checkScene(camera, models) {
            try {
                await models;
                if (closed) {
                    return;
                }
                show('ai', 'ai_ready', 'ok');
                if (!cameraReady) {
                    await camera;
                }
                if (closed || !cameraReady) {
                    return;
                }
                // The first frame warms up both engines and is excluded from calibration.
                const canvas = document.createElement('canvas');
                const context = canvas.getContext('2d');
                const brightness = faceDetector.lightMeter();
                const sample = async() => {
                    const scale = Math.min(1, 640 / Math.max(video.videoWidth, video.videoHeight));
                    canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
                    canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
                    context.drawImage(video, 0, 0, canvas.width, canvas.height);
                    const [faces, items] = await Promise.all([
                        face.read(canvas),
                        objects ? objects.read(canvas, options.objects.thresholds) : {},
                    ]);
                    return {light: brightness(canvas), face: faceDetector.assess(faces, options.yawThreshold), items};
                };
                if (!warmed) {
                    await sample();
                    warmed = true;
                }
                show('scene', 'scene_checking');
                const results = [];
                let nextSample = 0;
                for (let index = 0; index < 3 && !closed; index++) {
                    const wait = nextSample - performance.now();
                    if (wait > 0) {
                        await delay(wait);
                    }
                    if (closed || !cameraReady) {
                        return;
                    }
                    nextSample = performance.now() + 350;
                    results.push(await sample());
                    if (results.length === 2 && results.every(result =>
                        result.light >= 15 && !result.face.reason && Object.keys(result.items).length === 0)) {
                        // A third sample cannot change a clean majority.
                        break;
                    }
                }
                if (closed) {
                    return;
                }

                const facePassed = results.filter(result => result.light >= 15 && !result.face.reason).length >= 2;
                const detected = ['phone', 'book'].filter(name =>
                    results.filter(result => result.items[name]).length >= 2);
                if (detected.length) {
                    show('scene', detected.length > 1 ? 'scene_objects' : 'scene_' + detected[0], 'warning');
                } else if (!facePassed) {
                    show('scene', results.filter(result => result.light < 15).length >= 2 ?
                        'scene_dark' : 'scene_face', 'warning');
                } else {
                    environmentReady = true;
                    show('scene', 'scene_ready', 'ok');
                    update();
                }
            } catch (error) {
                if (!closed) {
                    resetModels();
                    show('ai', 'ai_error', 'error');
                    console.warn('[PROCTORING] Preflight AI unavailable.', error);
                }
            }
        }

        async function run() {
            if (running || closed) {
                return;
            }
            running = true;
            retry.disabled = true;
            cameraReady = environmentReady = networkReady = false;
            update();
            show('camera', 'camera_waiting');
            show('ai', 'ai_loading');
            show('scene', 'scene_waiting');
            show('network', 'network_checking');

            const camera = startVideo(video, cameraEnded).then(() => {
                if (closed) {
                    video.srcObject?.getTracks().forEach(track => track.stop());
                    return;
                }
                cameraReady = true;
                show('camera', 'camera_ready', 'ok');
                update();
            }).catch(() => cameraEnded());
            const models = prepareModels();
            const reportNetwork = result => {
                if (!closed) {
                    if (navigator.onLine === false) {
                        result = 'offline';
                    }
                    networkReady = result !== 'offline';
                    const state = result === 'online' ? 'ok' : result === 'offline' ? 'error' : 'warning';
                    show('network', 'network_' + result, state);
                    update();
                }
            };
            const network = networkStatus(options.probeUrl).then(async result => {
                reportNetwork(result);
                if (result !== 'online') {
                    // Confirm a poor result after the model downloads stop competing for bandwidth.
                    await models.catch(() => {});
                    if (!closed) {
                        reportNetwork(await networkStatus(options.probeUrl));
                    }
                }
            });
            try {
                await Promise.all([checkScene(camera, models), camera, network]);
            } finally {
                running = false;
                retry.disabled = false;
            }
        }

        const disconnect = () => {
            networkReady = false;
            show('network', 'network_offline', 'error');
            update();
        };
        retry.addEventListener('click', run);
        window.addEventListener('offline', disconnect);
        window.addEventListener('online', run);
        window.addEventListener('pagehide', event => {
            closed = !event.persisted;
            if (closed) {
                resetModels();
                video.srcObject?.getTracks().forEach(track => track.stop());
            }
        });
        run();
    }

    return {setup};
});
