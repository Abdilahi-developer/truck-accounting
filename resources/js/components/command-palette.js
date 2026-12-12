/**
 * Command palette (Ctrl/Cmd+K).
 * Self-executing module: registers the Alpine component and the global
 * hotkey listener at import time. The searchable index is fetched once
 * from /api/command-palette (loads, brokers, drivers, trucks).
 */
document.addEventListener('alpine:init', () => {
    window.Alpine.data('commandPalette', () => ({
        open: false,
        query: '',
        index: [],
        results: [],
        activeIndex: 0,
        loading: false,

        async init() {
            this.index = await this.fetchIndex();
            this.results = this.index.slice(0, 8);

            window.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    this.toggle();
                }
                if (e.key === 'Escape' && this.open) this.close();
            });
        },

        async fetchIndex() {
            if (this.loading) return this.index;
            this.loading = true;
            try {
                const res = await fetch('/api/command-palette', { headers: { Accept: 'application/json' } });
                if (!res.ok) return [];
                return await res.json();
            } catch {
                return [];
            } finally {
                this.loading = false;
            }
        },

        toggle() {
            this.open = !this.open;
            if (this.open) {
                this.query = '';
                this.activeIndex = 0;
                this.results = this.index.slice(0, 8);
                this.$nextTick(() => this.$refs.search?.focus());
            }
        },

        close() {
            this.open = false;
            this.query = '';
        },

        search() {
            const q = this.query.trim().toLowerCase();
            if (!q) {
                this.results = this.index.slice(0, 8);
                return;
            }
            this.results = this.index
                .map((item) => ({ ...item, score: this.score(item, q) }))
                .filter((item) => item.score > 0)
                .sort((a, b) => b.score - a.score)
                .slice(0, 8);
            this.activeIndex = 0;
        },

        score(item, q) {
            const haystack = [item.title, item.subtitle, item.keywords]
                .filter(Boolean)
                .join(' ')
                .toLowerCase();
            if (haystack.includes(q)) return 100 - haystack.indexOf(q);
            const tokens = q.split(/\s+/);
            return tokens.filter((t) => haystack.includes(t)).length * 10;
        },

        move(delta) {
            this.activeIndex = Math.max(0, Math.min(this.results.length - 1, this.activeIndex + delta));
        },

        enter() {
            const item = this.results[this.activeIndex];
            if (item) {
                window.location.href = item.url;
                this.close();
            }
        },
    }));
});
