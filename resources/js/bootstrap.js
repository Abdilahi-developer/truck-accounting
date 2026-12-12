import axios from 'axios';

window.axios = axios;
window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.axios.defaults.headers.common['X-CSRF-TOKEN'] =
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

/**
 * HTMX global config — send Laravel's CSRF token with every request.
 */
document.addEventListener('DOMContentLoaded', () => {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (token && window.htmx) {
        window.htmx.config.includeIndicatorStyles = false;
        document.body.addEventListener('htmx:configRequest', (e) => {
            e.detail.headers['X-CSRF-TOKEN'] = token;
            e.detail.headers['X-Requested-With'] = 'XMLHttpRequest';
        });
    }
});
