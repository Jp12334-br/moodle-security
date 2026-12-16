const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {test} = require('node:test');
const vm = require('node:vm');

const source = file => fs.readFileSync(path.join(__dirname, '..', 'amd', file), 'utf8');

test('object monitor samples at 0.25 FPS and confirms three compatible consecutive readings', async() => {
    const left = {confidence: 0.9, box: {x: 0.1, y: 0.1, width: 0.2, height: 0.3}};
    const right = {...left, box: {...left.box, x: 0.6}};
    const readings = [left, left, null, left, right, right, right, right, null, null, null, right, right, right];
    const captures = [];
    const storage = new Map();
    const timers = new Map();
    let time = 100000;
    let calls = 0;
    let nextTimer = 0;
    let monitor;

    const video = {readyState: 2, videoWidth: 640, videoHeight: 480, srcObject: {active: true}};
    const canvas = {getContext: () => ({drawImage() {}}), toDataURL: () => String(calls)};
    const detector = {create: () => ({
        ready: Promise.resolve(),
        async read() {
            const reading = readings[calls++];
            return reading ? {phone: reading} : {};
        },
        close() {},
    })};
    const Ajax = {call(requests) {
        captures.push(requests[0].args);
        return [Promise.resolve(100 + captures.length)];
    }};
    const window = {
        sessionStorage: {getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value)},
        setTimeout(fn, delay) {
            timers.set(++nextTimer, {fn, delay});
            return nextTimer;
        },
        clearTimeout: id => timers.delete(id),
        addEventListener() {},
        removeEventListener() {},
        crypto: {randomUUID: () => 'test-' + calls},
    };
    vm.runInNewContext(source('src/object_monitor.js'), {
        window, Date: {now: () => time}, document: {
            createElement: tag => tag === 'canvas' ? canvas : {setAttribute() {}},
            getElementById: () => video,
        },
        define: (_, factory) => { monitor = factory(Ajax, detector); },
    });

    async function sample(expectedDelay) {
        const [id, task] = timers.entries().next().value;
        timers.delete(id);
        assert.equal(task.delay, expectedDelay);
        time += task.delay;
        await task.fn();
    }
    const options = {thresholds: {phone: 0.65}, detected: {phone: 'Phone'}, recorded: 'Saved'};
    const announcements = [];
    const panel = {appendChild(node) { announcements.push(node); }};
    let stop = monitor.init(12, options, panel);
    await Promise.resolve();
    await sample(0);
    for (let i = 1; i < 7; i++) {
        await sample(4000);
        assert.equal(captures.length, i === 6 ? 1 : 0);
    }
    assert.equal(captures[0].picture, '7');
    assert.equal(announcements.at(-1).textContent, 'Phone Saved');

    // Navigation preserves the cooldown and the active confirmed appearance.
    stop();
    time += 500;
    stop = monitor.init(12, options, panel);
    await Promise.resolve();
    await sample(3500);
    assert.equal(captures.length, 1);
    for (let i = 8; i < readings.length; i++) {
        await sample(4000);
    }
    assert.equal(captures.length, 2);
    assert.equal(captures[1].picture, '14');
    stop();
});

test('the worker rejects ambiguous predictions and small boxes', () => {
    const context = vm.createContext({URL, self: {location: {href: 'https://example.test/mod/amd/object_worker.js'}}});
    vm.runInContext(source('object_worker.js'), context);
    const select = vm.runInContext('bestDetections', context);
    function output(width, alternativeClassScore) {
        const data = new Float32Array(84);
        data.set([100, 100, width, 40]);
        data[4 + 67] = 0.78;
        data[4 + 73] = alternativeClassScore;
        return {dims: [1, 84, 1], data};
    }

    const frame = {left: 0, top: 0, width: 640, height: 640};
    const thresholds = {phone: 0.65};
    assert.deepEqual(Object.keys(select(output(10, 0.05), thresholds, frame)), []);
    assert.deepEqual(Object.keys(select(output(40, 0.73), thresholds, frame)), []);
    assert.deepEqual(Object.keys(select(output(40, 0.12), thresholds, frame)), ['phone']);
});
