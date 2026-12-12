<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ theme()->isDark() ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Log in') · {{ app_name() }}</title>

    {{-- Logo icon — bundled offline (public/), shows in the tab of every page --}}
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta name="theme-color" content="#4f46e5">
    <script>(function(){try{var s=localStorage.getItem('theme');var p=window.matchMedia('(prefers-color-scheme: dark)').matches;var d=s?s==='dark':p;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <div class="flex min-h-screen flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-6 flex items-center justify-center gap-2.5">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white font-bold shadow-soft">TA</div>
                <span class="text-base font-semibold tracking-tight">{{ app_name() }}</span>
            </div>
            <div class="surface-card p-6 sm:p-8 animate-slide-up">
                @yield('content')
            </div>
        </div>
    </div>
</body>
</html>
