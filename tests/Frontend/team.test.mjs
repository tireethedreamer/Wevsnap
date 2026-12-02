import { test } from 'node:test';
import assert from 'node:assert/strict';
import { teamLogin, teamPortal, teamCalendar } from '../../resources/js/team.js';

test('login validates the configured identifier and never validates a cosmetic role as authorization', () => {
    const form = teamLogin({ identifier: 'email' });
    assert.equal(form.validate('', ''), false);
    assert.deepEqual(Object.keys(form.errors), ['identifier', 'password']);
    assert.equal(form.validate('invalid', 'test'), false);
    assert.equal(form.validate('ui@example.test', 'test'), true);
    assert.equal(teamLogin({ identifier: 'username' }).validate('ui-tester', 'test'), true);
    assert.equal(teamLogin({ errors: { identifier: 'Invalid' } }).selectedRole, 'team');
});

test('unavailable auth makes no request and clears the password without creating a session', async () => {
    const form = teamLogin();
    form.$refs = { identifier: { value: 'ui@example.test' }, password: { value: 'transient-test-value' } };
    await form.submit();
    assert.equal(form.submitting, false);
    assert.equal(form.$refs.password.value, '');
    assert.match(form.message, /belum tersedia/);
});

test('auth failures and unknown HTTP 200 never become a fake successful login', async () => {
    const originalFetch = globalThis.fetch, OriginalFormData = globalThis.FormData;
    globalThis.FormData = class {};
    try {
        for (const status of [200, 401, 419, 429, 501, 500, 422]) {
            const form = teamLogin({ identifier: 'email', endpoint: 'https://example.test/login' });
            form.$refs = { form: {}, identifier: { value: 'ui@example.test' }, password: { value: 'transient-test-value' } };
            globalThis.fetch = async (url, options) => {
                assert.equal(url, 'https://example.test/login'); assert.equal(options.method, 'POST');
                return new Response(JSON.stringify({ errors: { email: ['Akun tidak valid.'] } }), { status });
            };
            await form.submit();
            assert.ok(form.message); assert.equal(form.submitting, false); assert.equal(form.$refs.password.value, '');
        }
    } finally { globalThis.fetch = originalFetch; globalThis.FormData = OriginalFormData; }
});

test('calendar navigates leap years, filters supplied schedules and invents no events', () => {
    const calendar = teamCalendar({ today: '2028-02-01', events: [{ tanggal_final: '2028-02-12', judul: 'Simulasi UI' }] });
    assert.equal(calendar.days.filter(day => day.date).length, 29);
    assert.equal(calendar.hasEvents('2028-02-12'), true);
    assert.equal(calendar.hasEvents('2028-02-13'), false);
    calendar.selected = '2028-02-13'; assert.deepEqual(calendar.visibleEvents, []);
    calendar.changeMonth(-2); assert.equal(calendar.year, 2027); assert.equal(calendar.month, 11);
    assert.equal(teamCalendar({ today: '2026-12-01' }).events.length, 0);
    assert.equal(teamPortal().matches('unknown'), true);
});
