/**
 * The student area below lg: the bottom bar and the menu sheet above it.
 * The layout holds `menu` (sheet open) and `drag` (how far a finger pulled it down).
 */
const CLOSE_DISTANCE = 96;
const CLOSE_SPEED = 0.5; // px per ms, a short flick

document.addEventListener('alpine:init', () => {
    /** `tab` is the place of the current page in the bar, or null when the bar does not have it. */
    window.Alpine.data('bottomNav', (tab) => ({
        tab,

        /** The open sheet borrows the marker for its own button. */
        get current() {
            return this.menu ? this.links().length : this.tab;
        },

        links() {
            return [...this.$root.querySelectorAll('a')];
        },

        /** Move on tap, long before the new page has loaded. */
        navigate({ url }) {
            const [home, ...others] = this.links();
            const { pathname } = new URL(url, window.location.href);
            const other = others.findIndex((link) => pathname === link.pathname || pathname.startsWith(`${link.pathname}/`));
            const inSheet = [...document.querySelectorAll('#siswa-menu a')].some((link) => link.pathname === pathname);

            if (pathname === home.pathname) {
                this.tab = 0;
            } else if (other !== -1) {
                this.tab = other + 1;
            } else {
                this.tab = inSheet ? others.length + 1 : null;
            }

            this.menu = false;
        },
    }));

    /** Follows the finger down, then either closes from there or springs back. */
    window.Alpine.data('bottomSheet', () => ({
        startY: null,
        startedAt: 0,

        grab(event) {
            this.startY = this.$root.scrollTop <= 0 && event.touches.length === 1 ? event.touches[0].clientY : null;
            this.startedAt = event.timeStamp;
        },

        pull(event) {
            if (this.startY === null) {
                return;
            }

            this.drag = Math.max(0, event.touches[0].clientY - this.startY);

            if (this.drag > 0 && event.cancelable) {
                event.preventDefault();
            }
        },

        release(event) {
            const speed = this.drag / Math.max(1, event.timeStamp - this.startedAt);

            if (this.drag > CLOSE_DISTANCE || (this.drag > 24 && speed > CLOSE_SPEED)) {
                this.menu = false;
            }

            this.startY = null;
            this.drag = 0;
        },
    }));
});
