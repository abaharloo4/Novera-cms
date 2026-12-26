import Alpine from '@alpinejs/csp';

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

Alpine.data('portalFilter', () => ({
    tab: 'licenses',
    showLicenses() {
        this.tab = 'licenses';
    },
    showDownloads() {
        this.tab = 'downloads';
    },
    get isLicenses() {
        return this.tab === 'licenses';
    },
    get isDownloads() {
        return this.tab === 'downloads';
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

Alpine.data('checkoutAuth', () => ({
    showLogin: false,
    toggleLogin() {
        this.showLogin = !this.showLogin;
    },
    get loginLabel() {
        return this.showLogin ? 'بستن فرم ورود' : 'ورود سریع به حساب';
    },
}));

window.Alpine = Alpine;
Alpine.start();
