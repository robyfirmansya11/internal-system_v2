(() => {
    let loading = false;
    async function refresh() {
        const overview = document.getElementById('dashboard-overview');
        if (!overview || loading || document.hidden) return;
        loading = true;
        overview.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });
            if (!response.ok || response.redirected) return;
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = html.getElementById('dashboard-overview');
            if (replacement) {
                // Keep focus and expanded graph data intact during background refresh.
                if (overview.contains(document.activeElement) && !document.activeElement.matches('[data-refresh-overview]')) return;
                const focusRefresh = document.activeElement?.matches('[data-refresh-overview]');
                replacement.querySelectorAll('.chart-data').forEach((details, index) => { details.open = overview.querySelectorAll('.chart-data')[index]?.open || false; });
                const scrollPositions = [...overview.querySelectorAll('.overview-list')].map(list => list.scrollTop);
                const personalStats = html.getElementById('personal-request-stats');
                if (personalStats) document.getElementById('personal-request-stats')?.replaceWith(personalStats);
                overview.replaceWith(replacement);
                replacement.querySelectorAll('.overview-list').forEach((list, index) => { list.scrollTop = scrollPositions[index] || 0; });
                if (focusRefresh) replacement.querySelector('[data-refresh-overview]')?.focus();
            }
        } catch { /* Retain the last successful snapshot during a connection failure. */ }
        finally { loading = false; overview.removeAttribute('aria-busy'); }
    }
    document.addEventListener('click', event => { if (event.target.closest('[data-refresh-overview]')) refresh(); });
    setInterval(refresh, 60000);
})();
