import Alpine from '@alpinejs/csp';
import { initTabs } from './tabs.js';

const savedTheme = localStorage.getItem('novera-theme');
document.documentElement.dataset.theme = savedTheme === 'dark' ? 'dark' : 'light';

Alpine.data('noveraTheme', () => ({
    dark: savedTheme === 'dark',
    init() {
        this.applyTheme();
    },
    toggle() {
        this.dark = !this.dark;
        localStorage.setItem('novera-theme', this.dark ? 'dark' : 'light');
        this.applyTheme();
    },
    applyTheme() {
        document.documentElement.dataset.theme = this.dark ? 'dark' : 'light';
    },
    get label() {
        return this.dark ? 'حالت روز' : 'حالت شب';
    },
}));

Alpine.data('noveraMobileMenu', () => ({
    open: false,
    toggle() {
        this.open = !this.open;
    },
    close() {
        this.open = false;
    },
}));

Alpine.data('noveraSearchBox', () => ({
    query: '',
    results: [],
    open: false,
    async fetchResults() {
        const q = this.query.trim();
        if (q.length < 2) {
            this.results = [];
            this.open = false;
            return;
        }
        try {
            const res = await fetch(`/search/autocomplete?q=${encodeURIComponent(q)}`, {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                this.results = Array.isArray(data.items) ? data.items : [];
                this.open = this.results.length > 0;
            }
        } catch {
            this.results = [];
            this.open = false;
        }
    },
    close() {
        this.open = false;
    },
}));

Alpine.data('passwordToggle', () => ({
    visible: false,
    toggle() {
        this.visible = !this.visible;
    },
    get inputType() {
        return this.visible ? 'text' : 'password';
    },
    get hidden() {
        return !this.visible;
    },
    get ariaLabel() {
        return this.visible ? 'مخفی کردن رمز عبور' : 'نمایش رمز عبور';
    },
}));

window.Alpine = Alpine;
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initTabs(document));
} else {
    initTabs(document);
}
