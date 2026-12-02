import { test } from 'node:test';
import assert from 'node:assert/strict';
import { workDirectory, workUpdate, validWorkLink } from '../../resources/js/team-work.js';

test('crew/task filters use supplied names and roles/statuses only', () => {
    const directory = workDirectory({ entries: [{ name: 'Editor Simulasi', filter: 'editor' }, { name: 'Admin Simulasi', filter: 'admin' }] });
    assert.equal(directory.count, 2); directory.query = 'EDITOR'; assert.equal(directory.count, 1);
    directory.filter = 'admin'; assert.equal(directory.count, 0);
});
test('progress validates known statuses, whole percentage and note limits', () => {
    const state = workUpdate({ kind: 'progress' });
    assert.equal(state.validate(), false);
    for (const percent of ['', '-1', '101', '1.5', 'abc']) { state.status = 'dikerjakan'; state.percent = percent; assert.equal(state.validate(), false); }
    state.percent = 0; assert.equal(state.validate(), true);
    state.percent = 100; state.note = 'a'.repeat(2001); assert.equal(state.validate(), false);
    state.note = ''; state.status = 'invented'; assert.equal(state.validate(), false);
});
test('crew validates role/status and handoff rejects unsafe links', () => {
    const crew = workUpdate({ kind: 'crew', name: 'Anggota simulasi', role: 'editor', active: '1' });
    assert.equal(crew.validate(), true); crew.role = 'superuser'; assert.equal(crew.validate(), false);
    for (const link of ['javascript:alert(1)', 'data:text/html,ui', 'http://external.test/file', 'https://user:pass@example.test/file', 'https://exa\nmple.test']) assert.equal(validWorkLink(link, 'http://localhost'), false);
    assert.equal(validWorkLink('https://drive.google.com/example-ui'), true);
    assert.equal(validWorkLink('http://localhost/media', 'http://localhost'), true);
});
test('missing write contract makes no request or optimistic progress/history update', async () => {
    const state = workUpdate({ kind: 'progress', status: 'dikerjakan', percent: 70 });
    await state.submit(); assert.equal(state.saved, false); assert.match(state.message, /belum tersedia/);
});
test('HTTP errors, unknown 200 and network failure never confirm persistence', async () => {
    const originalFetch = globalThis.fetch, OriginalFormData = globalThis.FormData;
    globalThis.FormData = class {};
    try {
        for (const status of [200, 403, 409, 419, 429, 500, 501, 422]) {
            const state = workUpdate({ kind: 'progress', ready: true, endpoint: 'https://example.test/progress', targetId: 701, status: 'dikerjakan', percent: 70, percentageField: 'ui_percentage' });
            state.$refs = { form: {} };
            globalThis.fetch = async (url, options) => { assert.equal(options.method, 'POST'); return new Response(JSON.stringify({ errors: { catatan: ['Catatan tidak valid.'] } }), { status, headers: { 'Content-Type': 'application/json' } }); };
            await state.submit(); assert.equal(state.saved, false); assert.equal(state.sending, false); assert.ok(state.message);
        }
        const state = workUpdate({ kind: 'handoff', ready: true, endpoint: 'https://example.test/results', targetId: 701, link: 'https://example.test/file' });
        state.checkedLink = true; state.$refs = { form: {} }; globalThis.fetch = async () => { throw new Error('network'); };
        await state.submit(); assert.equal(state.saved, false); assert.match(state.message, /Koneksi gagal/);
    } finally { globalThis.fetch = originalFetch; globalThis.FormData = OriginalFormData; }
});
