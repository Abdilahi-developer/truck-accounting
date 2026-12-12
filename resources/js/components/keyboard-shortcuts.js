/**
 * Global keyboard shortcuts (self-executing module).
 *   N          -> new load
 *   G then D   -> dashboard
 *   G then L   -> loads
 *   G then I   -> invoices
 *   G then B   -> brokers
 *   /          -> command palette
 *   T          -> toggle theme
 */
(function () {
    const routes = window.routeMap ?? {};
    let combo = null;
    let comboTimer = null;

    const go = (path) => {
        if (path) window.location.href = path;
    };

    document.addEventListener('keydown', (e) => {
        const tag = (e.target?.tagName ?? '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target?.isContentEditable;
        const mod = e.metaKey || e.ctrlKey || e.altKey;

        if (mod || typing) return;

        if (combo === 'g') {
            const key = e.key.toLowerCase();
            const map = {
                d: 'dashboard', l: 'loads', i: 'invoices', b: 'brokers',
                e: 'expenses', r: 'reports', m: 'market', s: 'settings',
            };
            if (map[key]) {
                go(routes[map[key]]);
                e.preventDefault();
            }
            combo = null;
            clearTimeout(comboTimer);
            return;
        }

        switch (e.key.toLowerCase()) {
            case 'g':
                combo = 'g';
                clearTimeout(comboTimer);
                comboTimer = setTimeout(() => { combo = null; }, 800);
                e.preventDefault();
                break;
            case 'n':
                go(routes.newLoad);
                e.preventDefault();
                break;
            case '/':
                document.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', metaKey: true }));
                e.preventDefault();
                break;
            case 't':
                window.toggleTheme?.();
                e.preventDefault();
                break;
        }
    });
})();
