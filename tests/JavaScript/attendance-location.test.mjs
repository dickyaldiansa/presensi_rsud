import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../public/js/attendance.js', import.meta.url), 'utf8');

function page() {
    const nodes = new Map();
    const get = id => {
        if (!nodes.has(id)) nodes.set(id, { value: '', textContent: '', addEventListener() {} });
        return nodes.get(id);
    };
    const form = get('attendance-form');
    form.dataset = { verifyFace: '0', verifyGeolocation: '1', shiftLocked: '0', officeLatitude: '1.05', officeLongitude: '103.96', officeRadius: '200' };
    get('attendance-shift').value = '1';
    let position, error;
    vm.runInNewContext(source, {
        document: { getElementById: get },
        window: { isSecureContext: true, addEventListener() {} },
        navigator: { geolocation: { watchPosition(success, failure) { position = success; error = failure; return 1; }, clearWatch() {} } },
        setTimeout() { return 1; }, clearTimeout() {},
    });
    return {
        get,
        position(latitude, accuracy = 10) { position({ coords: { latitude, longitude: 103.96, accuracy } }); },
        error() { error({ message: 'Lokasi tidak tersedia' }); },
    };
}

test('GPS outside the office keeps submission disabled', () => {
    const p = page();
    p.position(1.10);
    assert.equal(p.get('submit-btn').disabled, true);
    assert.match(p.get('location-title').textContent, /di luar lokasi/);
});

test('moving outside with less accurate GPS locks submission again', () => {
    const p = page();
    p.position(1.05, 5);
    assert.equal(p.get('submit-btn').disabled, false);
    p.position(1.10, 20);
    assert.equal(p.get('submit-btn').disabled, true);
    p.position(1.05, 25);
    assert.equal(p.get('submit-btn').disabled, false);
});

test('poor accuracy locks submission after a previously valid position', () => {
    const p = page();
    p.position(1.05);
    p.position(1.05, 200);
    assert.equal(p.get('submit-btn').disabled, true);
});

test('location error clears a previously accepted position', () => {
    const p = page();
    p.position(1.05);
    p.error();
    assert.equal(p.get('submit-btn').disabled, true);
    assert.equal(p.get('latitude').value, '');
});
