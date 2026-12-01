import { test } from 'node:test';
import assert from 'node:assert/strict';
import { customerProgress } from '../../resources/js/customer-progress.js';

test('code validation requires input without imposing a made-up booking prefix', () => {
    const state = customerProgress();
    for (const value of ['', '  ', 'A B', '<script>', 'A\nB', 'A'.repeat(256)]) assert.equal(state.validate(value), false);
    for (const value of [' WS-2026-001 ', 'random_code-8sF2', 'a.b+c/0=']) assert.equal(state.validate(value), true);
});
test('an approved booking never synthesizes progress and state updates clear old results', () => {
    const state = customerProgress({ hasResult: true });
    assert.equal(state.hasResult, true);
    state.showState('error', 'Gagal', 'Coba lagi');
    assert.equal(state.hasResult, false);
    assert.equal(state.state, 'error');
});
test('server-rendered missing record stays visible after Alpine initialization', () => {
    assert.equal(customerProgress({ searched: true }).state, 'not-found');
    assert.equal(customerProgress({ fieldError: 'Kode tidak valid' }).state, 'invalid');
    assert.equal(customerProgress().state, 'idle');
});

test('failure responses never expose results; request is POST with credentials outside URL', async () => {
    const originalFetch = globalThis.fetch;
    let cleared = 0;
    const state = customerProgress();
    state.$refs = { code: { value: 'UI-SIMULASI', focus() {} }, form: { action: 'https://example.test/cek-progres' }, result: { replaceChildren() { cleared++; } } };
    state.focusOutput = () => {};
    state.$nextTick = callback => callback();
    const OriginalFormData = globalThis.FormData;
    globalThis.FormData = class { set() {} };
    try {
        for (const [status, expected] of [[501, 'unavailable'], [404, 'not-found'], [500, 'error'], [419, 'error'], [429, 'error'], [204, 'empty'], [200, 'empty']]) {
            globalThis.fetch = async (url, options) => {
                assert.equal(url, 'https://example.test/cek-progres');
                assert.equal(options.method, 'POST'); assert.equal(options.cache, 'no-store');
                return new Response(status === 204 ? null : '{}', { status, headers: { 'Content-Type': 'application/json' } });
            };
            state.hasResult = true;
            await state.search();
            assert.equal(state.state, expected); assert.equal(state.hasResult, false); assert.equal(state.loading, false);
        }
        globalThis.fetch = async () => { throw new TypeError('Network unavailable'); };
        await state.search(); assert.equal(state.state, 'error');
        assert.equal(cleared, 8);
    } finally { globalThis.fetch = originalFetch; globalThis.FormData = OriginalFormData; }
});
