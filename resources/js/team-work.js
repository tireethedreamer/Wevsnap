export function workDirectory(config = {}) {
    return {
        query: '', filter: '', entries: config.entries || [],
        matches(name, value) { return (!this.filter || this.filter === value) && String(name || '').toLocaleLowerCase('id-ID').includes(this.query.trim().toLocaleLowerCase('id-ID')); },
        get count() { return this.entries.filter(entry => this.matches(entry.name, entry.filter)).length; },
    };
}

export function validWorkLink(value, origin = '') {
    if (typeof value !== 'string' || /[\s\u0000-\u001f\u007f]/u.test(value)) return false;
    try {
        const url = new URL(value);
        return !url.username && !url.password && (url.protocol === 'https:' || (url.protocol === 'http:' && url.origin === origin));
    } catch { return false; }
}

export function workUpdate(config = {}) {
    return {
        kind: config.kind, sending: false, saved: false, message: '', errors: config.errors || {},
        status: config.status || '', percent: config.percent ?? '', note: config.note || '', link: config.link || '',
        name: config.name || '', role: config.role || '', active: config.active ?? '', checkedLink: false,
        init() { this.$refs.form.noValidate = true; },
        validate() {
            this.errors = {};
            if (this.kind === 'progress') {
                if (!['belum_dikerjakan', 'dikerjakan', 'selesai'].includes(this.status)) this.errors.status = 'Pilih status pekerjaan yang valid.';
                if (String(this.percent).trim() === '' || !/^\d{1,3}$/.test(String(this.percent)) || Number(this.percent) > 100) this.errors.percent = 'Persentase wajib berupa bilangan bulat 0–100.';
                if (this.note.length > 2000) this.errors.note = 'Catatan maksimal 2000 karakter.';
            } else if (this.kind === 'handoff') {
                if (!this.link.trim() || this.link.length > 2048 || !validWorkLink(this.link.trim(), config.origin)) this.errors.link = 'Masukkan tautan HTTPS yang valid (maksimal 2048 karakter).';
                if (!this.checkedLink) this.errors.checkedLink = 'Periksa izin akses tautan sebelum menyerahkan hasil.';
            } else if (this.kind === 'crew') {
                if (!this.name.trim() || this.name.length > 255) this.errors.name = 'Nama wajib diisi, maksimal 255 karakter.';
                if (!['owner', 'admin', 'editor'].includes(this.role)) this.errors.role = 'Pilih peran yang valid.';
                if (!['1', '0'].includes(String(this.active))) this.errors.active = 'Pilih status anggota.';
            }
            return Object.keys(this.errors).length === 0;
        },
        async submit() {
            if (this.sending || this.saved) return;
            this.message = '';
            if (!this.validate()) { this.$nextTick(() => this.$refs[Object.keys(this.errors)[0]]?.focus()); return; }
            if (!config.ready || !config.endpoint || config.targetId == null) {
                this.message = this.kind === 'handoff' ? 'Penyerahan hasil belum tersedia. Tautan belum tersimpan.' : 'Penyimpanan belum tersedia. Data belum diperbarui.'; return;
            }
            const body = new FormData(this.$refs.form);
            this.sending = true;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                const response = await fetch(config.endpoint, { method: 'POST', body, credentials: 'same-origin', cache: 'no-store', redirect: 'error', headers: { Accept: 'application/json, text/html', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal });
                // Pending server-rendered receipt contract. A field, percentage,
                // log, role, or link is never persisted or added optimistically.
                if (response.ok && response.headers.get('content-type')?.includes('text/html')) {
                    const receipt = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('[data-work-result]');
                    const sameTarget = receipt?.dataset.targetId === String(config.targetId) && receipt?.dataset.kind === this.kind;
                    const valuesMatch = this.kind === 'progress' ? receipt?.dataset.statusPekerjaan === this.status && receipt?.dataset.percentage === String(Number(this.percent))
                        : this.kind === 'handoff' ? receipt?.dataset.tautanHasil === this.link.trim()
                        : receipt?.dataset.name === this.name.trim() && receipt?.dataset.role === this.role && receipt?.dataset.active === String(this.active);
                    if (sameTarget && valuesMatch) {
                        this.saved = true; this.message = 'Penyimpanan dikonfirmasi oleh server. Muat ulang untuk melihat data dan riwayat terbaru.'; return;
                    }
                }
                if (response.status === 422) {
                    const result = await response.json();
                    const fields = { status_pekerjaan: 'status', catatan: 'note', tautan_hasil: 'link', role: 'role', aktif: 'active', [config.percentageField || '__none']: 'percent', [config.nameField || '__none']: 'name' };
                    for (const [field, errors] of Object.entries(result.errors || {})) if (fields[field]) this.errors[fields[field]] = Array.isArray(errors) ? String(errors[0]) : String(errors);
                }
                this.message = response.status === 501 ? 'Layanan penyimpanan belum tersedia. Perubahan belum dikonfirmasi.'
                    : response.status === 403 ? 'Akses perubahan tidak diizinkan. Hubungi Admin.'
                    : response.status === 409 ? 'Data berubah atau penugasan tidak lagi tersedia. Muat ulang untuk memeriksa.'
                    : response.status === 419 ? 'Sesi formulir berakhir. Muat ulang halaman.'
                    : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebelum mencoba kembali.'
                    : 'Penyimpanan belum dapat dikonfirmasi. Periksa data sebelum mencoba kembali.';
            } catch { this.message = 'Koneksi gagal. Periksa data terbaru sebelum mengirim ulang perubahan.'; }
            finally { clearTimeout(timeout); this.sending = false; }
        },
    };
}
