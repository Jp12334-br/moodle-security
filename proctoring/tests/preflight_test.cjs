const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const {test} = require('node:test');

for (const available of [true, false]) {
    test('AI reports ' + (available ? 'ready' : 'failure') + ' while webcam permission is pending', async() => {
        const rows = ['camera', 'ai', 'scene', 'network'].map(check => ({dataset: {check}}));
        const panel = {querySelectorAll: () => rows, querySelector: () => ({addEventListener() {}})};
        let preflight;
        const face = {create: async() => {
            if (!available) {
                throw new Error('Model unavailable');
            }
            return {close() {}};
        }};
        const globals = {
            define: (deps, factory) => { preflight = factory(face, {}); },
            document: {getElementById: id => id === 'video' ? {} : panel},
            navigator: {mediaDevices: {getUserMedia: () => new Promise(() => {})}},
            window: {addEventListener() {}, setTimeout, clearTimeout},
            fetch: async() => new Response(new Uint8Array(131072), {headers: {'Content-Type': 'application/octet-stream'}}),
            console: {warn() {}}, AbortController, performance,
        };
        vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../amd/src/preflight_check.js'), 'utf8'), globals);
        const messages = Object.fromEntries(['ai_ready', 'ai_error', 'camera_waiting'].map(key => [key, key]));
        preflight.setup({messages}, ready => assert.equal(ready, false));
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(rows[0].textContent, 'camera_waiting');
        assert.equal(rows[1].textContent, available ? 'ai_ready' : 'ai_error');
        assert.equal(rows[1].dataset.state, available ? 'ok' : 'error');
    });
}
