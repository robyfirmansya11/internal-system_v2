const menu = document.getElementById('menu-toggle');
menu.addEventListener('click', () => {
    const open = document.body.classList.toggle('menu-open');
    menu.setAttribute('aria-expanded', String(open));
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        document.body.classList.remove('menu-open');
        menu.setAttribute('aria-expanded', 'false');
    }
});
document.getElementById('module-search').addEventListener('input', event => {
    let visible = 0;
    document.querySelectorAll('[data-module]').forEach(module => {
        module.hidden = !module.dataset.module.includes(event.target.value.trim().toLowerCase());
        if (!module.hidden) visible++;
    });
    document.getElementById('search-empty').hidden = visible > 0;
});
