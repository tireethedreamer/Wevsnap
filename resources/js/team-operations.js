import { teamCalendar } from './team.js';

export function deadlineDate(value) {
    if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}(?:$|[T ])/u.test(value)) return null;
    const date = new Date(`${value.slice(0, 10)}T00:00:00Z`);
    if (!Number.isFinite(date.valueOf()) || date.toISOString().slice(0, 10) !== value.slice(0, 10)) return null;
    let source = value.replace(' ', 'T');
    if (value.length > 10 && !/(?:Z|[+-]\d{2}:?\d{2})$/i.test(source)) source += '+07:00';
    const timestamp = value.length === 10 ? date.valueOf() : Date.parse(source);
    if (!Number.isFinite(timestamp)) return null;
    const parts = value.length > 10 ? new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date(timestamp)) : null;
    const key = parts ? ['year', 'month', 'day'].map(type => parts.find(part => part.type === type).value).join('-') : value;
    return { key, timestamp, day: new Date(`${key}T00:00:00Z`).valueOf() };
}

export function orderByDeadline(items) {
    return items.map((item, index) => ({ item, index, time: deadlineDate(item.deadline)?.timestamp ?? Infinity }))
        .sort((a, b) => a.time - b.time || a.index - b.index).map(entry => entry.item);
}

export function deadlineNotice(deadline, today, status) {
    if (status === 'selesai') return '';
    const date = deadlineDate(deadline), current = deadlineDate(today);
    if (!date || !current) return '';
    const days = (date.day - current.day) / 86400000;
    return days < 0 ? 'Tenggat terlewati · perlu ditindaklanjuti' : days === 0 ? 'Tenggat hari ini' : days <= 3 ? 'Tenggat mendekat (≤3 hari)' : '';
}

export function opsProjects(config = {}) {
    return {
        stage: '', statuses: [],
        init() {
            const items = [...this.$refs.cards.children].filter(node => node.hasAttribute('data-project-card'));
            orderByDeadline(items.map(node => ({ node, deadline: node.dataset.deadline }))).forEach(item => this.$refs.cards.append(item.node));
            this.statuses = items.map(node => [node.dataset.stage || '', node.dataset.status || '']);
        },
        matches(stage, status) { return !this.stage || this.stage === stage || this.stage === status; },
        get count() { return this.statuses.filter(([stage, status]) => this.matches(stage, status)).length; },
        notice(deadline, status) { return deadlineNotice(deadline, config.today, status); },
    };
}

