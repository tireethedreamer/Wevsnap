import Alpine from 'alpinejs';

Alpine.data('customerNavigation', () => ({
    isOpen: false,
    previousOverflow: '',

    openMenu() {
        if (this.isOpen) return;

        this.previousOverflow = document.documentElement.style.overflow;
        this.$refs.menu.showModal();
        this.isOpen = true;
        document.documentElement.style.overflow = 'hidden';
    },

    closeMenu() {
        if (!this.isOpen) return;

        this.$refs.menu.close();
        this.menuClosed();
    },

    menuClosed() {
        // A queued close event may arrive after the user opens the dialog again.
        if (this.$refs.menu.open) return;

        this.isOpen = false;
        document.documentElement.style.overflow = this.previousOverflow;
    },
}));

window.Alpine = Alpine;
Alpine.start();
