<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ theme()->isDark() ? 'dark' : '' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ config('app.name', 'Truck Accounting') }}</title>
    <script>(function(){try{var s=localStorage.getItem('theme');var p=window.matchMedia('(prefers-color-scheme: dark)').matches;var d=s?s==='dark':p;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-canvas text-ink antialiased">
    <div class="flex min-h-full flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
        <div class="mx-auto w-full max-w-md">
            <div class="mb-6 flex items-center justify-center gap-2.5">
                <div class="grid h-9 w-9 place-items-center rounded-lg bg-brand-600 text-white font-bold shadow-soft">TA</div>
                <span class="text-base font-semibold tracking-tight">{{ config('app.name', 'Truck Accounting') }}</span>
            </div>
            <div class="surface-card p-6 sm:p-8 animate-slide-up">
                {{ $slot }}
            </div>
        </div>
    </div>
</body>
</html>