export function opsCalendar(config = {}) {
    const calendar = teamCalendar(config);
    Object.assign(calendar, {
        stage: '', mode: 'month',
        getEvents(date) { return this.events.filter(event => event.tanggal_final === date && (!this.stage || event.tahap === this.stage)); },
        hasEvents(date) { return this.getEvents(date).length > 0; },
        pick(date) { this.selected = this.selected === date ? '' : date; },
        moveDay(event, value) {
            const shifts = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 };
            if (!(event.key in shifts)) return;
            event.preventDefault();
            const date = new Date(`${value}T12:00:00`); date.setDate(date.getDate() + shifts[event.key]);
            this.year = date.getFullYear(); this.month = date.getMonth();
            const key = `${this.year}-${String(this.month + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
            this.$nextTick(() => requestAnimationFrame(() => this.$refs.days.querySelector(`[data-date="${key}"]`)?.focus()));
        },
    });
    Object.defineProperty(calendar, 'days', { enumerable: true, configurable: true, get() {
        const offset = new Date(this.year, this.month, 1).getDay();
        return Array.from({ length: Math.ceil((offset + new Date(this.year, this.month + 1, 0).getDate()) / 7) * 7 }, (_, index) => {
            const day = index - offset + 1, valid = day > 0 && day <= new Date(this.year, this.month + 1, 0).getDate();
            return { key: index, day: valid ? day : '', date: valid ? `${this.year}-${String(this.month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}` : '' };
        });
    } });
    Object.defineProperty(calendar, 'visibleEvents', { enumerable: true, configurable: true, get() {
        return this.events.filter(event => (!this.stage || event.tahap === this.stage) && (this.selected ? event.tanggal_final === this.selected : event.tanggal_final?.startsWith(`${this.year}-${String(this.month + 1).padStart(2, '0')}`)));
    } });
    return calendar;
}

export function opsDecision(config = {}) {
    return {
        action: '', manualConfirmed: false, sending: false, confirmed: false, reason: config.oldReason || '', fieldError: config.reasonError || '',
        title: '', message: '', confirmedStatus: '', error: false,
        open(action) {
            if (this.sending || this.confirmed) return;
            this.action = action; this.error = false; this.fieldError = ''; this.message = ''; this.manualConfirmed = false;
            this.title = action === 'accept' ? 'Tinjau penerimaan booking' : 'Tolak permintaan booking?';
            if (action === 'accept' && config.conflict === true) {
                this.action = 'conflict'; this.title = 'Jadwal bentrok'; this.message = 'Periksa jadwal dan penugasan kru. Tawarkan alternatif secara manual melalui WhatsApp sebelum memeriksa kembali.';
            } else if (config.conflict !== false && action === 'accept') {
                this.action = 'unavailable'; this.title = 'Pemeriksaan jadwal belum tersedia'; this.message = 'Belum ada hasil pemeriksaan yang memastikan jadwal dan kru tidak bentrok.';
            } else if (action === 'reject' && config.conflict !== true) {
                this.action = 'unavailable'; this.title = 'Penolakan karena bentrok belum dapat dilanjutkan'; this.message = 'Data pemeriksaan belum menunjukkan jadwal bentrok untuk permintaan ini.';
            }
            this.$refs.dialog.showModal();
        },
        close() { if (!this.sending) this.$refs.dialog.close(); },
        async send() {
            if (this.sending || this.confirmed || !['accept', 'reject'].includes(this.action)) return;
            this.fieldError = ''; this.error = false;
            if (this.action === 'accept' && (!this.manualConfirmed || config.conflict !== false)) {
                this.fieldError = 'Periksa jadwal/kru dan konfirmasi manual WhatsApp terlebih dahulu.'; return;
            }
            if (this.action === 'reject' && (config.conflict !== true || !this.reason.trim() || this.reason.trim().length > 1000)) {
                this.fieldError = 'Isi alasan penolakan terkait jadwal bentrok (maksimal 1000 karakter).'; this.$refs.reason?.focus(); return;
            }
            const endpoint = this.action === 'accept' ? config.acceptUrl : config.rejectUrl;
            if (!endpoint) { this.error = true; this.message = 'Layanan keputusan booking belum tersedia. Status booking belum berubah.'; return; }
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            this.sending = true;
            try {
                const body = new FormData(this.$refs.form);
                if (this.action !== 'reject') body.delete('alasan_penolakan');
                const response = await fetch(endpoint, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store', redirect: 'error', headers: { Accept: 'text/html, application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal });
                // Pending backend contract: only a server-rendered receipt matching
                // both booking ID and target status can confirm the decision.
                if (response.ok && response.headers.get('content-type')?.includes('text/html')) {
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const receipt = page.querySelector('[data-ops-decision]');
                    const expected = this.action === 'accept' ? 'disetujui' : 'ditolak';
                    if (receipt?.dataset.bookingId === String(config.bookingId) && receipt.dataset.statusBooking === expected) {
                        this.confirmed = true; this.confirmedStatus = expected; this.title = expected === 'disetujui' ? 'Booking diterima' : 'Permintaan ditolak';
                        this.message = 'Keputusan telah dikonfirmasi oleh server. Komunikasi WhatsApp tetap dilakukan manual oleh Admin.'; return;
                    }
                }
                if (response.status === 422) {
                    const result = await response.json();
                    const reason = result.errors?.alasan_penolakan;
                    this.fieldError = Array.isArray(reason) ? String(reason[0]) : 'Periksa kembali data keputusan.';
                }
                this.error = true;
                this.message = response.status === 409 ? 'Data jadwal berubah atau bentrok. Periksa ulang sebelum mengambil keputusan.'
                    : response.status === 403 ? 'Akses keputusan tidak diizinkan oleh server.'
                    : response.status === 419 ? 'Sesi berakhir. Muat ulang halaman sebelum mencoba kembali.'
                    : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebelum mencoba kembali.'
                    : response.status === 501 ? 'Layanan keputusan booking belum tersedia. Status booking belum berubah.'
                    : 'Keputusan belum dapat dikonfirmasi. Periksa data server sebelum mencoba kembali.';
            } catch { this.error = true; this.message = 'Koneksi gagal. Status keputusan belum dapat dipastikan. Periksa data server sebelum mengirim ulang.'; }
            finally { clearTimeout(timeout); this.sending = false; }
        },
    };
}
