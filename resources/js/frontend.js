import '../css/frontend.css';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

const FOCUSABLE = [
    'a[href]',
    'area[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'iframe',
    'object',
    'embed',
    '[contenteditable="true"]',
    '[tabindex]:not([tabindex="-1"])',
].join(',');

const dialogFocus = () => ({
    opener: null,
    dialogOpen: false,
    root: null,

    dialogElement() {
        return this.root?.querySelector('[role="dialog"]') ?? null;
    },

    focusableElements(root) {
        if (! root) {
            return [];
        }

        return Array.from(root.querySelectorAll(FOCUSABLE)).filter((element) => (
            element.getAttribute('aria-hidden') !== 'true'
            && element.getClientRects().length > 0
        ));
    },

    focusDialog() {
        const root = this.dialogElement();

        if (! root) {
            return;
        }

        const target = root.querySelector('[data-autofocus]') ?? this.focusableElements(root)[0] ?? root;
        target.focus?.();
    },

    trapTab(event) {
        const root = this.dialogElement();

        if (! root) {
            return;
        }

        const elements = this.focusableElements(root);

        if (elements.length === 0) {
            event.preventDefault();
            root.focus?.();

            return;
        }

        const first = elements[0];
        const last = elements[elements.length - 1];
        const active = document.activeElement;

        if (event.shiftKey) {
            if (active === first || ! root.contains(active)) {
                event.preventDefault();
                last.focus();
            }
        } else if (active === last || ! root.contains(active)) {
            event.preventDefault();
            first.focus();
        }
    },

    openDialog(root) {
        this.root = root;
        this.opener = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.dialogOpen = true;
        document.body.classList.add('overflow-hidden');
    },

    closeDialog(afterClose) {
        if (! this.dialogOpen) {
            return;
        }

        const target = this.opener;
        this.dialogOpen = false;
        this.opener = null;
        this.root = null;
        document.body.classList.remove('overflow-hidden');

        if (typeof afterClose === 'function') {
            afterClose();
        }

        this.$nextTick(() => target?.focus?.());
    },
});

Alpine.data('quickViewDialog', () => ({
    ...dialogFocus(),
    item: null,
    active: 0,

    show(detail, root) {
        if (! detail) {
            return;
        }

        this.openDialog(root);
        this.item = detail;
        this.active = 0;
        this.$nextTick(() => this.focusDialog());
    },

    close() {
        this.closeDialog(() => {
            this.item = null;
        });
    },
}));

Alpine.data('cartDrawer', () => ({
    ...dialogFocus(),
    open: false,

    show(root) {
        if (this.open) {
            return;
        }

        this.openDialog(root);
        this.open = true;
        this.$nextTick(() => this.focusDialog());
    },

    close() {
        if (! this.open) {
            return;
        }

        this.closeDialog(() => {
            this.open = false;
        });
    },
}));

Alpine.data('checkoutSummary', (initial = '', rates = {}, fallbackTotal = '') => ({
    selectedShipping: initial,
    rates: rates,
    fallbackTotal: fallbackTotal,

    get selectedRate() {
        return this.rates[this.selectedShipping] ?? null;
    },

    get shippingText() {
        return this.selectedRate?.amount_formatted ?? '';
    },

    get totalText() {
        return this.selectedRate?.total_formatted ?? this.fallbackTotal;
    },
}));

Alpine.start();
