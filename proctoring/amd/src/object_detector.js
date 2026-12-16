define([], function() {
    'use strict';

    function create(url) {
        const worker = new window.Worker(url);
        let pending;
        let closed = false;
        const fail = error => {
            if (closed) {
                return;
            }
            closed = true;
            worker.terminate();
            if (pending) {
                pending.finish(error);
            }
        };
        const exchange = (message, response, timeout, transfer = []) => new Promise((resolve, reject) => {
            if (closed || pending) {
                reject(new Error('Object detector is unavailable.'));
                return;
            }
            const timer = window.setTimeout(() => fail(new Error('Object detector timed out.')), timeout);
            pending = {
                response,
                finish(error, result) {
                    window.clearTimeout(timer);
                    pending = null;
                    if (error) {
                        reject(error);
                    } else {
                        resolve(result);
                    }
                },
            };
            try {
                worker.postMessage(message, transfer);
            } catch (error) {
                fail(error);
            }
        });
        worker.onerror = event => fail(new Error(event.message));
        worker.onmessage = ({data}) => {
            if (data.type === 'error') {
                fail(new Error(data.message));
            } else if (pending && data.type === pending.response) {
                pending.finish(null, data.detections);
            }
        };
        const ready = exchange({type: 'init'}, 'ready', 45000);
        const read = async (canvas, thresholds) => {
            const frame = await window.createImageBitmap(canvas);
            try {
                return await exchange({type: 'frame', frame, thresholds}, 'result', 6000, [frame]);
            } finally {
                // A successfully transferred bitmap is already detached.
                frame.close();
            }
        };
        return {ready, read, close: () => fail(new Error('Object detector closed.'))};
    }

    return {create};
});
