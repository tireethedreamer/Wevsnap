export function teamLogin(config = {}) {
    return {
        selectedRole: Object.keys(config.errors || {}).length ? 'team' : '', showPassword: false, submitting: false, errors: config.errors || {}, message: '',
        labels: { owner: 'Owner', admin: 'Admin', editor: 'Videografer / Editor' },
        init() { this.$refs.form.noValidate = true; },
        choose(role) {
            if (!Object.hasOwn(this.labels, role)) return;
            this.selectedRole = role; this.message = ''; this.showPassword = false;
            this.$nextTick(() => requestAnimationFrame(() => this.$refs.identifier.focus()));
        },
        back() {
            if (this.submitting) return;
            const role = this.selectedRole;
            this.selectedRole = ''; this.$refs.password.value = ''; this.errors = {}; this.message = ''; this.showPassword = false;
            this.$nextTick(() => this.$refs[role]?.focus());
        },
        validate(identifier, password) {
            this.errors = {};
            if (!identifier.trim()) this.errors.identifier = `${config.identifier === 'username' ? 'Nama pengguna' : 'Email'} wajib diisi.`;
            else if (identifier.length > 255 || (config.identifier !== 'username' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(identifier.trim()))) this.errors.identifier = 'Periksa kembali format isian.';
            if (!password) this.errors.password = 'Kata sandi wajib diisi.';
            return !Object.keys(this.errors).length;
        },
        async submit() {
            if (this.submitting) return;
            this.message = '';
            if (!this.validate(this.$refs.identifier.value, this.$refs.password.value)) {
                this.$refs[this.errors.identifier ? 'identifier' : 'password'].focus(); return;
            }
            if (!config.endpoint) {
                this.$refs.password.value = '';
                this.message = 'Autentikasi tim belum tersedia. Belum ada sesi login yang dibuat.';
                return;
            }
            this.submitting = true;
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 20000);
            try {
                const response = await fetch(config.endpoint, {
                    method: 'POST', body: new FormData(this.$refs.form), credentials: 'same-origin', cache: 'no-store',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, signal: controller.signal,
                });
                // A cosmetic role selection is never sent as an access grant.
                // Only the configured server redirect can complete this UI flow.
                if (response.ok && response.redirected && config.successUrl && response.url === config.successUrl && new URL(response.url).origin === location.origin) {
                    location.assign(response.url); return;
                }
                if (response.status === 422) {
                    const result = await response.json();
                    for (const [field, key] of [[config.identifier, 'identifier'], ['password', 'password']]) {
                        const error = result.errors?.[field];
                        if (error) this.errors[key] = Array.isArray(error) ? String(error[0]) : String(error);
                    }
                }
                this.message = response.status === 401 || response.status === 422 ? 'Login belum berhasil. Periksa informasi akun.'
                    : response.status === 419 ? 'Sesi formulir berakhir. Muat ulang halaman.'
                    : response.status === 429 ? 'Terlalu banyak percobaan. Tunggu sebelum mencoba kembali.'
                    : response.status === 501 ? 'Autentikasi tim belum tersedia.'
                    : 'Login belum dapat dikonfirmasi. Silakan coba kembali nanti.';
            } catch { this.message = 'Layanan login tidak dapat dihubungi. Periksa koneksi dan coba kembali nanti.'; }
            finally { clearTimeout(timeout); this.$refs.password.value = ''; this.showPassword = false; this.submitting = false; }
        },
    };
}

export function teamPortal() {
    return {
        menuOpen: false, previousOverflow: '', notice: '', filter: '', loggingOut: false,
        openMenu() {
            if (this.menuOpen) return;
            this.previousOverflow = document.documentElement.style.overflow;
            this.$refs.menu.showModal(); this.menuOpen = true;
            document.documentElement.style.overflow = 'hidden';
        },
        closeMenu() { this.$refs.menu.close(); this.menuClosed(); },
        menuClosed() {
            if (this.$refs.menu.open) return;
            const wasOpen = this.menuOpen;
            this.menuOpen = false; document.documentElement.style.overflow = this.previousOverflow;
            if (wasOpen) this.$nextTick(() => requestAnimationFrame(() => {
                (innerWidth < 1024 ? this.$refs.menuToggle : document.getElementById('konten-tim'))?.focus();
            }));
        },
        resize() { if (innerWidth >= 1024 && this.menuOpen) this.closeMenu(); },
        matches(status) { return !this.filter || this.filter === status; },
    };
}

export function teamCalendar(config = {}) {
    const start = new Date(`${config.today}T12:00:00`);
    return {
        year: start.getFullYear(), month: start.getMonth(), events: config.events || [], selected: '',
        get label() { return new Date(this.year, this.month, 1).toLocaleDateString('id-ID', { month: 'long', year: 'numeric' }); },
        get days() {
            const offset = (new Date(this.year, this.month, 1).getDay() + 6) % 7;
            return Array.from({ length: offset + new Date(this.year, this.month + 1, 0).getDate() }, (_, i) => {
                const day = i - offset + 1;
                return { key: i, day: day > 0 ? day : '', date: day > 0 ? `${this.year}-${String(this.month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}` : '' };
            });
        },
        changeMonth(delta) { const next = new Date(this.year, this.month + delta, 1); this.year = next.getFullYear(); this.month = next.getMonth(); this.selected = ''; },
        hasEvents(date) { return this.events.some(event => event.tanggal_final === date); },
        get visibleEvents() { return this.events.filter(event => this.selected ? event.tanggal_final === this.selected : event.tanggal_final?.startsWith(`${this.year}-${String(this.month + 1).padStart(2, '0')}`)); },
    };
}
