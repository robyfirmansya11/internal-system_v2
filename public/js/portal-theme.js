(() => {
    if (window.portalThemeInitialized) return;
    window.portalThemeInitialized = true;
    const read = () => { try { return localStorage.getItem('portal-theme') || localStorage.getItem('filament:theme:mode') || 'light'; } catch { return 'light'; } };
    const apply = preference => {
        const theme = preference === 'system' ? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light') : preference;
        const dark = theme === 'dark';
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.colorScheme = theme;
        try {
            localStorage.setItem('portal-theme', theme);
            localStorage.setItem('filament:theme:mode', theme);
        } catch {}
        if (window.Alpine?.store('theme') !== undefined) window.Alpine.store('theme', theme);
        document.querySelectorAll('[data-theme-toggle]').forEach(button => {
            button.setAttribute('aria-pressed', String(dark));
            button.dataset.theme = theme;
        });
    };
    apply(read());
    document.addEventListener('click', event => {
        if (!event.target.closest('[data-theme-toggle]')) return;
        apply(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    });
    window.addEventListener('theme-changed', event => apply(typeof event.detail === 'string' ? event.detail : event.detail?.theme || read()));
    document.addEventListener('DOMContentLoaded', () => apply(read()));
    document.addEventListener('livewire:navigated', () => apply(read()));
})();
