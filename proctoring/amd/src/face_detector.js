define([], function() {
    'use strict';

    const scripts = new Map();

    function load(base) {
        if (!scripts.has(base)) {
            const pending = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                const timer = window.setTimeout(() => finish(false), 30000);
                function finish(ok) {
                    window.clearTimeout(timer);
                    script.onload = null;
                    script.onerror = null;
                    if (ok && window.FaceDetection) {
                        resolve();
                    } else {
                        script.remove();
                        reject(new Error('MediaPipe script unavailable.'));
                    }
                }
                script.src = base + 'face_detection.js';
                script.onload = () => finish(true);
                script.onerror = () => finish(false);
                document.head.appendChild(script);
            }).catch(error => {
                scripts.delete(base);
                throw error;
            });
            scripts.set(base, pending);
        }
        return scripts.get(base);
    }

    async function create(base) {
        await load(base);
        const detector = new window.FaceDetection({locateFile: file => base + file});
        detector.setOptions({model: 'full', selfieMode: true, minDetectionConfidence: 0.7});
        let pending;
        let broken = false;
        detector.onResults(results => {
            if (pending) {
                pending(results.detections || []);
            }
        });

        const read = video => new Promise((resolve, reject) => {
            if (pending || broken) {
                reject(new Error('MediaPipe is unavailable for this frame.'));
                return;
            }
            const finish = (error, detections) => {
                if (pending !== complete) {
                    return;
                }
                pending = null;
                window.clearTimeout(timer);
                if (error) {
                    broken = true;
                    reject(error);
                } else {
                    resolve(detections);
                }
            };
            let output;
            let sent = false;
            const complete = detections => {
                output = detections;
                if (sent) {
                    finish(null, output);
                }
            };
            const timer = window.setTimeout(() => finish(new Error('MediaPipe inference timed out.')), 6000);
            pending = complete;
            Promise.resolve().then(() => detector.send({image: video})).then(() => {
                sent = true;
                if (output) {
                    finish(null, output);
                }
            }).catch(error => finish(error));
        });

        const shutdown = () => Promise.resolve().then(() => detector.close()).catch(() => {});
        const initialize = detector.initialize();
        let initTimer;
        try {
            await Promise.race([
                initialize,
                new Promise((resolve, reject) => {
                    initTimer = window.setTimeout(() => reject(new Error('MediaPipe initialization timed out.')), 45000);
                }),
            ]);
        } catch (error) {
            // Release the instance after a slow initialization has settled.
            initialize.then(shutdown, shutdown);
            throw error;
        } finally {
            window.clearTimeout(initTimer);
        }
        return {read, close: shutdown};
    }

    function assess(detections, yawThreshold) {
        if (detections.length !== 1) {
            return {reason: detections.length ? 'pessoas_multiplas' : 'aluno_ausente', direction: ''};
        }
        const landmarks = detections[0].landmarks || [];
        if (landmarks.length >= 3) {
            const [right, left, nose] = landmarks;
            const distance = Math.abs(right.x - left.x);
            const yaw = distance > 0.01 ? (nose.x - (right.x + left.x) / 2) / distance : 0;
            if (Math.abs(yaw) > yawThreshold) {
                return {reason: 'rosto_virado', direction: yaw < 0 ? 'ESQUERDA' : 'DIREITA'};
            }
        }
        return {reason: '', direction: ''};
    }

    function lightMeter() {
        const canvas = document.createElement('canvas');
        canvas.width = 64;
        canvas.height = 48;
        const context = canvas.getContext('2d', {willReadFrequently: true});
        return video => {
            context.drawImage(video, 0, 0, 64, 48);
            const rgba = context.getImageData(0, 0, 64, 48).data;
            let sum = 0;
            for (let i = 0; i < rgba.length; i += 4) {
                sum += rgba[i] + rgba[i + 1] + rgba[i + 2];
            }
            return sum / (64 * 48 * 3);
        };
    }

    return {create, assess, lightMeter};
});
