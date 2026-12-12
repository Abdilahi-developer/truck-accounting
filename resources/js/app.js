import './bootstrap';

import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import intersect from '@alpinejs/intersect';
import persist from '@alpinejs/persist';

import NProgress from 'nprogress';
import 'nprogress/nprogress.css';
import 'leaflet/dist/leaflet.css';
import './components/command-palette';
import './components/keyboard-shortcuts';
import './components/us-map';

NProgress.configure({ showSpinner: false, trickleSpeed: 120 });

window.Alpine = Alpine;

// Register each plugin individually — Alpine.plugin takes ONE plugin.
Alpine.plugin(collapse);
Alpine.plugin(focus);
Alpine.plugin(intersect);
Alpine.plugin(persist);

/* ----------------------------------------------------------------------
| Dark mode: respect system preference unless user has explicitly toggled.
| Persisted in localStorage under 'theme'. Applied before paint to avoid FOUC
| via the inline script in the layout head.
|--------------------------------------------------------------------- */
window.applyTheme = function () {
    const stored = localStorage.getItem('theme');
    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    const isDark = stored ? stored === 'dark' : prefersDark;
    document.documentElement.classList.toggle('dark', isDark);
    return isDark;
};
window.applyTheme();
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => {
    if (!localStorage.getItem('theme')) window.applyTheme();
});

Alpine.start();
