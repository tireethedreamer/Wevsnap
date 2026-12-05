// No demo dates or packages: availability is supplied by the rendering backend.
export function bookingForm(config = {}) {
    const localDate = (date) => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    const parseDate = (value) => {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value || '')) return null;
        const date = new Date(`${value}T12:00:00`);
        return !Number.isNaN(date.valueOf()) && localDate(date) === value ? date : null;
    };
    const today = config.today || localDate(new Date());
    const initial = parseDate(config.date) || parseDate(today);

    return {
        today, date: config.date || '', year: initial.getFullYear(), month: initial.getMonth(),
        unavailable: Array.isArray(config.unavailableDates) ? config.unavailableDates : [],
        availabilityKnown: Array.isArray(config.unavailableDates),
        packageIds: (config.packageIds || []).map(String),
        errors: config.errors || {}, calendarOpen: false, submitting: false, submitted: false,
        dialogTitle: '', dialogMessage: '', dialogKind: 'confirm',

        init() { this.$refs.form.noValidate = true; },
        get monthLabel() { return new Date(this.year, this.month, 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }); },
        get days() {
            const offset = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
            const count = new Date(this.year, this.month + 1, 0).getDate();
            return Array.from({ length: offset + count }, (_, i) => i < offset
                ? { key: `blank-${i}`, date: '', day: '' }
                : { key: localDate(new Date(this.year, this.month, i - offset + 1)), date: localDate(new Date(this.year, this.month, i - offset + 1)), day: i - offset + 1 });
        },
        isUnavailable(date) { return this.unavailable.includes(date); },
        isDisabled(date) { return date < this.today || this.isUnavailable(date); },
        dateLabel(date) { return parseDate(date)?.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) || ''; },
        toggleCalendar() {
            this.calendarOpen = !this.calendarOpen;
            if (this.calendarOpen) {
                const target = parseDate(this.date) || parseDate(this.today);
                this.year = target.getFullYear(); this.month = target.getMonth();
                this.focusDate(localDate(target));
            }
        },
        closeCalendar() { this.calendarOpen = false; this.$refs.calendarToggle.focus(); },
        changeMonth(delta) {
            const next = new Date(this.year, this.month + delta, 1);
            this.year = next.getFullYear(); this.month = next.getMonth();
        },
        focusDate(date) {
            this.$nextTick(() => requestAnimationFrame(() => this.$refs.calendar.querySelector(`[data-date="${date}"]`)?.focus()));
        },
        moveDay(event, date) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.selectDate(date);
                return;
            }
            const movements = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            const target = parseDate(date);
            if (event.key === 'Home') target.setDate(target.getDate() - (target.getDay() + 6) % 7);
            else if (event.key === 'End') target.setDate(target.getDate() + 6 - (target.getDay() + 6) % 7);
            else if (event.key === 'PageUp' || event.key === 'PageDown') target.setMonth(target.getMonth() + (event.key === 'PageUp' ? -1 : 1), 1);
            else if (event.key in movements) target.setDate(target.getDate() + movements[event.key]);
            else return;
            event.preventDefault();
            this.year = target.getFullYear(); this.month = target.getMonth();
            this.focusDate(localDate(target));
        },
        selectDate(date) {
            if (this.isDisabled(date)) return;
            this.date = date; delete this.errors.tanggal_diminta;
            this.closeCalendar();
        },
        dateChanged(value) {
            if (!parseDate(value) || this.isDisabled(value)) {
                this.date = '';
                this.errors.tanggal_diminta = this.isUnavailable(value)
                    ? 'Tanggal tidak tersedia. Pilih tanggal lain.'
                    : 'Pilih tanggal yang valid, mulai hari ini.';
                return;
            }
            this.date = value;
            delete this.errors.tanggal_diminta;
        },
        validate(values) {
            const errors = {};
            const text = (name) => String(values[name] || '').trim();
            for (const [name, label, max] of [['nama', 'Nama lengkap', 100], ['jenis_acara', 'Jenis acara', 100], ['lokasi', 'Lokasi acara', 255]]) {
                if (!text(name)) errors[name] = `${label} wajib diisi.`;
                else if (text(name).length > max) errors[name] = `${label} maksimal ${max} karakter.`;
            }
            if (!text('nomor_whatsapp')) errors.nomor_whatsapp = 'Nomor WhatsApp wajib diisi.';
            else if (!/^\+?[0-9 ()-]+$/.test(text('nomor_whatsapp')) || !/^(?:08\d{8,11}|628\d{8,11})$/.test(text('nomor_whatsapp').replace(/[\s()+-]/g, ''))) errors.nomor_whatsapp = 'Gunakan nomor WhatsApp Indonesia yang valid (08… atau +628…).';
            if (!parseDate(text('tanggal_diminta'))) errors.tanggal_diminta = 'Pilih tanggal acara yang valid.';
            else if (text('tanggal_diminta') < this.today) errors.tanggal_diminta = 'Tanggal acara tidak boleh sebelum hari ini.';
            else if (this.isUnavailable(text('tanggal_diminta'))) errors.tanggal_diminta = 'Tanggal tidak tersedia. Pilih tanggal lain.';
            if (!this.packageIds.includes(text('paket_layanan_id'))) errors.paket_layanan_id = 'Pilih salah satu paket yang tersedia.';
            if (text('catatan').length > 2000) errors.catatan = 'Catatan maksimal 2000 karakter.';
            this.errors = errors;
            return Object.keys(errors).length === 0;
        },
        formValues() { return Object.fromEntries(new FormData(this.$refs.form)); },
        focusError() { this.$nextTick(() => this.$refs.form.querySelector('[aria-invalid="true"]')?.focus()); },
        openDialog(kind, title, message) {
            this.dialogKind = kind; this.dialogTitle = title; this.dialogMessage = message;
            this.$refs.dialog.showModal();
        },
        review() {
            if (this.submitting || this.submitted) return;
            if (!this.validate(this.formValues())) { this.focusError(); return; }
            this.calendarOpen = false;
            this.openDialog('confirm', 'Kirim permintaan booking?', 'Jadwal dan harga akan dikonfirmasi oleh Admin melalui WhatsApp. Pengajuan belum berarti booking disetujui.');
        },
        async send() {
            if (this.submitting || this.submitted) return;
            if (!this.validate(this.formValues())) { this.$refs.dialog.close(); this.focusError(); return; }
            this.submitting = true;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                const response = await fetch(this.$refs.form.action, {
                    method: 'POST', body: new FormData(this.$refs.form), credentials: 'same-origin',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal,
                });
                if (response.status === 201 && !response.redirected && response.headers.get('content-type')?.includes('application/json')) {
                    const result = await response.json();
                    if (result.pengajuan_tersimpan === true) {
                        this.submitted = true;
                        this.dialogKind = 'success'; this.dialogTitle = 'Permintaan berhasil dikirim';
                        this.dialogMessage = 'Pengajuanmu sudah diterima dan menunggu konfirmasi. Admin Wevsnap akan menghubungimu melalui WhatsApp.';
                        return;
                    }
                }
                if (response.status === 422) {
                    const result = await response.json();
                    this.errors = Object.fromEntries(Object.entries(result.errors || {}).map(([key, value]) => [key, Array.isArray(value) ? value[0] : String(value)]));
                    if (Object.keys(this.errors).length) { this.$refs.dialog.close(); this.focusError(); return; }
                }
                const message = response.status === 501
                    ? 'Pengiriman booking belum tersedia. Permintaan belum tersimpan. Silakan coba kembali nanti.'
                    : response.status === 419 ? 'Sesi formulir berakhir. Muat ulang halaman sebelum mencoba kembali.'
                    : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu beberapa saat sebelum mencoba kembali.'
                    : 'Pengiriman belum dapat dikonfirmasi. Periksa kembali sebelum mengirim ulang.';
                this.dialogKind = 'error'; this.dialogTitle = 'Permintaan belum terkirim'; this.dialogMessage = message;
            } catch {
                this.dialogKind = 'error'; this.dialogTitle = 'Koneksi terputus';
                this.dialogMessage = 'Status pengiriman belum dapat dipastikan. Periksa koneksi dan konfirmasi kepada Admin sebelum mencoba kembali.';
            } finally { clearTimeout(timeout); this.submitting = false; }
        },
    };
}
