import Alpine from 'alpinejs';
import { bookingForm } from './booking';
import { customerProgress } from './customer-progress';
import { teamLogin, teamPortal, teamCalendar } from './team';
import { opsProjects, opsCalendar, opsDecision } from './team-operations';
import { workDirectory, workUpdate } from './team-work';

Alpine.data('bookingForm', bookingForm);
Alpine.data('customerProgress', customerProgress);
Alpine.data('teamLogin', teamLogin);
Alpine.data('teamPortal', teamPortal);
Alpine.data('teamCalendar', teamCalendar);
Alpine.data('opsProjects', opsProjects);
Alpine.data('opsCalendar', opsCalendar);
Alpine.data('opsDecision', opsDecision);
Alpine.data('workDirectory', workDirectory);
Alpine.data('workUpdate', workUpdate);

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

        const wasOpen = this.isOpen;
        this.isOpen = false;
        document.documentElement.style.overflow = this.previousOverflow;
        if (wasOpen) this.$nextTick(() => requestAnimationFrame(() => {
            (innerWidth < 1024 ? this.$refs.trigger : document.getElementById('konten-utama'))?.focus();
        }));
    },
}));

window.Alpine = Alpine;
Alpine.start();
