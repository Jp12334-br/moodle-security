/* This file is part of Moodle and is licensed under GPL v3 or later. */
'use strict';

const MODEL_SIZE = 640;
const MODEL_CLASSES = 80;
const CHANNEL_SIZE = MODEL_SIZE * MODEL_SIZE;
const COCO_CLASSES = {67: 'phone', 73: 'book'};
const MIN_CLASS_MARGIN = 0.10;
const MIN_BOX_SIDE = 16;
const assets = new URL('../thirdpartylibs/object_detection/v1/', self.location.href).href;

let session;
let canvas;
let context;

async function init() {
    const download = fetch(assets + 'yolo11n.onnx').then(response => {
        if (!response.ok) {
            throw new Error('YOLO11n download failed.');
        }
        return response.arrayBuffer();
    });
    importScripts(assets + 'ort.wasm.min.js');
    ort.env.wasm.wasmPaths = assets;
    ort.env.wasm.numThreads = 1;
    const wasm = fetch(assets + 'ort-wasm-simd-threaded.wasm').then(response => {
        if (!response.ok) {
            throw new Error('ONNX Runtime WASM download failed.');
        }
        return response.arrayBuffer();
    });
    const [model, binary] = await Promise.all([download, wasm]);
    ort.env.wasm.wasmBinary = binary;
    session = await ort.InferenceSession.create(new Uint8Array(model), {executionProviders: ['wasm']});
    canvas = new OffscreenCanvas(MODEL_SIZE, MODEL_SIZE);
    context = canvas.getContext('2d', {willReadFrequently: true});
}

async function detect(frame, thresholds) {
    // Match Ultralytics letterboxing while keeping projection back to the evidence frame.
    const scale = MODEL_SIZE / Math.max(frame.width, frame.height);
    const width = Math.round(frame.width * scale);
    const height = Math.round(frame.height * scale);
    const left = Math.floor((MODEL_SIZE - width) / 2);
    const top = Math.floor((MODEL_SIZE - height) / 2);
    try {
        context.fillStyle = '#727272';
        context.fillRect(0, 0, MODEL_SIZE, MODEL_SIZE);
        context.drawImage(frame, left, top, width, height);
    } finally {
        frame.close();
    }

    const pixels = context.getImageData(0, 0, MODEL_SIZE, MODEL_SIZE).data;
    const rgb = new Float32Array(3 * CHANNEL_SIZE);
    for (let i = 0; i < CHANNEL_SIZE; i++) {
        rgb[i] = pixels[i * 4] / 255;
        rgb[i + CHANNEL_SIZE] = pixels[i * 4 + 1] / 255;
        rgb[i + 2 * CHANNEL_SIZE] = pixels[i * 4 + 2] / 255;
    }
    const input = new ort.Tensor('float32', rgb, [1, 3, MODEL_SIZE, MODEL_SIZE]);
    let output;
    try {
        const results = await session.run({images: input});
        output = results.output0;
        return bestDetections(output, thresholds, {left, top, width, height});
    } finally {
        input.dispose();
        if (output) {
            output.dispose();
        }
    }
}

function normalize(value) {
    return Math.min(1, Math.max(0, value));
}

function bestDetections(output, thresholds, frame) {
    // Raw YOLO11 detection output: [batch, 4 + classes, candidates].
    if (!output || output.dims.length !== 3 || output.dims[0] !== 1 || output.dims[1] !== MODEL_CLASSES + 4) {
        throw new Error('Unexpected YOLO11n output shape.');
    }
    const count = output.dims[2];
    const values = output.data;
    const best = {};
    for (let i = 0; i < count; i++) {
        let classId = 0;
        let confidence = 0;
        let runnerUp = 0;
        for (let j = 0; j < MODEL_CLASSES; j++) {
            const score = values[(j + 4) * count + i];
            if (score > confidence) {
                runnerUp = confidence;
                confidence = score;
                classId = j;
            } else if (score > runnerUp) {
                runnerUp = score;
            }
        }

        const name = COCO_CLASSES[classId];
        const threshold = thresholds[name];
        if (!name || !threshold || confidence < threshold || confidence - runnerUp < MIN_CLASS_MARGIN ||
                (best[name] && confidence <= best[name].confidence)) {
            continue;
        }
        const centerX = values[i] - frame.left;
        const centerY = values[count + i] - frame.top;
        const halfWidth = values[2 * count + i] / 2;
        const halfHeight = values[3 * count + i] / 2;
        const x = normalize((centerX - halfWidth) / frame.width);
        const y = normalize((centerY - halfHeight) / frame.height);
        const width = normalize((centerX + halfWidth) / frame.width) - x;
        const height = normalize((centerY + halfHeight) / frame.height) - y;
        if (width * frame.width >= MIN_BOX_SIDE && height * frame.height >= MIN_BOX_SIDE) {
            // One occurrence per class. Only its strongest box is needed for the evidence.
            best[name] = {confidence, box: {x, y, width, height}};
        }
    }
    return best;
}

self.onmessage = async({data}) => {
    try {
        if (data.type === 'init') {
            await init();
            self.postMessage({type: 'ready'});
        } else if (data.type === 'frame') {
            const detections = await detect(data.frame, data.thresholds);
            self.postMessage({type: 'result', detections});
        }
    } catch (error) {
        self.postMessage({type: 'error', message: error.message});
    }
};
