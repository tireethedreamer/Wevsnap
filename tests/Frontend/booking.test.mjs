import { test } from 'node:test';
import assert from 'node:assert/strict';
import { bookingForm } from '../../resources/js/booking.js';

const config = { today: '2026-12-01', packageIds: [901], unavailableDates: ['2026-12-12'] };
const valid = { nama: 'Pelanggan Pengujian', nomor_whatsapp: '+6281234567890', jenis_acara: 'Acara pengujian', lokasi: 'Lokasi simulasi', tanggal_diminta: '2026-12-13', paket_layanan_id: '901', catatan: '' };

test('required fields, invalid number, past/blocked/impossible dates and inactive package fail', () => {
    const form = bookingForm(config);
    assert.equal(form.validate({}), false);
    assert.equal(Object.keys(form.errors).length, 6);
    for (const data of [{ nomor_whatsapp: 'abc' }, { nomor_whatsapp: '123456789' }, { tanggal_diminta: '2026-11-30' }, { tanggal_diminta: '2026-12-12' }, { tanggal_diminta: '2026-02-30' }, { paket_layanan_id: '902' }, { catatan: 'a'.repeat(2001) }]) {
        assert.equal(form.validate({ ...valid, ...data }), false, JSON.stringify(data));
    }
    assert.equal(form.validate(valid), true);
    assert.equal(form.validate({ ...valid, nomor_whatsapp: '0812 3456 7890' }), true);
});

test('only persisted 201 confirmation opens success and repeat sends are blocked', async () => {
    const originalFetch = globalThis.fetch, OriginalFormData = globalThis.FormData;
    globalThis.FormData = class {};
    let sends = 0;
    try {
        const form = bookingForm(config);
        form.$refs = { form: { action: '/booking' } };
        form.formValues = () => valid;
        globalThis.fetch = async () => { sends++; return new Response(JSON.stringify({ pengajuan_tersimpan: true }), { status: 201, headers: { 'Content-Type': 'application/json' } }); };
        await form.send();
        assert.equal(form.submitted, true);
        assert.equal(form.dialogKind, 'success');
        assert.equal(form.dialogTitle, 'Permintaan berhasil dikirim');
        assert.equal(form.dialogMessage.includes('WVS-'), false);
        await form.send();
        assert.equal(sends, 1);
        for (const [status, data] of [[200, { pengajuan_tersimpan: true }], [201, {}], [500, {}]]) {
            const pending = bookingForm(config);
            pending.$refs = { form: { action: '/booking' } }; pending.formValues = () => valid;
            globalThis.fetch = async () => new Response(JSON.stringify(data), { status, headers: { 'Content-Type': 'application/json' } });
            await pending.send();
            assert.equal(pending.submitted, false);
            assert.equal(pending.dialogKind, 'error');
        }
    } finally { globalThis.fetch = originalFetch; globalThis.FormData = OriginalFormData; }
});

test('name and event accept 100 characters and reject 101 before sending', () => {
    const form = bookingForm(config);
    for (const field of ['nama', 'jenis_acara']) {
        assert.equal(form.validate({ ...valid, [field]: 'a'.repeat(100) }), true);
        assert.equal(form.validate({ ...valid, [field]: 'a'.repeat(101) }), false);
        assert.match(form.errors[field], /maksimal 100 karakter/);
    }
    assert.equal(form.validate({ ...valid, lokasi: 'a'.repeat(255) }), true);
    assert.equal(form.validate({ ...valid, lokasi: 'a'.repeat(256) }), false);
});

test('availability has no production fixture; leap-year and month/year navigation stay correct', () => {
    const form = bookingForm({ today: '2028-02-01' });
    assert.equal(form.availabilityKnown, false);
    assert.deepEqual(form.unavailable, []);
    assert.equal(form.days.filter(day => day.date).length, 29);
    form.changeMonth(-2);
    assert.equal(form.year, 2027);
    assert.equal(form.month, 11);
    form.changeMonth(1);
    assert.equal(form.year, 2028);
    assert.equal(form.month, 0);
});

test('blocked selection is ignored and arrow keys cross month boundaries', () => {
    const form = bookingForm(config);
    let focused;
    form.focusDate = date => { focused = date; };
    form.closeCalendar = () => { form.calendarOpen = false; };
    form.selectDate('2026-12-12');
    assert.equal(form.date, '');
    form.selectDate('2026-11-30');
    assert.equal(form.date, '');
    form.selectDate('2026-12-13');
    assert.equal(form.date, '2026-12-13');
    form.moveDay({ key: 'ArrowRight', preventDefault() {} }, '2026-12-31');
    assert.equal(focused, '2027-01-01');
    assert.equal(form.year, 2027);
});

test('server old date initializes the matching month and unavailable list is retained', () => {
    const form = bookingForm({ ...config, date: '2027-03-10' });
    assert.equal(form.date, '2027-03-10');
    assert.equal(form.month, 2);
    assert.equal(form.availabilityKnown, true);
    assert.equal(form.isUnavailable('2026-12-12'), true);
});

test('typing dates cannot bypass unavailable and past date restrictions', () => {
    const form = bookingForm(config);
    for (const value of ['2026-12-12', '2026-11-30', '2026-02-30']) {
        form.dateChanged(value);
        assert.equal(form.date, '');
        assert.ok(form.errors.tanggal_diminta);
    }
    form.dateChanged('2026-12-13');
    assert.equal(form.date, '2026-12-13');
    assert.equal(form.errors.tanggal_diminta, undefined);
});
