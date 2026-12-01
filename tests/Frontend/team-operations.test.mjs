import { test } from 'node:test';
import assert from 'node:assert/strict';
import { deadlineDate, orderByDeadline, deadlineNotice, opsCalendar, opsDecision } from '../../resources/js/team-operations.js';

test('deadline sort is stable and puts invalid or missing dates last', () => {
    const input = [{ id: 1, deadline: null }, { id: 2, deadline: '2026-12-10' }, { id: 3, deadline: '2026-12-02' }, { id: 4, deadline: '2026-02-30' }, { id: 5, deadline: '2026-12-02' }];
    assert.deepEqual(orderByDeadline(input).map(item => item.id), [3,5,2,1,4]);
    assert.equal(deadlineDate('not-a-date'), null);
    assert.equal(deadlineDate('2026-02-30'), null);
    assert.ok(deadlineDate('2026-12-01T08:00:00+07:00'));
    assert.equal(deadlineDate('2026-12-01T20:00:00Z').key, '2026-12-02');
    assert.equal(input[0].id, 1);
});
test('deadline warning comes only from a real date and is suppressed for completed projects', () => {
    assert.match(deadlineNotice('2026-12-02', '2026-12-01', 'berjalan'), /mendekat/);
    assert.match(deadlineNotice('2026-12-01', '2026-12-01', 'berjalan'), /hari ini/);
    assert.match(deadlineNotice('2026-11-30', '2026-12-01', 'berjalan'), /terlewati/);
    assert.equal(deadlineNotice('2026-11-30', '2026-12-01', 'selesai'), '');
    assert.equal(deadlineNotice(null, '2026-12-01', 'berjalan'), '');
    assert.equal(deadlineNotice('2026-12-10', '2026-12-01', 'berjalan'), '');
});
test('calendar filters supplied stages without inventing dates or a clash from overlapping entries', () => {
    const calendar = opsCalendar({ today: '2026-12-01', events: [{ tanggal_final: '2026-12-03', tahap: 'editing' }, { tanggal_final: '2026-12-03', tahap: 'menunggu_dp' }] });
    assert.equal(calendar.days[0].day, ''); // December 2026 starts Tuesday; Sunday-first grid.
    assert.equal(calendar.hasEvents('2026-12-03'), true);
    assert.equal(calendar.hasEvents('2026-12-04'), false);
    calendar.stage = 'editing'; assert.equal(calendar.visibleEvents.length, 1);
    calendar.pick('2026-12-04'); assert.equal(calendar.visibleEvents.length, 0);
    calendar.changeMonth(1); assert.equal(calendar.month, 0); assert.equal(calendar.year, 2027);
    assert.equal(calendar.getEvents('2026-12-03')[0].bentrok, undefined);
});
test('acceptance blocks unknown/conflicting schedules, rejection requires conflict and a reason', async () => {
    for (const conflict of [null, true, false]) {
        const decision = opsDecision({ conflict });
        decision.$refs = { dialog: { showModal() {} } };
        decision.open('accept');
        assert.equal(decision.action, conflict === false ? 'accept' : conflict === true ? 'conflict' : 'unavailable');
        decision.open('reject'); assert.equal(decision.action, conflict === true ? 'reject' : 'unavailable');
    }
    const decision = opsDecision({ conflict: true });
    decision.$refs = { dialog: { showModal() {} }, reason: { focus() {} } };
    decision.open('reject'); await decision.send(); assert.match(decision.fieldError, /alasan penolakan/);
    decision.reason = 'Jadwal bentrok (simulasi)'; await decision.send();
    assert.equal(decision.confirmed, false); assert.match(decision.message, /belum tersedia/);
});
test('HTTP failures and unknown successful response never confirm a booking decision', async () => {
    const originalFetch = globalThis.fetch, OriginalFormData = globalThis.FormData;
    globalThis.FormData = class { delete() {} };
    try {
        for (const status of [200, 403, 409, 419, 429, 501, 500, 422]) {
            const decision = opsDecision({ conflict: false, acceptUrl: 'https://example.test/accept' });
            decision.$refs = { form: {}, dialog: { showModal() {} } }; decision.open('accept'); decision.manualConfirmed = true;
            globalThis.fetch = async () => new Response('{}', { status, headers: { 'Content-Type': 'application/json' } });
            await decision.send(); assert.equal(decision.confirmed, false); assert.equal(decision.sending, false); assert.ok(decision.message);
        }
    } finally { globalThis.fetch = originalFetch; globalThis.FormData = OriginalFormData; }
});
