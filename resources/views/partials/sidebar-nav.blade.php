@php
    $nav = [
        ['route' => 'dashboard',  'label' => 'Dashboard',  'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['route' => 'loads.index','label' => 'Loads',      'icon' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1'],
        ['route' => 'invoices.index','label' => 'Invoices', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'badge' => 'overdueCount'],
        ['route' => 'expenses.index','label' => 'Expenses', 'icon' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z'],
        ['route' => 'reports.index','label' => 'Reports',  'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
        ['route' => 'market.index','label' => 'Market',    'icon' => 'M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.487V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
        ['route' => 'control-data.index','label' => 'Control Data', 'icon' => 'M4 7v10c0 1.104.896 2 2 2h2.586a2 2 0 002.828 0L15 15h3a2 2 0 002-2V7a2 2 0 00-2-2H6a2 2 0 00-2 2z', 'ownerOnly' => true],
    ];
    $groups = [
        'Operations' => ['dashboard', 'loads.index', 'invoices.index'],
        'Finance'    => ['expenses.index', 'reports.index'],
        'Intelligence' => ['market.index', 'control-data.index'],
    ];
    // Overdue invoice count for the badge — defaults to 0 when not passed (non-dashboard pages).
    $overdueCount = (int) ($overdueCount ?? 0);
    // Control Data manages the whole dataset — Owner only.
    $isOwner = auth()->user()?->role === \App\Enums\Role::Owner;
@endphp

@foreach ($groups as $groupLabel => $routes)
    <div x-show="!collapsed || true" class="px-2 pt-3 pb-1">
        <p class="px-2 text-[10px] font-semibold uppercase tracking-wider text-ink-subtle">{{ $groupLabel }}</p>
    </div>
    @foreach ($nav as $item)
        @if (in_array($item['route'], $routes) && (! ($item['ownerOnly'] ?? false) || $isOwner))
            @php $active = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index','.*', $item['route'])); @endphp
            <a href="{{ route($item['route']) }}" class="nav-item {{ $active ? 'nav-item-active' : '' }}" title="{{ $item['label'] }}">
                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
                </svg>
                <span x-show="!collapsed" x-cloak class="flex-1">{{ $item['label'] }}</span>
                @if (($item['badge'] ?? null) === 'overdueCount' && $overdueCount > 0)
                    <span x-show="!collapsed" x-cloak class="chip-danger">{{ $overdueCount }}</span>
                @endif
            </a>
        @endif
    @endforeach
@endforeach

<div class="px-2 pt-3 pb-1">
    <p class="px-2 text-[10px] font-semibold uppercase tracking-wider text-ink-subtle">Records</p>
</div>
@php
    $records = [
        ['route' => 'drivers.index', 'label' => 'Drivers', 'icon' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z'],
        ['route' => 'brokers.index', 'label' => 'Brokers', 'icon' => 'M21 13.255A35.931 35.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ['route' => 'trucks.index', 'label' => 'Trucks & Trailers', 'icon' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9'],
        ['route' => 'settings.index', 'label' => 'Settings', 'icon' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z'],
    ];
@endphp
@foreach ($records as $item)
    @php $active = request()->routeIs($item['route']) || request()->routeIs(str_replace('.index','.*', $item['route'])); @endphp
    <a href="{{ route($item['route']) }}" class="nav-item {{ $active ? 'nav-item-active' : '' }}" title="{{ $item['label'] }}">
        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/>
        </svg>
        <span x-show="!collapsed" x-cloak class="flex-1">{{ $item['label'] }}</span>
    </a>
@endforeach
