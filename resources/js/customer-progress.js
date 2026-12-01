export function customerProgress(config = {}) {
    const notFound = config.searched && !config.hasResult;
    return {
        loading: false, hasResult: Boolean(config.hasResult), state: config.fieldError ? 'invalid' : notFound ? 'not-found' : 'idle',
        fieldError: config.fieldError || '',
        title: notFound ? 'Booking tidak ditemukan' : 'Cek progres setelah memasukkan data',
        message: notFound ? 'Kode booking tidak ditemukan atau belum dapat diverifikasi. Periksa kode dan hubungi Admin bila diperlukan.' : 'Masukkan kode booking pada formulir pencarian. Tahapan pengerjaan akan muncul setelah data booking diverifikasi.',
        init() { this.$refs.form.noValidate = true; },
        validate(code) {
            const value = String(code || '').trim();
            this.fieldError = !value ? 'Kode booking wajib diisi.'
                : value.length > 255 || /[\s<>\u0000-\u001f\u007f]/u.test(value) ? 'Kode booking tidak valid. Periksa kembali kode yang diberikan.' : '';
            return !this.fieldError;
        },
        showState(state, title, message) {
            this.state = state; this.title = title; this.message = message; this.hasResult = false;
        },
        focusOutput() { this.$nextTick(() => this.$refs.output.focus()); },
        async search() {
            if (this.loading) return;
            // A new attempt must never leave the previous customer's result visible.
            this.$refs.result.replaceChildren();
            this.hasResult = false;
            if (!this.validate(this.$refs.code.value)) {
                this.showState('invalid', 'Periksa kode booking', 'Masukkan kode booking yang valid untuk melanjutkan pencarian.');
                this.$refs.code.focus(); return;
            }
            this.loading = true;
            this.showState('loading', 'Mencari booking…', 'Mohon tunggu sebentar.');
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                const data = new FormData(this.$refs.form);
                data.set('kode_booking', this.$refs.code.value.trim());
                const response = await fetch(this.$refs.form.action, {
                    method: 'POST', body: data, credentials: 'same-origin', cache: 'no-store', redirect: 'error',
                    headers: { Accept: 'text/html, application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal,
                });
                if (response.status === 501) this.showState('unavailable', 'Pencarian belum tersedia', 'Layanan cek progres belum tersedia. Silakan coba kembali nanti atau hubungi Admin.');
                else if (response.status === 404) this.showState('not-found', 'Booking tidak ditemukan', 'Kode booking tidak ditemukan atau belum dapat diverifikasi. Periksa kode dan hubungi Admin bila diperlukan.');
                else if (response.status === 419) this.showState('error', 'Sesi formulir berakhir', 'Muat ulang halaman, lalu coba kembali.');
                else if (response.status === 429) this.showState('error', 'Terlalu banyak percobaan', 'Tunggu beberapa saat sebelum melakukan pencarian kembali.');
                else if (response.status === 422) {
                    const result = await response.json();
                    const error = result.errors?.kode_booking;
                    this.fieldError = (Array.isArray(error) ? error[0] : typeof error === 'string' ? error : '') || 'Kode booking tidak valid atau belum dapat diverifikasi.';
                    this.showState('invalid', 'Periksa kode booking', 'Perbaiki isian sesuai pesan kesalahan.');
                } else if (!response.ok) this.showState('error', 'Pencarian gagal', 'Terjadi gangguan sistem. Silakan coba kembali nanti.');
                else if (response.status === 204) this.showState('empty', 'Data belum tersedia', 'Server belum memberikan informasi booking dan progres.');
                else if (response.headers.get('content-type')?.includes('text/html')) {
                    // Future backend integration: render the existing Blade form with
                    // an authorized $booking and optional public $tahapan. No JSON DTO assumed.
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    const content = page.querySelector('[data-progress-response]');
                    if (content?.dataset.progressKind === 'found' && content.querySelector('[data-booking-summary]')) {
                        this.$refs.result.replaceChildren(...[...content.childNodes].map(node => document.importNode(node, true)));
                        this.hasResult = true; this.state = 'found';
                    } else if (content?.dataset.progressKind === 'not-found') this.showState('not-found', 'Booking tidak ditemukan', 'Kode booking tidak ditemukan atau belum dapat diverifikasi. Periksa kode dan hubungi Admin bila diperlukan.');
                    else this.showState('empty', 'Data belum tersedia', 'Server belum memberikan informasi booking dan progres yang dapat ditampilkan.');
                } else this.showState('empty', 'Data belum tersedia', 'Respons server belum menyediakan tampilan progres yang dapat diverifikasi.');
            } catch {
                this.showState('error', 'Pencarian gagal', 'Tidak dapat menghubungi layanan cek progres. Periksa koneksi dan coba kembali nanti.');
            } finally {
                clearTimeout(timeout); this.loading = false;
                if (this.fieldError) this.$refs.code.focus(); else this.focusOutput();
            }
        },
    };
}
