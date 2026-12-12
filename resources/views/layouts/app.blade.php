<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ theme()->isDark() ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="color-scheme" content="light dark">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ app_name() }}</title>

    {{-- Logo icon — bundled offline (public/), shows in the tab of every page --}}
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#4f46e5">

    {{-- Apply theme before paint to prevent FOUC --}}
    <script>
        (function () {
            try {
                var stored = localStorage.getItem('theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var isDark = stored ? stored === 'dark' : prefersDark;
                document.documentElement.classList.toggle('dark', isDark);
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('scripts')
    @stack('head')

    <script>
        // Js::from() renders Htmlable JSON — a plain json_encode echo here would be
        // HTML-escaped by Blade and kill the whole script block.
        window.routeMap = {{ \Illuminate\Support\Js::from([
            'dashboard' => route('dashboard'),
            'loads' => route('loads.index'),
            'newLoad' => route('loads.create'),
            'invoices' => route('invoices.index'),
            'brokers' => route('brokers.index'),
            'expenses' => route('expenses.index'),
            'reports' => route('reports.index'),
            'market' => route('market.index'),
            'settings' => route('settings.index'),
        ]) }};
        window.toggleTheme = function () {
            var isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
        };
    </script>
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">

<div class="flex min-h-screen">
    {{-- Mobile sidebar backdrop --}}
    <div
        x-data="{ open: false }"
        @keydown.window.escape="open = false"
        class="lg:hidden"
    >
        <div
            x-show="open"
            x-cloak
            @click="open = false"
            class="fixed inset-0 z-40 bg-black/40 backdrop-blur-sm"
            style="display: none;"
        ></div>
    </div>

    {{-- Sidebar --}}
    <aside
        x-data="{ collapsed: $persist(false).as('sidebar-collapsed') }"
        :class="collapsed ? 'lg:w-[68px]' : 'lg:w-60'"
        class="fixed lg:sticky top-0 z-30 h-screen w-60 shrink-0 border-r border-border bg-surface
               flex flex-col transition-all duration-200 ease-out-expo -translate-x-full lg:translate-x-0"
        id="app-sidebar"
    >
        {{-- Brand --}}
        <div class="flex h-14 items-center gap-2.5 px-4 border-b border-border">
            <div class="grid h-8 w-8 place-items-center rounded-lg bg-brand-600 text-white font-bold text-sm shadow-soft">
                TA
            </div>
            <span x-show="!collapsed" x-cloak class="text-sm font-semibold tracking-tight">
                {{ app_name() }}
            </span>
            <button
                @click="collapsed = !collapsed"
                class="ml-auto hidden lg:grid h-7 w-7 place-items-center rounded-md text-ink-subtle hover:bg-surface-2 hover:text-ink"
                aria-label="Toggle sidebar width"
                title="Collapse sidebar"
            >
                <svg class="h-4 w-4" :class="collapsed && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                </svg>
            </button>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto p-2 space-y-0.5 scrollbar-thin">
            @include('partials.sidebar-nav', ['collapsed' => true])
        </nav>

        {{-- Footer: user menu --}}
        <div class="border-t border-border p-2">
            <div x-data="{ menu: false }" class="relative">
                <button @click="menu = !menu" class="nav-item w-full" aria-label="User menu">
                    <span class="grid h-7 w-7 place-items-center rounded-full bg-brand-100 text-brand-700 dark:bg-brand-950 dark:text-brand-300 text-xs font-semibold">
                        {{ strtoupper(substr(auth()->user()?->name ?? 'U', 0, 1)) }}
                    </span>
                    <span x-show="!collapsed" x-cloak class="flex-1 text-left">
                        <span class="block text-xs font-medium text-ink truncate">{{ auth()->user()?->name }}</span>
                        <span class="block text-[11px] text-ink-subtle truncate">{{ auth()->user()?->role ?? '' }}</span>
                    </span>
                    <svg x-show="!collapsed" x-cloak class="h-3.5 w-3.5 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
                <div
                    x-show="menu"
                    x-cloak
                    @click.outside="menu = false"
                    @keydown.escape.window="menu = false"
                    class="absolute bottom-full left-0 mb-2 w-52 surface-card p-1 shadow-pop animate-scale-in"
                    style="display: none;"
                >
                    <a href="{{ route('profile.edit') }}" class="nav-item">Profile</a>
                    <a href="{{ route('settings.index') }}" class="nav-item">Settings</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-item w-full text-left text-danger">Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </aside>

    {{-- Main column --}}
    <div class="flex flex-1 flex-col min-w-0">
        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-3 border-b border-border bg-surface/80 backdrop-blur-md px-4 lg:px-6">
            {{-- Mobile menu toggle --}}
            <button
                onclick="document.getElementById('app-sidebar').classList.toggle('-translate-x-full')"
                class="lg:hidden btn-icon btn-ghost"
                aria-label="Open menu"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            {{-- Search trigger (opens command palette) --}}
            <button
                onclick="window.dispatchEvent(new KeyboardEvent('keydown', { key: 'k', metaKey: true }))"
                class="hidden md:flex items-center gap-2 h-9 w-full max-w-xs rounded-lg border border-border bg-surface-2 px-3 text-sm text-ink-subtle hover:border-border-strong transition-colors"
            >
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                </svg>
                <span>Search loads, brokers, drivers…</span>
                <kbd class="ml-auto inline-flex items-center rounded border border-border bg-surface px-1.5 py-0.5 text-[10px] font-medium text-ink-muted">⌘K</kbd>
            </button>

            <div class="ml-auto flex items-center gap-2">
                {{-- Active dataset badge (demo/real) — links to Control Data --}}
                <a href="{{ route('control-data.index') }}"
                   class="chip {{ \App\Support\DataMode::isDemo() ? 'chip-warn' : 'chip-ok' }}"
                   title="Active dataset — switch on the Control Data page">
                    <span class="chip-dot {{ \App\Support\DataMode::isDemo() ? 'bg-warn' : 'bg-ok' }}"></span>
                    {{ \App\Support\DataMode::isDemo() ? 'Demo data' : 'Real data' }}
                </a>

                {{-- Theme toggle --}}
                <button onclick="window.toggleTheme()" class="btn-icon btn-ghost" aria-label="Toggle theme" title="Toggle theme (T)">
                    <svg class="h-4 w-4 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg class="h-4 w-4 hidden dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </button>

                {{-- Quick new load --}}
                <a href="{{ route('loads.create') }}" class="btn-primary btn-sm" title="New load (N)">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="hidden sm:inline">New Load</span>
                </a>
            </div>
        </header>

        {{-- Page body --}}
        <main class="flex-1 p-4 lg:p-6">
            @yield('content')
        </main>
    </div>
</div>

{{-- Command palette --}}
<div
    x-data="commandPalette"
    x-cloak
    @keydown.window.prevent.stop.arrow-down="move(1)"
    @keydown.window.prevent.stop.arrow-up="move(-1)"
    @keydown.window.prevent.stop.enter="enter()"
>
    <template x-if="open">
        <div class="fixed inset-0 z-50 flex items-start justify-center p-4 pt-[15vh]" @click.self="close()">
            <div class="absolute inset-0 bg-black/40 backdrop-blur-sm animate-fade-in"></div>
            <div class="relative w-full max-w-xl surface-card p-0 shadow-cmdk animate-scale-in overflow-hidden">
                <div class="flex items-center gap-3 border-b border-border px-4">
                    <svg class="h-4 w-4 text-ink-subtle" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M11 19a8 8 0 100-16 8 8 0 000 16z"/>
                    </svg>
                    <input
                        x-ref="search"
                        x-model="query"
                        @input="search()"
                        type="text"
                        placeholder="Search loads, brokers, drivers, MC#s…"
                        class="w-full bg-transparent py-4 text-sm text-ink placeholder:text-ink-subtle focus:outline-none"
                        autocomplete="off"
                        spellcheck="false"
                    >
                    <kbd class="text-[10px] text-ink-subtle border border-border rounded px-1.5 py-0.5">ESC</kbd>
                </div>
                <ul class="max-h-80 overflow-y-auto py-2 scrollbar-thin">
                    <template x-for="(item, i) in results" :key="item.id">
                        <li>
                            <a
                                :href="item.url"
                                :class="i === activeIndex ? 'bg-surface-2' : ''"
                                @mousemove="activeIndex = i"
                                class="flex items-center gap-3 px-4 py-2.5 text-sm hover:bg-surface-2 cursor-pointer"
                            >
                                <span class="grid h-7 w-7 place-items-center rounded-md bg-surface-3 text-ink-muted" x-text="item.icon ?? '→'"></span>
                                <span class="flex-1 min-w-0">
                                    <span class="block text-ink font-medium truncate" x-text="item.title"></span>
                                    <span class="block text-xs text-ink-subtle truncate" x-text="item.subtitle"></span>
                                </span>
                                <span class="text-[10px] uppercase tracking-wide text-ink-subtle" x-text="item.kind"></span>
                            </a>
                        </li>
                    </template>
                    <li x-show="results.length === 0" class="px-4 py-6 text-center text-sm text-ink-subtle">
                        No matches for "<span x-text="query" class="text-ink font-medium"></span>"
                    </li>
                </ul>
            </div>
        </div>
    </template>
</div>

{{-- Toast region: flash-data toasts from redirect()->with('toast', ...) + window toasts --}}
@if (session('toast'))
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // The toast payload must be the event's *detail* — passing it as the
            // CustomEvent init itself would turn `type` into the event type and
            // leave detail null.
            window.dispatchEvent(new CustomEvent('toast', { detail: {{ \Illuminate\Support\Js::from(session('toast')) }} }));
        });
    </script>
@endif
<div
    x-data="{ toasts: [] }"
    @toast.window="if ($event.detail && $event.detail.message) { toasts.push($event.detail); setTimeout(() => toasts.shift(), 4000) }"
    class="fixed bottom-4 right-4 z-50 space-y-2 w-80 max-w-[calc(100vw-2rem)]"
    aria-live="polite"
>
    <template x-for="(toast, i) in toasts" :key="i">
        <div class="toast" :class="{
            'border-l-4 border-l-ok': toast.type === 'success',
            'border-l-4 border-l-danger': toast.type === 'error',
            'border-l-4 border-l-warn': toast.type === 'warning',
            'border-l-4 border-l-info': toast.type === 'info',
        }">
            <span class="flex-1 text-sm text-ink" x-text="toast.message"></span>
        </div>
    </template>
</div>

<style>[x-cloak]{display:none!important;}</style>
</body>
</html>
